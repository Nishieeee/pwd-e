<?php

use App\Livewire\Admin\AuditLog;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['candidate', 'employer', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

test('admin can filter audit log by role, category, subject, event, and keyword', function () {
    $admin = User::factory()->verified()->create(['role' => 'admin', 'name' => 'Admin One']);
    $admin->assignRole('admin');

    $candidate = User::factory()->verified()->create(['role' => 'candidate', 'name' => 'Candidate One']);
    $candidate->assignRole('candidate');

    $report = UserReport::create([
        'reporter_id' => $candidate->id,
        'reported_user_id' => $admin->id,
        'reason' => 'other',
        'details' => 'Sample report details for audit test.',
        'status' => 'pending',
    ]);

    activity('moderation')
        ->causedBy($admin)
        ->performedOn($report)
        ->event('report_resolved')
        ->log('Admin resolved report #'.$report->id);

    activity('workforce')
        ->causedBy($candidate)
        ->event('dispute_filed')
        ->log('Candidate filed workforce dispute');

    $this->actingAs($admin);

    Livewire::test(AuditLog::class)
        ->assertSee('Admin resolved report #'.$report->id)
        ->assertSee('Candidate filed workforce dispute')
        ->set('roleFilter', 'admin')
        ->assertSee('Admin resolved report #'.$report->id)
        ->assertDontSee('Candidate filed workforce dispute')
        ->set('roleFilter', '')
        ->set('categoryFilter', 'workforce')
        ->assertSee('Candidate filed workforce dispute')
        ->assertDontSee('Admin resolved report #'.$report->id)
        ->set('categoryFilter', '')
        ->set('subjectFilter', UserReport::class)
        ->assertSee('Admin resolved report #'.$report->id)
        ->assertDontSee('Candidate filed workforce dispute')
        ->set('subjectFilter', '')
        ->set('eventFilter', 'dispute_filed')
        ->assertSee('Candidate filed workforce dispute')
        ->assertDontSee('Admin resolved report #'.$report->id)
        ->call('resetFilters')
        ->assertSet('roleFilter', '')
        ->assertSet('categoryFilter', '')
        ->assertSet('subjectFilter', '')
        ->assertSet('eventFilter', '')
        ->assertSee('Admin resolved report #'.$report->id)
        ->assertSee('Candidate filed workforce dispute');
});
