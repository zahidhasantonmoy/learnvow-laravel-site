<?php

use App\Models\User;
use Illuminate\Support\Arr;

it('defaults to English at root and ignores IP headers', function () {
    $this->withHeaders([
        'CF-IPCountry' => 'BD',
        'X-Forwarded-For' => '103.112.53.1',
    ])->get('/')
        ->assertOk()
        ->assertHeader('Content-Language', 'en');
});

it('serves explicit localized routes for en and bn', function () {
    $this->get('/en')
        ->assertOk()
        ->assertHeader('Content-Language', 'en');

    $this->get('/bn')
        ->assertOk()
        ->assertHeader('Content-Language', 'bn');
});

it('gives user preference priority over Accept-Language and persists switch via cookie and account', function () {
    $this->withHeaders(['Accept-Language' => 'bn-BD,bn;q=0.9'])
        ->withCookie(config('learnvow.locale_cookie'), 'en')
        ->get('/')
        ->assertOk()
        ->assertHeader('Content-Language', 'en');

    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->withHeaders(['Accept-Language' => 'bn-BD,bn;q=0.9'])
        ->withCookie(config('learnvow.locale_cookie'), 'bn')
        ->get('/')
        ->assertOk()
        ->assertHeader('Content-Language', 'en');

    $response = $this->actingAs($user)->post(route('locale.switch'), [
        'locale' => 'bn',
        'redirect' => '/en',
    ]);

    $response->assertRedirect('/bn')
        ->assertCookie(config('learnvow.locale_cookie'), 'bn');

    expect($user->fresh()->locale)->toBe('bn');
});

it('rejects invalid locales and external redirect targets', function () {
    $this->post(route('locale.switch'), [
        'locale' => 'fr',
    ])->assertSessionHasErrors('locale');

    $this->post(route('locale.switch'), [
        'locale' => 'bn',
        'redirect' => 'https://evil.example/phish',
    ])->assertRedirect('/bn');

    $this->post(route('locale.switch'), [
        'locale' => 'bn',
        'redirect' => '//evil.example/phish',
    ])->assertRedirect('/bn');
});

it('keeps en and bn locale files synchronized with identical keys', function () {
    $en = Arr::dot(require lang_path('en/learnvow.php'));
    $bn = Arr::dot(require lang_path('bn/learnvow.php'));

    expect(array_keys($bn))->toEqual(array_keys($en));
});
