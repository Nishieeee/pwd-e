<?php

use App\Livewire\Admin\AccessibilityAuditor;
use App\Models\AccessibilityLog;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['candidate', 'employer', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

function auditorAdmin(): User
{
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'verified_at' => now()]);
    $admin->assignRole('admin');

    return $admin;
}

function accessibilityLog(array $attributes = []): AccessibilityLog
{
    return AccessibilityLog::create(array_merge([
        'source' => 'automated',
        'page' => '/jobs',
        'metric' => 'color-contrast',
        'severity' => 'warning',
        'details' => ['rule' => 'WCAG 2.1 AA 1.4.3', 'help' => 'Test finding.'],
        'created_at' => now(),
    ], $attributes));
}

test('guests are redirected from the accessibility auditor', function () {
    $this->get(route('admin.accessibility'))->assertRedirect(route('login'));
});

test('non-admin users cannot open the accessibility auditor', function () {
    $user = User::factory()->create(['role' => 'candidate', 'status' => 'active', 'verified_at' => now()]);
    $user->assignRole('candidate');

    $this->actingAs($user)->get(route('admin.accessibility'))->assertForbidden();
});

test('admin can view accessibility findings and filter them', function () {
    $admin = auditorAdmin();
    accessibilityLog(['page' => '/jobs', 'metric' => 'color-contrast', 'severity' => 'error']);
    accessibilityLog(['page' => '/profile/builder', 'metric' => 'form-label', 'severity' => 'warning']);

    $this->actingAs($admin)->get(route('admin.accessibility'))->assertOk()->assertSee('Platform Accessibility Auditor');

    Livewire::actingAs($admin)
        ->test(AccessibilityAuditor::class)
        ->assertSee('/jobs')
        ->assertSee('/profile/builder')
        ->set('severityFilter', 'error')
        ->assertSee('/jobs')
        ->assertDontSee('/profile/builder')
        ->set('pageFilter', 'profile')
        ->assertSee('No accessibility findings match your filters');
});

test('admin can mark a finding as reviewed', function () {
    $admin = auditorAdmin();
    $log = accessibilityLog();

    Livewire::actingAs($admin)
        ->test(AccessibilityAuditor::class)
        ->call('markReviewed', $log->id)
        ->assertHasNoErrors();

    expect($log->refresh()->reviewed_by)->toBe($admin->id)
        ->and($log->reviewed_at)->not->toBeNull();
});
