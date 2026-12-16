<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders Reader Quiet Daylight screens across EN and BN with Account Balance labeling and zero raw keys', function (): void {
    $reader = User::factory()->create([
        'name' => 'QA Reader',
        'email' => 'reader-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $reader->assignRole('reader');

    $routes = [
        '/en/my-library',
        '/subscription',
        '/wallet',
        '/offline-library',
        '/wishlist',
        '/collections',
        '/reading-stats',
        '/vocabulary',
        '/vocabulary/quiz',
        '/orders',
        '/gifts/redeem',
        '/print-orders',
        '/support',
        '/notifications',
        '/referrals',
        '/account/profile',
        '/account/devices',
        '/reports/create',
        '/become-author',
    ];

    foreach ($routes as $uri) {
        $this->actingAs($reader)
            ->get($uri)
            ->assertOk()
            ->assertSee('#F6F8FA', false)
            ->assertSee('#0F5C73', false)
            ->assertDontSee('engagement.report.')
            ->assertDontSee('billing.wallet.');
    }

    // Account Balance wording check on /wallet
    $this->actingAs($reader)
        ->get('/wallet')
        ->assertOk()
        ->assertSee('Account Balance');

    // Switch to Bangla and verify key routes
    $this->actingAs($reader)
        ->post('/locale', ['locale' => 'bn', 'redirect' => '/wallet'])
        ->assertRedirect('/wallet');

    foreach (['/bn/my-library', '/subscription', '/wallet', '/reports/create', '/account/profile', '/account/devices'] as $uri) {
        $this->actingAs($reader->fresh())
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertDontSee('engagement.report.');
    }

    $this->actingAs($reader->fresh())
        ->get('/wallet')
        ->assertOk()
        ->assertSee('অ্যাকাউন্ট ব্যালেন্স');
});

it('submits LV-101 abuse/copyright report with 48h SLA due date', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'locale' => 'en']);
    $reader->assignRole('reader');

    $authorUser = User::factory()->create(['status' => 'active']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'title' => 'Sample Reported Book']);

    $this->actingAs($reader)
        ->post('/reports', [
            'book_id' => $book->id,
            'reason' => 'copyright',
            'details' => 'This chapter appears to duplicate copyrighted material without permission.',
            'evidence_url' => 'https://example.com/proof',
        ])
        ->assertRedirect('/reports/create')
        ->assertSessionHas('status');

    $report = Report::query()->where('reporter_id', $reader->id)->latest('id')->first();
    expect($report)->not->toBeNull()
        ->and($report->reportable_id)->toBe($book->id)
        ->and($report->reason)->toBe('copyright')
        ->and($report->status)->toBe('open')
        ->and($report->sla_due_at)->not->toBeNull();
});
