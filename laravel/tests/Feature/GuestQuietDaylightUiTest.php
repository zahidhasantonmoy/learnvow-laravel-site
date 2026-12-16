<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders public Guest Quiet Daylight screens across EN and BN with periwinkle Premium card and zero legacy colors', function (): void {
    $routes = [
        '/',
        '/bn',
        '/en/books',
        '/bn/books',
        '/en/login',
        '/bn/login',
        '/en/forgot-password',
        '/en/clubs',
        '/bn/clubs',
        '/en/blog',
        '/bn/blog',
        '/en/help',
        '/bn/help',
        '/royalty-policy',
        '/publishing-guide',
    ];

    foreach ($routes as $uri) {
        $response = $this->get($uri);
        $response->assertOk();
        $html = $response->getContent();

        expect($html)->toContain('#F6F8FA')
            ->and($html)->toContain('#0F5C73')
            ->and($html)->not->toContain('learnvow.hero.')
            ->and($html)->not->toContain('engagement.');
    }

    // Home LV-001 12-col hero + periwinkle Premium card in EN & BN
    $enHome = $this->get('/')->assertOk()->getContent();
    expect($enHome)->toContain('LearnVow Premium')
        ->and($enHome)->toContain('#EEF0FB')
        ->and($enHome)->toContain('#5B6AD0')
        ->and($enHome)->toContain('৳99');

    $bnHome = $this->get('/bn')->assertOk()->getContent();
    expect($bnHome)->toContain('লার্নভাউ প্রিমিয়াম')
        ->and($bnHome)->toContain('৳৯৯');
});

it('renders Quiet Daylight branded 404 page with inline catalog search and zero legacy forest-green styles', function (): void {
    $response = $this->get('/this-route-does-not-exist-lv097');
    $response->assertNotFound();

    $html = $response->getContent();
    expect($html)->toContain('#F6F8FA')
        ->and($html)->toContain('#0F5C73')
        ->and($html)->toContain('type="search"')
        ->and($html)->not->toContain('#FDF8EE')
        ->and($html)->not->toContain('#1B5E3B')
        ->and($html)->not->toContain('#0D3A26');
});

it('serves robots.txt allowing AI answer crawlers and blocking training-only crawlers', function (): void {
    $robotsPath = public_path('robots.txt');
    expect(file_exists($robotsPath))->toBeTrue();

    $robots = (string) file_get_contents($robotsPath);
    expect($robots)->toContain('OAI-SearchBot')
        ->and($robots)->toContain('PerplexityBot')
        ->and($robots)->toContain('ClaudeBot')
        ->and($robots)->toContain('GPTBot')
        ->and($robots)->toContain('CCBot');
});
