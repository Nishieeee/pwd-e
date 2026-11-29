<?php

use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('profile page is displayed with role layout for admin', function () {
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'verified_at' => now()]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get('/settings/profile')
        ->assertOk()
        ->assertSee('Admin portal')
        ->assertSee('Platform Administrator');
});

test('all settings subpages render inside role-specific portal layout with accessibility bar', function () {
    foreach (['employer', 'candidate'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    $employer = User::factory()->create(['role' => 'employer', 'status' => 'active', 'verified_at' => now()]);
    $employer->assignRole('employer');

    foreach (['/settings/profile', '/settings/linked-accounts', '/settings/security', '/settings/appearance'] as $uri) {
        $this->actingAs($employer)
            ->get($uri)
            ->assertOk()
            ->assertSee('Employer portal')
            ->assertSee('Account Settings')
            ->assertSee('Dyslexia-friendly font');
    }

    $candidate = User::factory()->create(['role' => 'candidate', 'status' => 'active', 'verified_at' => now()]);
    $candidate->assignRole('candidate');

    $this->actingAs($candidate)
        ->get('/settings/linked-accounts')
        ->assertOk()
        ->assertSee('Candidate portal')
        ->assertSee('Account Settings')
        ->assertSee('Dyslexia-friendly font');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
