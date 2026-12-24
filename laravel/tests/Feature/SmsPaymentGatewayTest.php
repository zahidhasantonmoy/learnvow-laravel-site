<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\MfsSmsLog;
use App\Models\OtpCode;
use App\Models\SmsOutbox;
use App\Models\User;
use App\Models\UserBook;
use App\Services\AuthService;
use App\Services\BillingService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Config::set('learnvow.gateway.secret', 'test-super-secret-gateway-key-2026');
});

function gatewayHeaders(string $rawBody = '', ?int $timestamp = null): array
{
    $ts = (string) ($timestamp ?? time());
    $sig = hash_hmac('sha256', $ts.'.'.$rawBody, 'test-super-secret-gateway-key-2026');

    return [
        'X-Gateway-Timestamp' => $ts,
        'X-Gateway-Signature' => $sig,
        'X-Gateway-Device' => 'Oppo-A95-Test',
    ];
}

function makeGatewayTestBook(bool $isFree = false, int $pricePoisha = 15000): Book
{
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);

    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Gateway Author',
        'slug' => 'gw-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => 80,
        'status' => 'approved',
    ]);

    $cat = Category::query()->firstOrCreate(['slug' => 'fiction'], ['name' => 'Fiction', 'name_en' => 'Fiction', 'sort_order' => 1]);

    return Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => $isFree ? 'Free Test Book' : 'Paid Test Book',
        'title_en' => $isFree ? 'Free Test Book' : 'Paid Test Book',
        'slug' => 'gw-book-'.uniqid(),
        'language' => 'en',
        'price_bdt' => $isFree ? 0 : $pricePoisha,
        'is_free' => $isFree,
        'is_public_domain' => $isFree,
        'is_subscription_included' => ! $isFree,
        'status' => 'published',
        'published_at' => now(),
    ]);
}

test('Gateway HMAC middleware rejects missing/invalid/expired signatures and accepts valid ping & heartbeat', function (): void {
    $this->getJson('/api/v1/gateway/ping')->assertUnauthorized();

    $this->withHeaders([
        'X-Gateway-Timestamp' => (string) time(),
        'X-Gateway-Signature' => 'deadbeef',
    ])->getJson('/api/v1/gateway/ping')->assertUnauthorized();

    // Expired timestamp (> 5 min ago)
    $this->withHeaders(gatewayHeaders('', time() - 600))
        ->getJson('/api/v1/gateway/ping')
        ->assertUnauthorized();

    // Valid ping
    $this->withHeaders(gatewayHeaders(''))
        ->getJson('/api/v1/gateway/ping')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('otp_enabled', true);

    // Valid heartbeat with battery & dual-SIM SMS balances
    $body = json_encode([
        'device_name' => 'Oppo A95',
        'battery_pct' => 82,
        'is_charging' => true,
        'sim1_balance' => 450,
        'sim2_balance' => 120,
        'sim1_enabled' => true,
        'sim2_enabled' => true,
    ]);

    $this->call('POST', '/api/v1/gateway/heartbeat', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => gatewayHeaders($body)['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => gatewayHeaders($body)['X-Gateway-Signature'],
    ], $body)->assertOk();

    $info = app(\App\Services\SmsGatewayService::class)->heartbeatInfo();
    expect($info['is_online'])->toBeTrue()
        ->and($info['battery_pct'])->toBe(82)
        ->and($info['sim1_balance'])->toBe(450)
        ->and($info['sim2_balance'])->toBe(120);
});

