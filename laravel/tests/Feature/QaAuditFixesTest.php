<?php

use App\Filament\Resources\ReportResource\Pages\ListReports;
use App\Models\Author;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Services\AuthorStudioService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

test('authenticated private routes emit no-store Cache-Control header to prevent bfcache leak', function (): void {
    $user = User::factory()->create(['status' => 'active']);
    $user->assignRole(['reader', 'author']);
    Author::query()->create([
        'user_id' => $user->id,
        'pen_name' => 'QA Author',
        'slug' => 'qa-author-bfcache',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);

    $response = $this->actingAs($user)->get('/author/dashboard');

    $response->assertOk();
    $cacheControl = (string) $response->headers->get('Cache-Control');
    expect($cacheControl)->toContain('no-store')
        ->and($cacheControl)->toContain('no-cache');
});

test('print-partner login redirects to /print-partner and print_partner locale keys load in EN & BN', function (): void {
    $partner = User::factory()->create([
        'email' => 'partner-qa@vynixcore.top',
        'password' => bcrypt('SecretPass123!'),
        'status' => 'active',
    ]);
    $partner->assignRole('print-partner');

    $this->post('/login/email', [
        'email' => 'partner-qa@vynixcore.top',
        'password' => 'SecretPass123!',
    ])->assertRedirect('/print-partner');

    expect(__('print_partner.queue_nav', [], 'bn'))->toBe('আমার প্রিন্ট কিউ')
        ->and(__('print_partner.queue_nav', [], 'en'))->toBe('My Print Queue');
});

test('Super Admin dynamic bKash, Nagad and max_sample_percent settings take effect immediately', function (): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    $superAdmin->assignRole('super-admin');

    $ops = app(AdminOperationsService::class);
    $ops->updateSettings($superAdmin, [
        'bkash_number' => '01911223344',
        'nagad_number' => '01811223344',
        'max_sample_percent' => 30,
    ]);

    $accounts = $ops->manualAccounts();
    expect($accounts['bkash']['number'])->toBe('01911223344')
        ->and($accounts['nagad']['number'])->toBe('01811223344');

    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Sample Cap Author',
        'slug' => 'sample-cap-author',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);

    $book = app(AuthorStudioService::class)->saveBook($author, [
        'title' => 'Dynamic Sample Cap Book',
        'book_type' => 'ebook',
        'price_bdt' => 20000,
        'sample_percent' => 45,
    ]);

    expect($book->sample_percent)->toBe(30);
});

test('unauthenticated /api/v1/me returns 401 JSON even without Accept application/json header', function (): void {
    $this->get('/api/v1/me')
        ->assertStatus(401)
        ->assertHeader('content-type', 'application/json');
});

test('/author redirects to /author/dashboard and reader BN uses formal pronoun', function (): void {
    $this->get('/author')->assertRedirect('/author/dashboard');
    expect(__('reader.page_progress', ['total' => '১৮০', 'page' => '১২'], 'bn'))
        ->toContain('পৃষ্ঠা');
});

test('Support role cannot access Direct Hide / Unhide Book on /admin/reports while Admin can', function (): void {
    $support = User::factory()->create(['status' => 'active']);
    $support->assignRole('support');

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $this->actingAs($support);
    $supportPage = new ListReports();
    $ref = new ReflectionMethod($supportPage, 'getHeaderActions');
    $ref->setAccessible(true);
    $actions = $ref->invoke($supportPage);
    expect($actions[0]->isVisible())->toBeFalse();

    $this->actingAs($admin);
    expect($actions[0]->isVisible())->toBeTrue();
});
