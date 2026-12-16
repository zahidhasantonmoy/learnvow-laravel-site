<?php

use App\Models\Author;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders all 13 Author Studio screens in Quiet Daylight across EN and BN with reader switch', function (): void {
    $authorUser = User::factory()->create([
        'name' => 'Tanvir Ahmed',
        'email' => 'author-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $authorUser->syncRoles(['reader', 'author']);

    Author::factory()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Tanvir Ahmed',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);

    $routes = [
        '/author/dashboard',
        '/author/books',
        '/author/books/create',
        '/author/earnings',
        '/author/payouts',
        '/author/pool',
        '/author/analytics',
        '/author/audio',
        '/author/reviews',
        '/author/promotions',
        '/author/settings',
        '/author/tax-kyc',
        '/author/print-copies',
    ];

    foreach ($routes as $uri) {
        $this->actingAs($authorUser)
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('#0F5C73', false)
            ->assertSee('#F6F8FA', false)
            ->assertSee('Author Studio')
            ->assertSee('Switch to Reader')
            ->assertDontSee('author.nav.')
            ->assertDontSee('author.dashboard.')
            ->assertDontSee('author.statuses.');
    }

    // Switch to Bangla via POST /locale
    $this->actingAs($authorUser)
        ->post('/locale', ['locale' => 'bn', 'redirect' => '/author/dashboard'])
        ->assertRedirect('/author/dashboard');

    foreach ($routes as $uri) {
        $this->actingAs($authorUser->fresh())
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertSee('অথর স্টুডিও')
            ->assertSee('পাঠক মোডে ফিরুন')
            ->assertDontSee('author.nav.')
            ->assertDontSee('author.dashboard.')
            ->assertDontSee('author.statuses.');
    }
});

it('blocks plain Reader accounts from accessing /author/dashboard', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $response = $this->actingAs($reader)->get('/author/dashboard');
    expect($response->status())->toBeIn([302, 403]);
});
