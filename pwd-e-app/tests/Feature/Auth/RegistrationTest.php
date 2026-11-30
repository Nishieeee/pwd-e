<?php

use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
    foreach (['candidate', 'employer', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('id="candidate_terms"', false)
        ->assertSee('id="candidate_consent"', false)
        ->assertSee('id="employer_terms"', false)
        ->assertSee('id="disability-multiselect-trigger"', false)
        ->assertSee('aria-multiselectable="true"', false)
        ->assertSee('name="pwd_document_types[]"', false)
        ->assertDontSee('type="radio" name="pwd_document_type"', false)
        ->assertDontSee('Both PWD ID &amp; Med Cert', false)
        ->assertSee('name="pwd_id_file"', false)
        ->assertSee('name="medical_certificate_file"', false)
        ->assertDontSee("this.closest('form').submit()", false);
});

test('candidate turning 18 today can register by multi-selecting both pwd id and medical certificate checkboxes', function () {
    Storage::fake('private');

    $pwdFile = UploadedFile::fake()->create('pwd_id.pdf', 300, 'application/pdf');
    $medFile = UploadedFile::fake()->create('med_cert.pdf', 400, 'application/pdf');

    $response = $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'Elena',
        'last_name' => 'Reyes',
        'email' => 'elena.both@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => now()->subYears(18)->toDateString(),
        'disability_type' => 'Hearing',
        'pwd_document_types' => ['pwd_id', 'medical_certificate'],
        'pwd_id_number' => 'PWD-NCR-2026-555',
        'medical_certificate_number' => 'MED-PRC-2026-777',
        'pwd_id_file' => $pwdFile,
        'medical_certificate_file' => $medFile,
        'consent' => '1',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'elena.both@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->pwd_document_type)->toBe('both')
        ->and($user->pwd_id_number)->toBe('PWD-NCR-2026-555')
        ->and($user->medical_certificate_number)->toBe('MED-PRC-2026-777')
        ->and($user->pwd_id_path)->not->toBeNull()
        ->and($user->medical_certificate_path)->not->toBeNull();

    Storage::disk('private')->assertExists($user->pwd_id_path);
    Storage::disk('private')->assertExists($user->medical_certificate_path);

    $vr = VerificationRequest::where('user_id', $user->id)->first();
    expect($vr)->not->toBeNull()
        ->and($vr->type)->toBe('both')
        ->and($vr->document_path)->toBe($user->pwd_id_path)
        ->and($vr->secondary_document_path)->toBe($user->medical_certificate_path);
});

test('candidate multi-select credential checkboxes resolve single selection and require at least one choice', function () {
    $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'Noel',
        'last_name' => 'Cruz',
        'email' => 'noel.none@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => now()->subYears(24)->toDateString(),
        'disability_types' => ['Visual'],
        '_credential_multiselect' => '1',
        'pwd_id_number' => 'MED-999',
        'consent' => '1',
        'terms' => '1',
    ])->assertSessionHasErrors(['pwd_document_types']);

    $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'Noel',
        'last_name' => 'Cruz',
        'email' => 'noel.med@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => now()->subYears(24)->toDateString(),
        'disability_types' => ['Visual'],
        '_credential_multiselect' => '1',
        'pwd_document_types' => ['medical_certificate'],
        'pwd_id_number' => 'MED-2026-444',
        'consent' => '1',
        'terms' => '1',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'noel.med@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->pwd_document_type)->toBe('medical_certificate')
        ->and($user->medical_certificate_number)->toBe('MED-2026-444');
});

test('candidate can register with pwd id and creates profile', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'candidate@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'date_of_birth' => now()->subYears(20)->toDateString(),
        'disability_type' => 'Visual',
        'pwd_id_number' => 'PWD-12345',
        'consent' => '1',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors();

    $user = User::where('email', 'candidate@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('candidate');
    expect($user->first_name)->toBe('John');
    expect($user->last_name)->toBe('Doe');
    expect($user->status)->toBe('pending');
    expect($user->verified_at)->toBeNull();
    expect(CandidateProfile::where('user_id', $user->id)->exists())->toBeTrue();
    expect(VerificationRequest::where('user_id', $user->id)->where('type', 'pwd_id')->exists())->toBeTrue();
});