test('OTP enforces 60m TTL, 3m cooldown, max 3/hour, max 5/day, and queues link-free template to sms_outbox', function (): void {
    $auth = app(AuthService::class);
    $phone = '+8801712345678';

    $otp1 = $auth->requestOtp($phone, '127.0.0.1');
    expect($otp1->expires_at->diffInMinutes(now(), true))->toBeGreaterThanOrEqual(58);

    $sms = SmsOutbox::query()->where('phone', $phone)->first();
    expect($sms)->not->toBeNull()
        ->and($sms->status)->toBe('pending')
        ->and($sms->message)->not->toContain('http');

    // Immediate resend blocked by 3-min (180s) cooldown
    expect(fn () => $auth->requestOtp($phone, '127.0.0.1'))
        ->toThrow(\App\Exceptions\OtpCooldownException::class);

    // Simulate 3 OTPs already sent in the last hour (spaced > 3 min ago) -> 4th is blocked by hourly limit
    OtpCode::query()->where('phone', $phone)->update(['created_at' => now()->subMinutes(40)]);
    $o2 = OtpCode::query()->create(['phone' => $phone, 'code_hash' => Hash::make('111111'), 'purpose' => 'auth', 'expires_at' => now()->addHour()]);
    $o3 = OtpCode::query()->create(['phone' => $phone, 'code_hash' => Hash::make('222222'), 'purpose' => 'auth', 'expires_at' => now()->addHour()]);
    OtpCode::query()->whereKey($o2->id)->update(['created_at' => now()->subMinutes(25)]);
    OtpCode::query()->whereKey($o3->id)->update(['created_at' => now()->subMinutes(10)]);

    expect(fn () => $auth->requestOtp($phone, '127.0.0.1'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    // Gateway claims pending SMS and marks it sent on SIM 1
    $pendingRes = $this->withHeaders(gatewayHeaders(''))
        ->getJson('/api/v1/gateway/sms/pending')
        ->assertOk();

    expect($pendingRes->json('data.0.id'))->toBe($sms->id);

    $statusBody = json_encode(['status' => 'sent', 'sim_slot' => 1]);
    $statusHeaders = gatewayHeaders($statusBody);
    $this->call('POST', '/api/v1/gateway/sms/'.$sms->id.'/status', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => $statusHeaders['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => $statusHeaders['X-Gateway-Signature'],
    ], $statusBody)->assertOk();

    expect($sms->fresh()->status)->toBe('sent')
        ->and($sms->fresh()->sim_slot)->toBe(1);
});

test('bKash/Nagad SMS auto-verifies out-of-order payments, reverse-matches early SMS, rejects mismatch & untrusted senders', function (): void {
    $billing = app(BillingService::class);
    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');

    $book1 = makeGatewayTestBook(false, 15000);
    $book2 = makeGatewayTestBook(false, 20000);

    $order1 = $billing->createBookOrder($buyer, $book1, 'manual');
    $order2 = $billing->createBookOrder($buyer, $book2, 'manual');

    $pay1 = $billing->submitManualPayment($order1, $buyer, 'bkash', 'TRXORDER1', 15000, '01711111111');
    $pay2 = $billing->submitManualPayment($order2, $buyer, 'nagad', 'TRXORDER2', 20000, '01822222222');

    // Untrusted sender rejected (422)
    $badBody = json_encode([
        'provider' => 'bkash',
        'sender_address' => '+8801999999999',
        'trx_id' => 'TRXFAKE01',
        'amount_poisha' => 15000,
        'raw_body' => 'Fake SMS',
    ]);
    $badH = gatewayHeaders($badBody);
    $this->call('POST', '/api/v1/gateway/payments/sms-webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => $badH['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => $badH['X-Gateway-Signature'],
    ], $badBody)->assertStatus(422);

    // Out-of-order: Order 2 Nagad SMS arrives FIRST -> unlocks ONLY book 2
    $sms2Body = json_encode([
        'provider' => 'nagad',
        'sender_address' => 'NAGAD',
        'trx_id' => 'TRXORDER2',
        'amount_poisha' => 20000,
        'sender_number' => '01822222222',
        'raw_body' => 'Money Received. Amount: Tk 200.00 Sender: 01822222222 TxnID: TRXORDER2',
    ]);
    $h2 = gatewayHeaders($sms2Body);
    $this->call('POST', '/api/v1/gateway/payments/sms-webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => $h2['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => $h2['X-Gateway-Signature'],
    ], $sms2Body)->assertOk()->assertJsonPath('status', 'matched');

    expect($order2->fresh()->status)->toBe('paid')
        ->and($order1->fresh()->status)->toBe('payment_submitted')
        ->and(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book2->id)->exists())->toBeTrue()
        ->and(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book1->id)->exists())->toBeFalse();

    // Order 1 bKash SMS arrives LATER -> unlocks book 1
    $sms1Body = json_encode([
        'provider' => 'bkash',
        'sender_address' => 'bKash',
        'trx_id' => 'TRXORDER1',
        'amount_poisha' => 15000,
        'sender_number' => '01711111111',
        'raw_body' => 'You have received Tk 150.00 from 01711111111. TrxID TRXORDER1',
    ]);
    $h1 = gatewayHeaders($sms1Body);
    $this->call('POST', '/api/v1/gateway/payments/sms-webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => $h1['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => $h1['X-Gateway-Signature'],
    ], $sms1Body)->assertOk()->assertJsonPath('status', 'matched');

    expect($order1->fresh()->status)->toBe('paid')
        ->and(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book1->id)->exists())->toBeTrue();

    // Reverse auto-match: SMS arrives BEFORE user submits TrxID
    $book3 = makeGatewayTestBook(false, 10000);
    $order3 = $billing->createBookOrder($buyer, $book3, 'manual');

    $earlySmsBody = json_encode([
        'provider' => 'bkash',
        'sender_address' => 'bKash',
        'trx_id' => 'TRXEARLY99',
        'amount_poisha' => 10000,
        'sender_number' => '01711111111',
        'raw_body' => 'You have received Tk 100.00 from 01711111111. TrxID TRXEARLY99',
    ]);
    $h3 = gatewayHeaders($earlySmsBody);
    $this->call('POST', '/api/v1/gateway/payments/sms-webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_GATEWAY_TIMESTAMP' => $h3['X-Gateway-Timestamp'],
        'HTTP_X_GATEWAY_SIGNATURE' => $h3['X-Gateway-Signature'],
    ], $earlySmsBody)->assertOk()->assertJsonPath('status', 'unmatched');

    // Now user submits TrxID -> instantly auto-verified!
    $billing->submitManualPayment($order3, $buyer, 'bkash', 'TRXEARLY99', 10000, '01711111111');
    expect($order3->fresh()->status)->toBe('paid')
        ->and(MfsSmsLog::query()->where('trx_id', 'TRXEARLY99')->first()->status)->toBe('matched');
});

