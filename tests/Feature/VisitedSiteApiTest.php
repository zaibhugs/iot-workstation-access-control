<?php

use App\Models\PcVisitedSite;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records normalized domains for a live session', function () {
    $device = sessionTestDevice();
    $sessionId = sessionTestStart($device);

    $this->withHeader('X-Device-Token', 'test-token')
        ->postJson('/api/access/visited-sites', [
            'session_id' => $sessionId,
            'sites' => [
                ['domain' => 'https://www.YouTube.com/watch?v=abc', 'browser' => 'edge', 'seconds' => 30],
                ['domain' => 'youtube.com', 'browser' => 'edge', 'seconds' => 15],
                ['domain' => 'docs.google.com/path?q=1', 'browser' => 'chrome', 'seconds' => 20],
                ['domain' => 'not a domain', 'browser' => 'chrome', 'seconds' => 5],
                ['domain' => 'ftp://example.com/file', 'browser' => 'chrome', 'seconds' => 10],
                ['domain' => 'example.com', 'browser' => 'chrome', 'seconds' => 0],
            ],
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'recorded' => 2,
        ]);

    expect(PcVisitedSite::count())->toBe(2);

    $youtube = PcVisitedSite::where('domain', 'youtube.com')->firstOrFail();

    expect($youtube->browser)->toBe('edge')
        ->and($youtube->seconds)->toBe(45)
        ->and($youtube->rfid_uid)->toBe('04A3B2C1');

    expect(PcVisitedSite::where('domain', 'docs.google.com')->exists())->toBeTrue();
});

it('requires a paired device token', function () {
    $this->postJson('/api/access/visited-sites', [
        'session_id' => 'missing-session',
        'sites' => [
            ['domain' => 'example.com', 'browser' => 'edge', 'seconds' => 10],
        ],
    ])->assertUnauthorized();
});
