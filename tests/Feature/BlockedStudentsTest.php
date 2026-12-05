<?php

use App\Http\Controllers\Api\AccessController;
use App\Models\BlockedStudent;
use App\Models\PcAccessLogs;
use App\Models\User;
use App\Services\ClientSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function blockedStudentAdmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

it('paginates blocked students on the settings page', function () {
    for ($i = 1; $i <= 6; $i++) {
        BlockedStudent::create([
            'student_number' => "2026-000{$i}",
            'student_name' => "Student {$i}",
            'reason' => "Reason {$i}",
            'is_active' => true,
        ]);
    }

    $admin = blockedStudentAdmin();

    $this->actingAs($admin)
        ->get(route('settings.index', ['tab' => 'blocked-students']))
        ->assertOk()
        ->assertSee('Student Blocking Rules')
        ->assertSee('Student 6')
        ->assertDontSee('Student 1');

    $this->actingAs($admin)
        ->get(route('settings.index', ['tab' => 'blocked-students', 'blocked_page' => 2]))
        ->assertOk()
        ->assertSee('Student 1');
});

it('adds, toggles, and deletes a blocked student from settings', function () {
    $admin = blockedStudentAdmin();

    $this->actingAs($admin)
        ->post(route('settings.blocked-students.store'), [
            'block_type' => 'permanent',
            'student_number' => '2310111-1',
            'rfid_uid' => '04a3b2c1',
            'student_name' => 'Juan Dela Cruz',
            'reason' => 'Unreturned lab headset',
            'expires_at' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertRedirect(route('settings.index', [
            'tab' => 'blocked-students',
            'block_subtab' => 'permanent',
        ]).'#blocked-students');

    $blocked = BlockedStudent::firstOrFail();
    expect($blocked->rfid_uid)->toBe('04A3B2C1')
        ->and($blocked->is_active)->toBeTrue()
        ->and($blocked->expires_at)->toBeNull()
        ->and($blocked->blocked_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->put(route('settings.blocked-students.update', $blocked), [
            'toggle_only' => '1',
            'block_subtab' => 'permanent',
        ])
        ->assertRedirect(route('settings.index', [
            'tab' => 'blocked-students',
            'block_subtab' => 'permanent',
        ]).'#blocked-students');

    expect($blocked->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('settings.blocked-students.destroy', [
            'blockedStudent' => $blocked,
            'block_subtab' => 'permanent',
        ]))
        ->assertRedirect(route('settings.index', [
            'tab' => 'blocked-students',
            'block_subtab' => 'permanent',
        ]).'#blocked-students');

    expect(BlockedStudent::count())->toBe(0);
});

it('requires an expiration date for temporary blocks and separates permanent vs temporary submenus', function () {
    $admin = blockedStudentAdmin();

    $this->actingAs($admin)
        ->post(route('settings.blocked-students.store'), [
            'block_type' => 'temporary',
            'student_number' => '2026-9999',
        ])
        ->assertSessionHasErrors('expires_at');

    $this->actingAs($admin)
        ->post(route('settings.blocked-students.store'), [
            'block_type' => 'temporary',
            'student_number' => '2026-9999',
            'student_name' => 'Temp Student',
            'expires_at' => now()->addDay()->toDateTimeString(),
        ])
        ->assertRedirect(route('settings.index', [
            'tab' => 'blocked-students',
            'block_subtab' => 'temporary',
        ]).'#blocked-students');

    BlockedStudent::create([
        'student_number' => '2026-1111',
        'student_name' => 'Perm Student',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('settings.index', ['tab' => 'blocked-students', 'block_subtab' => 'permanent']))
        ->assertOk()
        ->assertSee('Perm Student')
        ->assertDontSee('Temp Student');

    $this->actingAs($admin)
        ->get(route('settings.index', ['tab' => 'blocked-students', 'block_subtab' => 'temporary']))
        ->assertOk()
        ->assertSee('Temp Student')
        ->assertDontSee('Perm Student');
});

it('sends active blocked students to the client in device config and access endpoint', function () {
    sessionTestDevice();

    BlockedStudent::create([
        'student_number' => '2310111-1',
        'rfid_uid' => '04A3B2C1',
        'student_name' => 'Blocked Student',
        'reason' => 'Suspended access',
        'is_active' => true,
    ]);

    BlockedStudent::create([
        'student_number' => '2310999-9',
        'reason' => 'Paused block',
        'is_active' => false,
    ]);

    BlockedStudent::create([
        'student_number' => '2310888-8',
        'reason' => 'Expired block',
        'is_active' => true,
        'expires_at' => now()->subMinute(),
    ]);

    $this->withHeader('X-Device-Token', 'test-token')
        ->getJson('/api/device/config')
        ->assertOk()
        ->assertJsonPath('config.student_blocking_enabled', true)
        ->assertJsonCount(1, 'config.blocked_students')
        ->assertJsonPath('config.blocked_students.0.student_number', '2310111-1')
        ->assertJsonPath('config.blocked_students.0.reason', 'Suspended access');

    $this->withHeader('X-Device-Token', 'test-token')
        ->getJson('/api/access/blocked-students')
        ->assertOk()
        ->assertJsonPath('enabled', true)
        ->assertJsonCount(1, 'blocked_students')
        ->assertJsonPath('blocked_students.0.rfid_uid', '04A3B2C1');
});

it('denies blocked students during access scan and logs the denial', function () {
    sessionTestDevice();

    Http::fake([
        '*' => Http::response([
            'StudentNo' => '2310111-1',
            'LastName' => 'DELA CRUZ',
            'FirstName' => 'Juan',
            'MiddleName' => 'Reyes',
            'Sex' => 'M',
            'Course' => 'BSIT',
            'CardNo' => '04A3B2C1',
        ], 200),
    ]);

    BlockedStudent::create([
        'student_number' => '2310111-1',
        'reason' => 'Library clearance hold',
        'is_active' => true,
    ]);

    $this->withHeader('X-Device-Token', 'test-token')
        ->postJson('/api/access/scan', [
            'rfid_uid' => '04A3B2C1',
            'pc_port' => 1,
        ])
        ->assertOk()
        ->assertJson([
            'allowed' => false,
            'code' => AccessController::CODE_STUDENT_BLOCKED,
            'block_type' => 'permanent',
            'reason' => 'Library clearance hold',
            'hint' => ClientSettings::DEFAULT_STUDENT_BLOCKING_PERMANENT_HINT,
        ]);

    $log = PcAccessLogs::where('event_type', 'denied')->firstOrFail();
    expect($log->student_external_id)->toBe('2310111-1')
        ->and($log->reason)->toBe('Library clearance hold');
});

it('returns distinct client messages for permanent and temporary blocked students', function () {
    sessionTestDevice();

    BlockedStudent::create([
        'student_number' => '2310111-1',
        'rfid_uid' => '04A3B2C1',
        'is_active' => true,
    ]);

    BlockedStudent::create([
        'student_number' => '2310222-2',
        'rfid_uid' => '04A3B2C2',
        'is_active' => true,
        'expires_at' => now()->addHours(2),
    ]);

    $configResponse = $this->withHeader('X-Device-Token', 'test-token')
        ->getJson('/api/device/config')
        ->assertOk();

    $blockedList = $configResponse->json('config.blocked_students');
    expect($blockedList)->toHaveCount(2)
        ->and($blockedList[0]['block_type'])->toBe('permanent')
        ->and($blockedList[0]['reason'])->toBe(BlockedStudent::DEFAULT_PERMANENT_REASON)
        ->and($blockedList[0]['hint'])->toBe(ClientSettings::DEFAULT_STUDENT_BLOCKING_PERMANENT_HINT)
        ->and($blockedList[1]['block_type'])->toBe('temporary')
        ->and($blockedList[1]['reason'])->toBe(BlockedStudent::DEFAULT_TEMPORARY_REASON)
        ->and($blockedList[1]['hint'])->toBe(ClientSettings::DEFAULT_STUDENT_BLOCKING_TEMPORARY_HINT);

    Http::fake([
        '*' => Http::response([
            'StudentNo' => '2310222-2',
            'LastName' => 'SANTOS',
            'FirstName' => 'Maria',
            'MiddleName' => '',
            'Sex' => 'F',
            'Course' => 'BSCS',
            'CardNo' => '04A3B2C2',
        ], 200),
    ]);

    $this->withHeader('X-Device-Token', 'test-token')
        ->postJson('/api/access/scan', [
            'rfid_uid' => '04A3B2C2',
            'pc_port' => 1,
        ])
        ->assertOk()
        ->assertJson([
            'allowed' => false,
            'code' => AccessController::CODE_STUDENT_BLOCKED,
            'block_type' => 'temporary',
            'reason' => BlockedStudent::DEFAULT_TEMPORARY_REASON,
            'hint' => ClientSettings::DEFAULT_STUDENT_BLOCKING_TEMPORARY_HINT,
        ]);
});