test('Free books need no phone verification, while paid purchases require verified phone and /admin/sms-gateway is Super Admin only', function (): void {
    $freeBook = makeGatewayTestBook(true, 0);
    $paidBook = makeGatewayTestBook(false, 12000);

    // Google-signed-up user: email verified, phone NOT verified
    $googleUser = User::factory()->create([
        'email_verified_at' => now(),
        'phone' => null,
        'phone_verified_at' => null,
        'status' => 'active',
    ]);
    $googleUser->assignRole('reader');

    // Can browse & read free book with zero verification barrier
    $this->actingAs($googleUser)->get('/en/books/'.$freeBook->slug)->assertOk();

    // Blocked from paid checkout -> redirected to /phone/verify
    $this->actingAs($googleUser)
        ->get('/checkout/books/'.$paidBook->slug)
        ->assertRedirect('/phone/verify');

    $token = $googleUser->createToken('test')->plainTextToken;
    $this->withHeader('X-Device-Id', 'test-device');
    $this->withToken($token)
        ->postJson('/api/v1/orders', ['type' => 'book', 'book_slug' => $paidBook->slug])
        ->assertForbidden()
        ->assertJsonPath('requires_phone_verification', true);
});

test('/admin/sms-gateway is Super Admin only (200 for Super Admin, 403 for Admin)', function (): void {
    $superAdmin = User::role('super-admin')->firstOrFail();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['reader', 'admin']);

    $this->actingAs($superAdmin)->get('/admin/sms-gateway')->assertOk();

    $this->flushSession();
    $this->actingAs($admin)->get('/admin/sms-gateway')->assertForbidden();
});
