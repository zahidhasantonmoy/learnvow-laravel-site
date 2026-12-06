<?php

use App\Mail\AdminBroadcastMail;
use App\Models\AuditLog;
use App\Models\SmsCampaign;
use App\Models\SmsOutbox;
use App\Models\User;
use App\Services\SmsBroadcastService;
use App\Services\SmsGatewayService;
use Carbon\Carbon;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function signBroadcastGateway(string $rawBody, int $timestamp, string $secret): string
{
    return hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
}

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    config()->set('learnvow.gateway.secret', 'broadcast-test-secret');
});

test('both super-admin and admin can access /admin/sms-broadcast while reader gets 403', function (): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    $superAdmin->assignRole('super-admin');

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($superAdmin)->get('/admin/sms-broadcast')->assertOk();
    $this->actingAs($admin)->get('/admin/sms-broadcast')->assertOk();
    $this->actingAs($reader)->get('/admin/sms-broadcast')->assertForbidden();
});

test('individual notification supports SMS, Email, and Both with {name} personalization & audit log', function (): void {
    Mail::fake();

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $service = app(SmsBroadcastService::class);
    $res = $service->sendIndividual(
        actor: $admin,
        channel: 'both',
        phone: '01711223344',
        email: 'reader@example.com',
        message: 'Hello {name}, welcome to LearnVow!',
        emailSubject: 'Welcome Subject',
        emailBody: 'Hello {name}, full email body.',
        recipientName: 'Zahid Hasan',
    );

    expect($res['sms'])->not->toBeNull()
        ->and($res['sms']->phone)->toBe('+8801711223344')
        ->and($res['sms']->priority)->toBe(SmsOutbox::PRIORITY_INDIVIDUAL)
        ->and($res['sms']->message)->toBe('Hello Zahid, welcome to LearnVow!')
        ->and($res['email_queued'])->toBeTrue();

    Mail::assertSent(AdminBroadcastMail::class, function (AdminBroadcastMail $mail): bool {
        return $mail->hasTo('reader@example.com') && $mail->subjectLine === 'Welcome Subject';
    });

    expect(AuditLog::query()->where('action', 'sms.individual_sent')->where('actor_id', $admin->id)->exists())->toBeTrue();
});

test('bulk broadcast resolves segments, excludes banned users, deduplicates, and renders Spin-Tax', function (): void {
    Mail::fake();

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    User::factory()->create(['name' => 'Amina Khatun', 'phone' => '+8801711000001', 'email' => 'amina@example.com', 'plan' => 'premium', 'status' => 'active']);
    User::factory()->create(['name' => 'Karim Uddin', 'phone' => '+8801711000002', 'email' => 'karim@example.com', 'plan' => 'premium', 'status' => 'active']);
    User::factory()->create(['name' => 'Banned User', 'phone' => '+8801711000003', 'email' => 'banned@example.com', 'plan' => 'premium', 'status' => 'banned']);
    User::factory()->create(['name' => 'Free Reader', 'phone' => '+8801711000004', 'email' => 'free@example.com', 'plan' => 'free', 'status' => 'active']);

    $service = app(SmsBroadcastService::class);
    $campaign = $service->createBroadcastCampaign(
        actor: $admin,
        title: 'Premium Update',
        channel: 'both',
        segment: 'premium_subscribers',
        messageTemplate: '{Hello|Hi} {name}, new books added!',
        emailSubject: 'New Premium Books',
        emailBody: 'Dear {name}, check out the new books.',
        respectQuietHours: false,
    );

    expect($campaign->total_sms_recipients)->toBe(2)
        ->and($campaign->total_email_recipients)->toBe(2)
        ->and(SmsOutbox::query()->where('campaign_id', $campaign->id)->count())->toBe(2);

    $firstMsg = SmsOutbox::query()->where('campaign_id', $campaign->id)->firstOrFail()->message;
    expect($firstMsg)->not->toContain('{')
        ->and($firstMsg)->toContain('new books added!');

    Mail::assertSent(AdminBroadcastMail::class, 2);
});

test('OTP always claims before Broadcast, and phone include_broadcast=0 skips broadcasts', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $broadcast = app(SmsBroadcastService::class);
    $gateway = app(SmsGatewayService::class);

    // Queue 2 bulk broadcast SMS first (priority 1)
    $broadcast->createBroadcastCampaign(
        actor: $admin,
        title: 'Promo Blast',
        channel: 'sms',
        segment: 'custom_numbers',
        messageTemplate: 'Promo message',
        customContacts: "01711111111\n01722222222",
        respectQuietHours: false,
    );

    // Queue 1 OTP AFTER broadcasts (priority 10)
    $otp = $gateway->queueOtpSms('+8801799999999', '123456', 'auth', 'en');

    // 1. Phone with include_broadcast=0 receives ONLY the OTP
    $ts = now()->timestamp;
    $res = $this->withHeaders([
        'X-Gateway-Timestamp' => (string) $ts,
        'X-Gateway-Signature' => signBroadcastGateway('', $ts, 'broadcast-test-secret'),
    ])->getJson('/api/v1/gateway/sms/pending?limit=5&include_broadcast=0');

    $res->assertOk();
    expect($res->json('data'))->toHaveCount(1)
        ->and($res->json('data.0.id'))->toBe($otp->id)
        ->and($res->json('data.0.priority'))->toBe(SmsOutbox::PRIORITY_OTP);

    // 2. Queue another OTP and poll WITH include_broadcast=1 -> OTP MUST still come FIRST!
    $otp2 = $gateway->queueOtpSms('+8801788888888', '654321', 'auth', 'en');
    $claimed = $gateway->claimPendingSms(limit: 3, device: 'TestPhone', includeBroadcast: true);

    expect($claimed->first()->id)->toBe($otp2->id)
        ->and($claimed->count())->toBe(3);
});

test('paused/cancelled campaigns and BD quiet hours are respected while OTPs still send', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $broadcast = app(SmsBroadcastService::class);
    $gateway = app(SmsGatewayService::class);

    $campaign = $broadcast->createBroadcastCampaign(
        actor: $admin,
        title: 'Night Safe Promo',
        channel: 'sms',
        segment: 'custom_numbers',
        messageTemplate: 'Hello {name}',
        customContacts: "01733333333\n01744444444",
        respectQuietHours: true,
    );

    // Pause -> 0 claimed
    $broadcast->pauseCampaign($admin, $campaign);
    expect($gateway->claimPendingSms(5, 'Phone', true))->toHaveCount(0);

    // Resume during BD night (23:30 Asia/Dhaka) -> broadcast skipped, OTP still claimed!
    $broadcast->resumeCampaign($admin, $campaign);
    Carbon::setTestNow(Carbon::create(2026, 12, 6, 23, 30, 0, 'Asia/Dhaka'));
    $otp = $gateway->queueOtpSms('+8801755555555', '998877', 'auth', 'en');

    $nightClaimed = $gateway->claimPendingSms(5, 'Phone', true);
    expect($nightClaimed)->toHaveCount(1)
        ->and($nightClaimed->first()->id)->toBe($otp->id);

    // Cancel -> remaining pending rows become cancelled
    Carbon::setTestNow();
    $cancelled = $broadcast->cancelCampaign($admin, $campaign);
    expect($cancelled)->toBe(2)
        ->and($campaign->fresh()->status)->toBe(SmsCampaign::STATUS_CANCELLED);
});
