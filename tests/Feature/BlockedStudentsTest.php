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
            'student_number' => '2310111-1',
            'rfid_uid' => '04a3b2c1',
            'student_name' => 'Juan Dela Cruz',
            'reason' => 'Unreturned lab headset',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'blocked-students']).'#blocked-students');

    $blocked = BlockedStudent::firstOrFail();
    expect($blocked->rfid_uid)->toBe('04A3B2C1')
        ->and($blocked->is_active)->toBeTrue()
        ->and($blocked->blocked_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->put(route('settings.blocked-students.update', $blocked), [
            'toggle_only' => '1',
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'blocked-students']).'#blocked-students');

    expect($blocked->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('settings.blocked-students.destroy', $blocked))
        ->assertRedirect(route('settings.index', ['tab' => 'blocked-students']).'#blocked-students');

    expect(BlockedStudent::count())->toBe(0);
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
            'reason' => 'Library clearance hold',
            'hint' => ClientSettings::DEFAULT_STUDENT_BLOCKING_HINT,
        ]);

    $log = PcAccessLogs::where('event_type', 'denied')->firstOrFail();
    expect($log->student_external_id)->toBe('2310111-1')
        ->and($log->reason)->toBe('Library clearance hold');
});
