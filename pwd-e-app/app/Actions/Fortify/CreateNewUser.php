<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\CandidateProfile;
use App\Models\EmployerBranch;
use App\Models\EmployerProfile;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function create(array $input): User
    {
        $role = $input['role'] ?? null;

        $rules = [
            'role' => ['required', 'string', 'in:candidate,employer'],
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ];

        if ($role === 'candidate') {
            $rules['first_name'] = ['required', 'string', 'max:100'];
            $rules['last_name'] = ['required', 'string', 'max:100'];
            $rules['middle_name'] = ['nullable', 'string', 'max:100'];
            $rules['phone_country_code'] = ['nullable', 'string', 'max:10'];
            $rules['phone'] = ['nullable', 'string', 'min:7', 'max:30'];
            $rules['disability_types'] = ['required_without:disability_type', 'array', 'min:1'];
            $rules['disability_types.*'] = ['string', 'max:100'];
            $rules['disability_type'] = ['required_without:disability_types', 'string', 'max:255'];
            $rules['pwd_document_types'] = ['required_with:_credential_multiselect', 'nullable', 'array', 'min:1'];
            $rules['pwd_document_types.*'] = ['string', 'in:pwd_id,medical_certificate'];
            $rules['pwd_document_type'] = ['nullable', 'string', 'in:pwd_id,medical_certificate,both'];
            $rules['pwd_id_number'] = ['required', 'string', 'max:50'];
            $rules['medical_certificate_number'] = ['nullable', 'string', 'max:50'];
            $rules['pwd_id_file'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
            $rules['medical_certificate_file'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
            $rules['consent'] = ['accepted'];
            $rules['date_of_birth'] = ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()];
        } elseif ($role === 'employer') {
            $rules['company_name'] = ['required', 'string', 'max:255'];
            $rules['company_type'] = ['nullable', 'string', 'max:100'];
            $rules['company_type_other'] = ['required_if:company_type,Other', 'nullable', 'string', 'max:100'];
            $rules['industry'] = ['nullable', 'string', 'max:100'];
            $rules['industry_other'] = ['required_if:industry,Other', 'nullable', 'string', 'max:100'];
            $rules['first_name'] = ['nullable', 'string', 'max:100'];
            $rules['middle_name'] = ['nullable', 'string', 'max:100'];
            $rules['last_name'] = ['nullable', 'string', 'max:100'];
            $rules['phone_country_code'] = ['nullable', 'string', 'max:10'];
            $rules['phone'] = ['nullable', 'string', 'min:7', 'max:30'];
            $rules['is_branch_office'] = ['nullable', 'boolean'];
            $rules['branch_name'] = ['required_if:is_branch_office,1', 'nullable', 'string', 'max:150'];
            $rules['street_address'] = ['nullable', 'string', 'max:255'];
            $rules['country'] = ['nullable', 'string', 'max:100'];
            $rules['province'] = ['nullable', 'string', 'max:120'];
            $rules['city'] = ['nullable', 'string', 'max:120'];
            $rules['barangay'] = ['nullable', 'string', 'max:120'];
            $rules['zip_code'] = ['nullable', 'string', 'max:20'];
            $rules['headquarters_name'] = ['required_if:is_branch_office,1', 'nullable', 'string', 'max:180'];
            $rules['hq_street_address'] = ['nullable', 'string', 'max:255'];
            $rules['hq_country'] = ['required_if:is_branch_office,1', 'nullable', 'string', 'max:100'];
            $rules['hq_province'] = ['nullable', 'string', 'max:120'];
            $rules['hq_city'] = ['required_if:is_branch_office,1', 'nullable', 'string', 'max:120'];
            $rules['hq_barangay'] = ['nullable', 'string', 'max:120'];
            $rules['hq_zip_code'] = ['nullable', 'string', 'max:20'];
            $rules['business_permit_number'] = ['nullable', 'string', 'max:100'];
            $rules['business_permit_file'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
        }

        Validator::make($input, $rules)->validate();

        $request = request();

        return DB::transaction(function () use ($input, $role, $request) {
            $isCandidate = $role === 'candidate';
            $pwdDocType = 'pwd_id';
            if ($isCandidate) {
                $selectedTypes = ! empty($input['pwd_document_types']) && is_array($input['pwd_document_types'])
                    ? array_values(array_unique($input['pwd_document_types']))
                    : [];
                if (! empty($selectedTypes)) {
                    $hasPwd = in_array('pwd_id', $selectedTypes, true);
                    $hasMed = in_array('medical_certificate', $selectedTypes, true);
                    $pwdDocType = ($hasPwd && $hasMed) ? 'both' : ($hasMed ? 'medical_certificate' : 'pwd_id');
                } elseif (! empty($input['pwd_document_type'])) {
                    $pwdDocType = $input['pwd_document_type'];
                }
            }

            $pwdIdUpload = $request->file('pwd_id_file')
                ?? (($input['pwd_id_file'] ?? null) instanceof UploadedFile ? $input['pwd_id_file'] : null);
            $medCertUpload = $request->file('medical_certificate_file')
                ?? (($input['medical_certificate_file'] ?? null) instanceof UploadedFile ? $input['medical_certificate_file'] : null);
            $permitUpload = $request->file('business_permit_file')
                ?? (($input['business_permit_file'] ?? null) instanceof UploadedFile ? $input['business_permit_file'] : null);

            $pwdIdPath = null;
            $medCertPath = null;
            if ($isCandidate) {
                if ($pwdDocType === 'medical_certificate') {
                    $medCertPath = ($medCertUpload ?? $pwdIdUpload)?->store('documents/medical_certificates', 'private');
                } elseif ($pwdDocType === 'both') {
                    $pwdIdPath = $pwdIdUpload?->store('documents/pwd_ids', 'private');
                    $medCertPath = $medCertUpload?->store('documents/medical_certificates', 'private');
                } else {
                    $pwdIdPath = $pwdIdUpload?->store('documents/pwd_ids', 'private');
                }
            }
            $permitPath = $permitUpload?->store('documents/permits', 'private');

            $firstName = ! empty($input['first_name'])
                ? $input['first_name']
                : ($role === 'employer' ? $input['company_name'] : '');
            $lastName = ! empty($input['last_name'])
                ? $input['last_name']
                : ($role === 'employer' ? 'Representative' : '');

            $fullName = trim(implode(' ', array_filter([
                $firstName,
                $input['middle_name'] ?? '',
                $lastName,
            ])));

            $medCertNumber = $isCandidate
                ? ($input['medical_certificate_number'] ?? ($pwdDocType === 'medical_certificate' ? ($input['pwd_id_number'] ?? null) : null))
                : null;

            $phone = $this->normalizePhone(
                $input['phone'] ?? null,
                array_key_exists('phone_country_code', $input) ? ($input['phone_country_code'] ?? '+63') : null
            );

            $user = User::create([
                'name' => $fullName,
                'first_name' => $firstName,
                'middle_name' => $input['middle_name'] ?? null,
                'last_name' => $lastName,
                'email' => $input['email'],
                'phone' => $phone,
                'password' => $input['password'],
                'role' => $role,
                'status' => 'pending',
                'verified_at' => null,
                'pwd_id_number' => $isCandidate ? ($input['pwd_id_number'] ?? null) : null,
                'pwd_id_path' => $pwdIdPath,
                'medical_certificate_number' => $medCertNumber,
                'medical_certificate_path' => $medCertPath,
                'pwd_document_type' => $pwdDocType,
            ]);

            $user->assignRole($role);

            if ($isCandidate) {
                $disabilityTypes = ! empty($input['disability_types']) && is_array($input['disability_types'])
                    ? array_values(array_unique(array_filter(array_map('trim', $input['disability_types']))))
                    : array_values(array_filter(array_map('trim', explode(',', (string) ($input['disability_type'] ?? '')))));

                CandidateProfile::create([
                    'user_id' => $user->id,
                    'disability_type' => implode(', ', $disabilityTypes),
                    'disability_types' => $disabilityTypes,
                    'phone' => $phone,
                    'date_of_birth' => $input['date_of_birth'] ?? null,
                ]);
                VerificationRequest::create([
                    'user_id' => $user->id,
                    'type' => $pwdDocType,
                    'id_number' => $input['pwd_id_number'] ?? null,
                    'document_path' => $pwdDocType === 'medical_certificate' ? $medCertPath : $pwdIdPath,
                    'secondary_document_path' => $pwdDocType === 'both' ? $medCertPath : null,
                    'status' => 'pending',
                ]);
            } else {
                $isBranchOffice = filter_var($input['is_branch_office'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $branchName = $isBranchOffice && ! empty($input['branch_name'])
                    ? trim((string) $input['branch_name'])
                    : null;
                $hqName = $isBranchOffice && ! empty($input['headquarters_name'])
                    ? trim((string) $input['headquarters_name'])
                    : null;

                $street = ! empty($input['street_address']) ? trim((string) $input['street_address']) : null;
                $country = ! empty($input['country']) ? trim((string) $input['country']) : 'Philippines';
                $province = ! empty($input['province']) ? trim((string) $input['province']) : null;
                $city = ! empty($input['city']) ? trim((string) $input['city']) : null;
                $barangay = ! empty($input['barangay']) ? trim((string) $input['barangay']) : null;
                $zipCode = ! empty($input['zip_code']) ? trim((string) $input['zip_code']) : null;

                $hqStreet = $isBranchOffice
                    ? (! empty($input['hq_street_address']) ? trim((string) $input['hq_street_address']) : null)
                    : $street;
                $hqCountry = $isBranchOffice
                    ? (! empty($input['hq_country']) ? trim((string) $input['hq_country']) : 'Philippines')
                    : $country;
                $hqProvince = $isBranchOffice
                    ? (! empty($input['hq_province']) ? trim((string) $input['hq_province']) : null)
                    : $province;
                $hqCity = $isBranchOffice
                    ? (! empty($input['hq_city']) ? trim((string) $input['hq_city']) : null)
                    : $city;
                $hqBarangay = $isBranchOffice
                    ? (! empty($input['hq_barangay']) ? trim((string) $input['hq_barangay']) : null)
                    : $barangay;
                $hqZipCode = $isBranchOffice
                    ? (! empty($input['hq_zip_code']) ? trim((string) $input['hq_zip_code']) : null)
                    : $zipCode;

                $branchLocationSummary = trim(implode(', ', array_filter([$barangay, $city, $province, ($city || $province) ? $country : null])));
                $hqLocationSummary = trim(implode(', ', array_filter([$hqBarangay, $hqCity, $hqProvince, ($hqCity || $hqProvince) ? $hqCountry : null])));
                $formattedLocation = $isBranchOffice
                    ? trim(implode(' · ', array_filter([
                        $branchName ? "{$branchName} ({$city})" : $branchLocationSummary,
                        $hqCity ? "HQ: {$hqCity}, {$hqCountry}" : null,
                    ])))
                    : $branchLocationSummary;

                $resolvedCompanyType = (($input['company_type'] ?? null) === 'Other')
                    ? (! empty($input['company_type_other']) ? trim((string) $input['company_type_other']) : 'Other')
                    : (! empty($input['company_type']) ? trim((string) $input['company_type']) : null);

                $resolvedIndustry = (($input['industry'] ?? null) === 'Other')
                    ? (! empty($input['industry_other']) ? trim((string) $input['industry_other']) : 'Other')
                    : (! empty($input['industry']) ? trim((string) $input['industry']) : null);

                $employerProfile = EmployerProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $input['company_name'],
                    'company_type' => $resolvedCompanyType,
                    'is_branch_office' => $isBranchOffice,
                    'branch_name' => $branchName,
                    'headquarters_name' => $hqName,
                    'industry' => $resolvedIndustry,
                    'contact_phone' => $phone,
                    'location' => $formattedLocation !== '' ? $formattedLocation : ($hqLocationSummary !== '' ? $hqLocationSummary : null),
                    'street_address' => $hqStreet,
                    'country' => $hqCountry,
                    'province' => $hqProvince,
                    'city' => $hqCity,
                    'barangay' => $hqBarangay,
                    'zip_code' => $hqZipCode,
                    'business_permit_number' => $input['business_permit_number'] ?? null,
                    'business_permit_path' => $permitPath,
                ]);

                // Employers enter the same review pipeline as candidates: registration creates
                // a pending business-permit request and the account stays locked until an
                // administrator completes the credential checklist.
                VerificationRequest::create([
                    'user_id' => $user->id,
                    'type' => 'business_permit',
                    'id_number' => $input['business_permit_number'] ?? null,
                    'document_path' => $permitPath,
                    'status' => 'pending',
                ]);

                if ($isBranchOffice) {
                    if ($hqCity || $hqProvince || $hqStreet) {
                        EmployerBranch::create([
                            'employer_profile_id' => $employerProfile->id,
                            'name' => $hqName ?: 'Main Headquarters',
                            'street_address' => $hqStreet,
                            'country' => $hqCountry,
                            'province' => $hqProvince,
                            'city' => $hqCity,
                            'barangay' => $hqBarangay,
                            'zip_code' => $hqZipCode,
                            'contact_phone' => null,
                            'is_headquarters' => true,
                        ]);
                    }

                    if ($city || $province || $street || $branchName) {
                        EmployerBranch::create([
                            'employer_profile_id' => $employerProfile->id,
                            'name' => $branchName ?: 'Regional Branch Office',
                            'street_address' => $street,
                            'country' => $country,
                            'province' => $province,
                            'city' => $city,
                            'barangay' => $barangay,
                            'zip_code' => $zipCode,
                            'contact_phone' => $phone,
                            'is_headquarters' => false,
                        ]);
                    }
                } elseif ($city || $province || $street) {
                    EmployerBranch::create([
                        'employer_profile_id' => $employerProfile->id,
                        'name' => 'Main Headquarters',
                        'street_address' => $street,
                        'country' => $country,
                        'province' => $province,
                        'city' => $city,
                        'barangay' => $barangay,
                        'zip_code' => $zipCode,
                        'contact_phone' => $phone,
                        'is_headquarters' => true,
                    ]);
                }
            }

            return $user;
        });
    }

    private function normalizePhone(mixed $rawPhone, ?string $countryCode): ?string
    {
        $raw = trim((string) ($rawPhone ?? ''));
        if ($raw === '') {
            return null;
        }

        if ($countryCode === null) {
            return $raw;
        }

        if (str_starts_with($raw, '+')) {
            return '+'.preg_replace('/\D+/', '', $raw);
        }

        $prefix = '+'.preg_replace('/\D+/', '', $countryCode);
        if ($prefix === '+') {
            $prefix = '+63';
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') {
            return $raw;
        }

        if ($prefix === '+63') {
            if (str_starts_with($digits, '63') && strlen($digits) >= 12) {
                return '+'.$digits;
            }
            $digits = ltrim($digits, '0');
        }

        return $prefix.$digits;
    }
}
