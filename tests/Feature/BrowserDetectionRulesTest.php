<?php

use App\Models\BrowserDetectionRule;
use App\Models\User;
use App\Services\ClientSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function browserRuleAdmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

it('shows the built-in rules on the browser detection settings tab', function () {
    $this->actingAs(browserRuleAdmin())
        ->get(route('settings.index', ['tab' => 'browser']))
        ->assertOk()
        ->assertSee('Browser Detection')
        ->assertSee('Reset Defaults')
        ->assertSee('Edge')
        ->assertSee('Chrome')
        ->assertSee('msedge');
});

it('creates a normalized browser detection rule', function () {
    $this->actingAs(browserRuleAdmin())
        ->post(route('settings.browser-rules.store'), [
            'display_name' => '  Brave  ',
            'family' => 'chromium',
            'process_names' => 'Brave.exe, brave-browser, BRAVE.exe',
            'sort_order' => 30,
            'is_enabled' => '1',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'browser']));

    $rule = BrowserDetectionRule::where('display_name', 'Brave')->firstOrFail();

    expect($rule->family)->toBe('chromium')
        ->and($rule->process_names)->toBe('brave, brave-browser')
        ->and($rule->is_enabled)->toBeTrue()
        ->and($rule->sort_order)->toBe(30);
});

it('rejects invalid process names', function () {
    $this->actingAs(browserRuleAdmin())
        ->from(route('settings.index', ['tab' => 'browser']))
        ->post(route('settings.browser-rules.store'), [
            'display_name' => 'Bad',
            'family' => 'chromium',
            'process_names' => 'chrome; rm -rf',
            'is_enabled' => '1',
        ])
        ->assertSessionHasErrors('process_names');

    expect(BrowserDetectionRule::where('display_name', 'Bad')->exists())->toBeFalse();
});

it('updates a rule and removes it from the client config when disabled', function () {
    $rule = BrowserDetectionRule::where('display_name', 'Edge')->firstOrFail();

    $this->actingAs(browserRuleAdmin())
        ->put(route('settings.browser-rules.update', $rule), [
            'display_name' => 'Edge (renamed)',
            'family' => 'chromium',
            'process_names' => 'msedge, msxedgex',
            'sort_order' => 15,
            'is_enabled' => '0',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'browser']));

    $rule->refresh();

    expect($rule->display_name)->toBe('Edge (renamed)')
        ->and($rule->process_names)->toBe('msedge, msxedgex')
        ->and($rule->is_enabled)->toBeFalse();

    $names = array_column(app(ClientSettings::class)->browserDetectionRules(), 'display_name');

    expect($names)->not->toContain('Edge (renamed)')
        ->and($names)->toContain('Chrome');
});

it('deletes a rule and resets the defaults', function () {
    $rule = BrowserDetectionRule::where('display_name', 'Edge')->firstOrFail();

    $this->actingAs(browserRuleAdmin())
        ->delete(route('settings.browser-rules.destroy', $rule))
        ->assertRedirect(route('settings.index', ['tab' => 'browser']));

    expect(BrowserDetectionRule::where('display_name', 'Edge')->exists())->toBeFalse();

    BrowserDetectionRule::query()->delete();

    $this->actingAs(browserRuleAdmin())
        ->post(route('settings.browser-rules.reset'))
        ->assertRedirect(route('settings.index', ['tab' => 'browser']));

    expect(BrowserDetectionRule::count())->toBe(3)
        ->and(BrowserDetectionRule::where('display_name', 'Edge')->exists())->toBeTrue()
        ->and(BrowserDetectionRule::where('display_name', 'Chrome')->exists())->toBeTrue()
        ->and(BrowserDetectionRule::where('display_name', 'Firefox')->exists())->toBeTrue();
});

it('exposes enabled rules to an authenticated device', function () {
    BrowserDetectionRule::create([
        'display_name' => 'Old Browser',
        'family' => 'chromium',
        'process_names' => 'oldbrowser',
        'is_enabled' => false,
        'sort_order' => 5,
    ]);

    BrowserDetectionRule::create([
        'display_name' => 'Brave',
        'family' => 'chromium',
        'process_names' => 'brave, brave-browser',
        'is_enabled' => true,
        'sort_order' => 30,
    ]);

    sessionTestDevice();

    $rules = $this->getJson('/api/device/config', ['X-Device-Token' => 'test-token'])
        ->assertOk()
        ->json('config.browser_detection_rules');

    $names = array_column($rules, 'display_name');

    expect($names)->toBe(['Edge', 'Chrome', 'Brave']);

    $brave = collect($rules)->firstWhere('display_name', 'Brave');

    expect($brave['process_names'])->toBe(['brave', 'brave-browser'])
        ->and($brave['is_enabled'])->toBeTrue();

    expect($names)->not->toContain('Old Browser');
});

it('falls back to the built-in rules when none are enabled', function () {
    BrowserDetectionRule::query()->update(['is_enabled' => false]);

    $names = array_column(app(ClientSettings::class)->browserDetectionRules(), 'display_name');

    expect($names)->toBe(['Edge', 'Chrome', 'Firefox']);
});