test('employer can register with permit and creates profile', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'employer',
        'first_name' => 'Acme',
        'last_name' => 'Corp',
        'email' => 'employer@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'company_name' => 'Acme Inc',
        'business_permit_number' => 'BP-999',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors();

    $user = User::where('email', 'employer@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('employer');
    expect($user->first_name)->toBe('Acme');
    expect($user->last_name)->toBe('Corp');
    expect($user->status)->toBe('pending');
    expect($user->verified_at)->toBeNull();
    expect(EmployerProfile::where('user_id', $user->id)->exists())->toBeTrue();
    expect(VerificationRequest::where('user_id', $user->id)
        ->where('type', 'business_permit')
        ->where('status', 'pending')
        ->exists())->toBeTrue();
});

test('employer can register with company payload without representative name', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'employer',
        'company_name' => 'Stark Industries PH',
        'email' => 'hr@starkph.example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'business_permit_number' => 'BP-STARK-2026',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors();

    $user = User::where('email', 'hr@starkph.example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('employer');
    expect($user->first_name)->toBe('Stark Industries PH');
    expect($user->last_name)->toBe('Representative');
    expect($user->status)->toBe('pending');
    expect($user->verified_at)->toBeNull();
    expect(EmployerProfile::where('user_id', $user->id)->exists())->toBeTrue();
});

test('employer can register with only company name and email without permit', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'employer',
        'company_name' => 'Zero Permit Inc',
        'email' => 'nopermit@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ]);

    $response->assertSessionHasNoErrors();

    $user = User::where('email', 'nopermit@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('employer');
    expect($user->status)->toBe('pending');
    expect($user->verified_at)->toBeNull();
    expect(EmployerProfile::where('user_id', $user->id)->exists())->toBeTrue();
    expect(VerificationRequest::where('user_id', $user->id)
        ->where('type', 'business_permit')
        ->exists())->toBeTrue();
});

test('employer registration stores the submitted permit and attaches it to the review request', function () {
    Storage::fake('private');

    $permit = UploadedFile::fake()->create('permit.pdf', 300, 'application/pdf');

    $this->post(route('register.store'), [
        'role' => 'employer',
        'company_name' => 'Harbor Light Trading',
        'email' => 'harbor.light@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'business_permit_number' => 'BP-2026-004512',
        'business_permit_file' => $permit,
        'terms' => '1',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'harbor.light@example.com')->firstOrFail();
    $profile = $user->employerProfile;
    $vr = VerificationRequest::where('user_id', $user->id)->firstOrFail();

    expect($profile->business_permit_number)->toBe('BP-2026-004512')
        ->and($profile->business_permit_path)->not->toBeNull()
        ->and($vr->type)->toBe('business_permit')
        ->and($vr->id_number)->toBe('BP-2026-004512')
        ->and($vr->document_path)->toBe($profile->business_permit_path);

    Storage::disk('private')->assertExists($vr->document_path);
});

test('newly registered employer is pending review and redirected to verification notice', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'employer',
        'company_name' => 'Instant Access Corp',
        'email' => 'instant@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'business_permit_number' => 'BP-INSTANT-1',
        'terms' => '1',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('newly registered candidate is redirected to verification pending', function () {
    $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'email' => 'maria@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'date_of_birth' => now()->subYears(22)->toDateString(),
        'disability_type' => 'Visual',
        'pwd_id_number' => 'PWD-MARIA-1',
        'consent' => '1',
        'terms' => '1',
    ])->assertRedirect(route('verification.notice'));

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('registration fails without required role fields', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'candidate',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'x@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['date_of_birth', 'disability_type', 'pwd_id_number', 'consent', 'terms']);
});
