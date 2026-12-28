<?php

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('AUTH-QA-2: renders Bengali validation messages and Bengali copyright year on /bn/forgot-password', function (): void {
    $this->get('/bn/forgot-password')
        ->assertOk()
        ->assertSee('২০২৬')
        ->assertSee('href="/favicon.svg"', false);

    $this->withCookie('learnvow_locale', 'bn')
        ->from('/bn/forgot-password')
        ->post('/forgot-password', ['email' => ''])
        ->assertRedirect('/bn/forgot-password')
        ->assertSessionHasErrors('email');

    $errors = session('errors')->get('email');
    expect($errors[0])->toContain('ইমেইল ঠিকানা');
    expect($errors[0])->not->toContain('The email field is required.');
});

it('AUTH-QA-3: includes HTML5 pattern validation on /become-author bkash_number input', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($reader, 'web')
        ->get('/become-author')
        ->assertOk()
        ->assertSee('pattern="(\+?88)?01[3-9][0-9]{8}"', false);
});

it('AUTH-QA-4: serves localized /en/library and /bn/library instead of 404', function (): void {
    $this->get('/en/library')->assertRedirect('/login');
    $this->get('/bn/library')->assertRedirect('/login');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($reader, 'web')->get('/en/library')->assertOk();
    $this->actingAs($reader, 'web')->get('/bn/library')->assertOk();
});
