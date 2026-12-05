<?php

use App\Models\BlockedDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function blockedDomainAdmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

it('shows the blocked domains settings tab', function () {
    $this->actingAs(blockedDomainAdmin())
        ->get(route('settings.index', ['tab' => 'blocked']))
        ->assertOk()
        ->assertSee('Blocked Domains')
        ->assertSee('Add blocked domain');
});

it('creates a normalized blocked domain', function () {
    $this->actingAs(blockedDomainAdmin())
        ->post(route('settings.blocked-domains.store'), [
            'domain' => 'https://www.YouTube.com/watch?v=abc',
            'note' => ' Video ',
            'is_enabled' => '1',
            'tab' => 'blocked',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'blocked']));

    $domain = BlockedDomain::firstOrFail();

    expect($domain->domain)->toBe('youtube.com')
        ->and($domain->note)->toBe('Video')
        ->and($domain->is_enabled)->toBeTrue();
});

it('rejects invalid blocked domains', function () {
    $this->actingAs(blockedDomainAdmin())
        ->from(route('settings.index', ['tab' => 'blocked']))
        ->post(route('settings.blocked-domains.store'), [
            'domain' => 'not a domain',
            'is_enabled' => '1',
            'tab' => 'blocked',
        ])
        ->assertSessionHasErrors('domain');

    expect(BlockedDomain::count())->toBe(0);
});

it('rejects duplicate blocked domains after normalization', function () {
    BlockedDomain::create(['domain' => 'facebook.com', 'is_enabled' => true]);

    $this->actingAs(blockedDomainAdmin())
        ->from(route('settings.index', ['tab' => 'blocked']))
        ->post(route('settings.blocked-domains.store'), [
            'domain' => 'https://www.facebook.com/',
            'is_enabled' => '1',
            'tab' => 'blocked',
        ])
        ->assertSessionHasErrors('domain');

    expect(BlockedDomain::count())->toBe(1);
});

it('updates and disables a blocked domain', function () {
    $domain = BlockedDomain::create([
        'domain' => 'youtube.com',
        'note' => null,
        'is_enabled' => true,
    ]);

    $this->actingAs(blockedDomainAdmin())
        ->put(route('settings.blocked-domains.update', $domain), [
            'domain' => 'm.youtube.com',
            'note' => 'Mobile',
            'tab' => 'blocked',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'blocked']));

    $domain->refresh();

    expect($domain->domain)->toBe('m.youtube.com')
        ->and($domain->note)->toBe('Mobile')
        ->and($domain->is_enabled)->toBeFalse();
});

it('deletes a blocked domain', function () {
    $domain = BlockedDomain::create([
        'domain' => 'youtube.com',
        'is_enabled' => true,
    ]);

    $this->actingAs(blockedDomainAdmin())
        ->delete(route('settings.blocked-domains.destroy', $domain))
        ->assertRedirect(route('settings.index', ['tab' => 'blocked']));

    expect(BlockedDomain::query()->count())->toBe(0);
});
