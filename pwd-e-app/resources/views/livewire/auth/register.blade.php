<x-layouts::auth.full :title="__('Register')">
    @php
        $psgcProvinces = collect();
        $psgcCities = collect();
        $psgcCityMeta = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('location_cities')) {
            $psgcCities = \App\Models\LocationCity::orderBy('name')->get(['name', 'province_name', 'zip_code']);
            $psgcProvinces = $psgcCities->pluck('province_name')->filter()->unique()->sort()->values();
            foreach ($psgcCities as $cItem) {
                $psgcCityMeta[strtolower($cItem->name)] = [
                    'province' => $cItem->province_name ?? '',
                    'zip' => $cItem->zip_code ?? '',
                ];
            }
        }
        $oldDisabilities = old('disability_types', old('disability_type') ? [old('disability_type')] : []);
        $oldDocTypes = old('pwd_document_types');
        if (! is_array($oldDocTypes)) {
            $legacyDocType = old('pwd_document_type', 'pwd_id');
            $oldDocTypes = $legacyDocType === 'both'
                ? ['pwd_id', 'medical_certificate']
                : ($legacyDocType === 'medical_certificate' ? ['medical_certificate'] : ['pwd_id']);
        }
        $phoneCountryCodes = [
            '+63' => 'PH +63',
            '+1' => 'US/CA +1',
            '+65' => 'SG +65',
            '+61' => 'AU +61',
            '+44' => 'UK +44',
            '+81' => 'JP +81',
            '+82' => 'KR +82',
            '+852' => 'HK +852',
            '+971' => 'AE +971',
        ];
        $selectedPhoneCode = old('phone_country_code', '+63');
        $oldLocalPhone = old('phone', '');
        if ($oldLocalPhone !== '' && str_starts_with($oldLocalPhone, $selectedPhoneCode)) {
            $oldLocalPhone = ltrim(substr($oldLocalPhone, strlen($selectedPhoneCode)));
        }
    @endphp
    <header class="bg-primary-dark">
        <div class="mx-auto flex h-16 max-w-[1200px] items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-white font-heading font-bold text-lg focus:outline-none focus:ring-0">
                <img src="{{ asset('assets/Logo.png') }}" alt="PWD-E" class="h-14 w-14 shrink-0 object-contain">
                <span>PWD-E</span>
            </a>
            <nav class="hidden items-center gap-6 text-sm font-medium text-white md:flex">
                <a href="{{ route('home') }}" class="hover:underline focus:outline-none focus:ring-0">Home</a>
                <a href="{{ route('jobs') }}" class="hover:underline focus:outline-none focus:ring-0">Jobs</a>
                <a href="{{ route('employers') }}" class="hover:underline focus:outline-none focus:ring-0">Employers</a>
                <a href="{{ route('about') }}" class="hover:underline focus:outline-none focus:ring-0">About</a>
            </nav>
            <div class="flex items-center gap-2">
                @unless(request()->routeIs('login'))
                    <a href="{{ route('login') }}" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-primary-dark focus:outline-none focus:ring-0">Sign In</a>
                @endunless
                @unless(request()->routeIs('register'))
                    <a href="{{ route('register') }}" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-primary-dark focus:outline-none focus:ring-0">Register</a>
                @endunless
            </div>
        </div>
    </header>

    <x-accessibility-panel />

    <main class="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
        <a href="{{ route('home') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> Back to Home
        </a>

        <div class="flex flex-col-reverse items-stretch overflow-hidden rounded-2xl bg-white shadow-[0_8px_24px_rgba(26,40,64,0.06)] md:grid md:grid-cols-2"
             x-data="{
                 role: '{{ old('role', 'candidate') }}',
                 step: {{ old('role', 'candidate') === 'employer' ? ($errors->hasAny(['company_name', 'company_type', 'company_type_other', 'industry', 'industry_other', 'first_name', 'middle_name', 'last_name', 'email', 'phone', 'password']) ? 0 : ($errors->hasAny(['is_branch_office', 'branch_name', 'street_address', 'country', 'province', 'city', 'barangay', 'zip_code', 'headquarters_name', 'hq_street_address', 'hq_country', 'hq_province', 'hq_city', 'hq_barangay', 'hq_zip_code']) ? 1 : ($errors->hasAny(['business_permit_number', 'business_permit_file', 'terms']) ? 2 : 0))) : ($errors->hasAny(['first_name', 'middle_name', 'last_name', 'email', 'phone', 'password']) ? 0 : ($errors->hasAny(['date_of_birth']) ? 1 : ($errors->hasAny(['disability_type', 'disability_types', 'pwd_document_types', 'pwd_document_type', 'pwd_id_number', 'medical_certificate_number', 'pwd_id_file', 'medical_certificate_file', 'consent', 'terms']) ? 2 : 0))) }},
                 candidateSteps: 3,
                 employerSteps: 3,
                 selectedCredentials: @js(array_values((array) $oldDocTypes)),
                 resolvedDocType() {
                     const hasPwd = Array.isArray(this.selectedCredentials) && this.selectedCredentials.includes('pwd_id');
                     const hasMed = Array.isArray(this.selectedCredentials) && this.selectedCredentials.includes('medical_certificate');
                     if (hasPwd && hasMed) return 'both';
                     if (hasMed) return 'medical_certificate';
                     if (hasPwd) return 'pwd_id';
                     return '';
                 },
                 employerCompanyType: '{{ old('company_type', '') }}',
                 employerIndustry: '{{ old('industry', '') }}',
                 employerIsBranch: {{ old('is_branch_office') ? 'true' : 'false' }},
                 selectedDisabilities: @js(array_values((array) $oldDisabilities)),
                 disabilityDropdownOpen: false,
                 cityMeta: @js($psgcCityMeta),
                 showCandidatePassword: false,
                 showEmployerPassword: false,
                 canContinue: false,
                 totalSteps() { return this.role === 'candidate' ? this.candidateSteps : this.employerSteps; },
                 val(id) { const el = document.getElementById(id); return el ? (el.value || '').trim() : ''; },
                 checked(id) { const el = document.getElementById(id); return !!(el && !el.matches(':disabled') && el.checked); },
                 hasCheckedDisability() {
                     return Array.isArray(this.selectedDisabilities) && this.selectedDisabilities.length > 0;
                 },
                 removeDisability(item) {
                     this.selectedDisabilities = this.selectedDisabilities.filter((d) => d !== item);
                     this.$nextTick(() => this.updateState());
                 },
                 syncEmployerCity() {
                     const cVal = this.val('employer_city').toLowerCase();
                     if (cVal && this.cityMeta[cVal]) {
                         const provEl = document.getElementById('employer_province');
                         const zipEl = document.getElementById('employer_zip_code');
                         if (provEl && this.cityMeta[cVal].province && !provEl.value) {
                             provEl.value = this.cityMeta[cVal].province;
                         }
                         if (zipEl && this.cityMeta[cVal].zip) {
                             zipEl.value = this.cityMeta[cVal].zip;
                         }
                     }
                     this.updateState();
                 },
                 syncEmployerHqCity() {
                     const cVal = this.val('employer_hq_city').toLowerCase();
                     const ctry = this.val('employer_hq_country').toLowerCase();
                     if (cVal && (ctry === '' || ctry === 'philippines') && this.cityMeta[cVal]) {
                         const provEl = document.getElementById('employer_hq_province');
                         const zipEl = document.getElementById('employer_hq_zip_code');
                         if (provEl && this.cityMeta[cVal].province && !provEl.value) {
                             provEl.value = this.cityMeta[cVal].province;
                         }
                         if (zipEl && this.cityMeta[cVal].zip) {
                             zipEl.value = this.cityMeta[cVal].zip;
                         }
                     }
                     this.updateState();
                 },
                 isAdultDob(dobVal) {
                     if (!dobVal) return false;
                     const parts = dobVal.split('-').map(Number);
                     if (parts.length !== 3 || parts.some(isNaN)) return false;
                     const now = new Date();
                     let age = now.getFullYear() - parts[0];
                     const m = (now.getMonth() + 1) - parts[1];
                     if (m < 0 || (m === 0 && now.getDate() < parts[2])) age--;
                     return age >= 18;
                 },
                 stepValid() {
                     if (this.role === 'candidate') {
                         if (this.step === 0) {
                             const p = this.val('candidate_password');
                             const pc = this.val('candidate_password_confirmation');
                             return this.val('candidate_first_name') !== '' &&
                                    this.val('candidate_last_name') !== '' &&
                                    this.val('candidate_email') !== '' &&
                                    this.val('candidate_phone').replace(/\D/g, '').length >= 7 &&
                                    p.length >= 8 && p === pc;
                         }
                         if (this.step === 1) {
                             return this.isAdultDob(this.val('date_of_birth'));
                         }
                         if (this.step === 2) {
                             return this.hasCheckedDisability() &&
                                    this.resolvedDocType() !== '' &&
                                    this.val('pwd_id_number') !== '' &&
                                    this.checked('candidate_consent') &&
                                    this.checked('candidate_terms');
                         }
                     } else {
                         if (this.step === 0) {
                             const p = this.val('employer_password');
                             const pc = this.val('employer_password_confirmation');
                             const ctOk = this.employerCompanyType !== '' && (this.employerCompanyType !== 'Other' || this.val('employer_company_type_other') !== '');
                             const indOk = this.employerIndustry !== 'Other' || this.val('employer_industry_other') !== '';
                             return this.val('employer_company_name') !== '' &&
                                    ctOk &&
                                    indOk &&
                                    this.val('employer_email') !== '' &&
                                    this.val('employer_phone').replace(/\D/g, '').length >= 7 &&
                                    p.length >= 8 && p === pc;
                         }
                         if (this.step === 1) {
                             const branchOk = !this.employerIsBranch || (
                                 this.val('employer_branch_name') !== '' &&
                                 this.val('employer_hq_name') !== '' &&
                                 this.val('employer_hq_country') !== '' &&
                                 this.val('employer_hq_city') !== ''
                             );
                             return this.val('employer_province') !== '' &&
                                    this.val('employer_city') !== '' &&
                                    branchOk;
                         }
                         if (this.step === 2) {
                             return this.checked('employer_terms');
                         }
                     }
                     return true;
                 },
                 updateState() { this.canContinue = this.stepValid(); },
                 next() {
                     if (!this.stepValid()) return;
                     if (this.step < this.totalSteps() - 1) this.step++;
                     this.$nextTick(() => this.updateState());
                 },
                 prev() { if (this.step > 0) this.step--; this.$nextTick(() => this.updateState()); },
             }"
             x-init="$nextTick(() => updateState())"
             @input="updateState()"
             @change="updateState()">
            <section class="flex h-full flex-col justify-between bg-gradient-to-b from-primary-tint to-[#D6E7F3] px-5 py-6 md:px-9 md:py-7">
                <div class="sticky top-0 flex h-full flex-col justify-between gap-4">
                    {{-- Candidate (PWD) Mode Left Panel --}}
                    <div x-show="role === 'candidate'" class="flex flex-1 flex-col justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-border bg-white px-3 py-1.5 text-xs font-semibold text-primary-dark">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="4" r="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0l-3 6m3-6l3 6M9 9h6"/></svg>
                                <span>Accessibility-first employment</span>
                            </span>

                            <h1 class="mt-2.5 font-heading text-2xl font-extrabold leading-tight text-primary-dark md:text-[32px] lg:text-[34px]">
                                Your next chapter starts with inclusion.
                            </h1>
                            <p class="mt-1.5 max-w-[46ch] text-sm leading-relaxed text-body-muted">
                                Join PWD-E and connect with accessible, inclusive workplaces across the Philippines.
                            </p>
                        </div>

                        <div class="my-3 flex justify-center">
                            <img src="{{ asset('assets/inclusive collaboration.png') }}"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/Inclusive workplace collaboration.png') }}';"
                                 alt=""
                                 aria-hidden="true"
                                 loading="eager"
                                 decoding="async"
                                 width="420"
                                 height="210"
                                 class="mx-auto w-full max-w-sm md:max-w-md h-auto object-contain">
                        </div>

                        <div class="space-y-2.5">
                            {{-- Step 1: Icon User/Account --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Create Your Account</p>
                                    <p class="text-xs leading-snug text-body-muted">Unlock access to hundreds of inclusive job opportunities tailored to you.</p>
                                </div>
                            </div>

                            {{-- Step 2: Icon ID/Verification --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Verify Your PWD Profile</p>
                                    <p class="text-xs leading-snug text-body-muted">Complete your profile with accommodations and skills to match with the right employers.</p>
                                </div>
                            </div>

                            {{-- Step 3: Icon Chat/Message --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Connect Directly</p>
                                    <p class="text-xs leading-snug text-body-muted">Message instantly with RA 10524-accredited employers who value your talent.</p>
                                </div>
                            </div>

                            {{-- Step 4: Icon Briefcase/Check --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Start Working!</p>
                                    <p class="text-xs leading-snug text-body-muted">Find a fulfilling career where you can thrive and be your authentic self.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Employer Mode Left Panel --}}
                    <div x-show="role === 'employer'" x-cloak class="flex flex-1 flex-col justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-border bg-white px-3 py-1.5 text-xs font-semibold text-primary-dark">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span>For Employers</span>
                            </span>

                            <h1 class="mt-2.5 font-heading text-2xl font-extrabold leading-tight text-primary-dark md:text-[32px] lg:text-[34px]">
                                Build a stronger, inclusive workforce.
                            </h1>
                            <p class="mt-1.5 max-w-[46ch] text-sm leading-relaxed text-body-muted">
                                Connect with a dedicated pool of skilled professionals with disabilities and make inclusive hiring seamless.
                            </p>
                        </div>

                        <div class="my-3 flex justify-center">
                            <img src="{{ asset('assets/inclusive collaboration.png') }}"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/Inclusive workplace collaboration.png') }}';"
                                 alt=""
                                 aria-hidden="true"
                                 loading="eager"
                                 decoding="async"
                                 width="420"
                                 height="210"
                                 class="mx-auto w-full max-w-sm md:max-w-md h-auto object-contain">
                        </div>

                        <div class="space-y-2.5">
                            {{-- Step 1: Icon Building/Setup --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Company Account Setup</p>
                                    <p class="text-xs leading-snug text-body-muted">Unlock immediate access to a specialized talent pool of verified professionals with disabilities.</p>
                                </div>
                            </div>

                            {{-- Step 2: Instant Onboarding --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Instant Onboarding</p>
                                    <p class="text-xs leading-snug text-body-muted">Post vacancies immediately and match with qualified PWD talents through real-time accessibility filters.</p>
                                </div>
                            </div>

                            {{-- Step 3: Icon Scale/Compliance --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Meet RA 10524 Compliance</p>
                                    <p class="text-xs leading-snug text-body-muted">Seamlessly fulfill legislative requirements for inclusive workplaces and access tax incentives.</p>
                                </div>
                            </div>

                            {{-- Step 4: Icon Handshake/Hire --}}
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-primary-border bg-white text-primary-dark" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold leading-snug text-primary-dark">Connect &amp; Hire</p>
                                    <p class="text-xs leading-snug text-body-muted">Review candidate accommodation needs and start building a diverse, high-performing team.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Note --}}
                    <div class="mt-2 flex items-center gap-2 border-t border-primary-border pt-3 text-xs text-body-muted">
                        <svg class="h-4 w-4 shrink-0 text-primary-dark" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Your privacy is protected under RA 10173.</span>
                    </div>
                </div>
            </section>

            <section class="flex h-full flex-col p-5 md:p-8 lg:px-12 lg:py-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-primary">New Account</p>
                    <h2 class="mt-1.5 font-heading text-3xl font-bold text-primary-dark md:text-[34px]">Register</h2>

                    <div class="mt-3.5 flex items-center gap-2" aria-label="Registration progress">
                        <template x-for="i in totalSteps()" :key="i">
                            <span class="h-2 flex-1 rounded-full" :class="i-1 <= step ? 'bg-primary' : 'bg-[#CBD5E1]'"></span>
                        </template>
                    </div>
                </div>

                <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="mt-5 flex flex-1 flex-col justify-between gap-5" novalidate
                      @keydown.enter="if (step < totalSteps() - 1) { $event.preventDefault(); next(); }">
                    @csrf
                    <input type="hidden" name="role" :value="role">

                    {{-- Step 0: Role + first inputs --}}
                    <div x-show="step === 0" x-cloak class="flex flex-col gap-5">
                        <div>
                            <p class="mb-1.5 text-sm font-semibold text-primary-dark">I am registering as <span class="text-[#B3261E]">*</span></p>
                            <div class="flex gap-3" role="radiogroup" aria-label="Registration role">
                                <label class="flex-1 cursor-pointer focus:outline-none focus:ring-0">
                                    <input type="radio" name="role" value="candidate" x-model="role" @change="step = 0; $nextTick(() => updateState())" class="sr-only">
                                    <span class="flex h-12 items-center justify-center rounded-lg border border-[#CBD5E1] text-sm font-semibold text-primary-dark focus:outline-none focus:ring-0" :class="role === 'candidate' ? 'bg-primary text-white border-primary' : 'bg-white'">Candidate (PWD)</span>
                                </label>
                                <label class="flex-1 cursor-pointer focus:outline-none focus:ring-0">
                                    <input type="radio" name="role" value="employer" x-model="role" @change="step = 0; $nextTick(() => updateState())" class="sr-only">
                                    <span class="flex h-12 items-center justify-center rounded-lg border border-[#CBD5E1] text-sm font-semibold text-primary-dark focus:outline-none focus:ring-0" :class="role === 'employer' ? 'bg-primary text-white border-primary' : 'bg-white'">Employer</span>
                                </label>
                            </div>
                            @error('role')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        </div>

                        {{-- Candidate first inputs --}}
                        <fieldset x-show="role === 'candidate'" class="flex flex-col gap-5 border-0 p-0 m-0" :disabled="role !== 'candidate'">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="candidate_first_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">First name <span class="text-[#B3261E]">*</span></label>
                                    <input id="candidate_first_name" name="first_name" type="text" value="{{ old('first_name') }}" :required="role === 'candidate'" autocomplete="given-name" placeholder="First name" :disabled="role !== 'candidate'"
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('first_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="candidate_middle_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Middle name</label>
                                    <input id="candidate_middle_name" name="middle_name" type="text" value="{{ old('middle_name') }}" autocomplete="additional-name" placeholder="Middle name"
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                <div>
                                    <label for="candidate_last_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Last name <span class="text-[#B3261E]">*</span></label>
                                    <input id="candidate_last_name" name="last_name" type="text" value="{{ old('last_name') }}" :required="role === 'candidate'" autocomplete="family-name" placeholder="Last name"
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('last_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="candidate_email" class="mb-1.5 block text-sm font-semibold text-primary-dark">Email address <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="candidate_email" name="email" type="email" value="{{ old('email') }}" :required="role === 'candidate'" autocomplete="email" placeholder="you@example.com"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('email')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="candidate_phone" class="mb-1.5 block text-sm font-semibold text-primary-dark">Phone number <span class="text-[#B3261E]">*</span></label>
                                    <div class="phone-input-group flex h-12 w-full overflow-hidden rounded-lg border border-[#CBD5E1] bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/30">
                                        <select id="candidate_phone_country_code"
                                                name="phone_country_code"
                                                aria-label="Country code"
                                                :disabled="role !== 'candidate'"
                                                class="h-full shrink-0 border-r border-[#CBD5E1] bg-slate-50 pl-3 pr-2 text-sm font-semibold text-primary-dark focus:outline-none cursor-pointer">
                                            @foreach ($phoneCountryCodes as $codeVal => $codeLabel)
                                                <option value="{{ $codeVal }}" {{ $selectedPhoneCode === $codeVal ? 'selected' : '' }}>{{ $codeLabel }}</option>
                                            @endforeach
                                        </select>
                                        <input id="candidate_phone"
                                               name="phone"
                                               type="tel"
                                               inputmode="tel"
                                               value="{{ $oldLocalPhone }}"
                                               :required="role === 'candidate'"
                                               :disabled="role !== 'candidate'"
                                               autocomplete="tel-national"
                                               placeholder="917 123 4567"
                                               class="h-full min-w-0 flex-1 border-0 bg-transparent px-3 text-base text-primary-dark placeholder:text-[#94A3B8] focus:outline-none focus:ring-0">
                                    </div>
                                    @error('phone')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div>
                                <label for="candidate_password" class="mb-1.5 block text-sm font-semibold text-primary-dark">Password <span class="text-[#B3261E]">*</span></label>
                                <div class="relative">
                                    <input id="candidate_password" name="password" :type="showCandidatePassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Password (min. 8 characters)"
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-12 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    <button type="button" @click="showCandidatePassword = !showCandidatePassword" :aria-label="showCandidatePassword ? 'Hide password' : 'Show password'"
                                            class="absolute right-1 top-1 grid h-10 w-10 place-items-center rounded-md text-body-muted hover:text-primary-dark focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                                @error('password')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="candidate_password_confirmation" class="mb-1.5 block text-sm font-semibold text-primary-dark">Confirm password <span class="text-[#B3261E]">*</span></label>
                                <input id="candidate_password_confirmation" name="password_confirmation" :type="showCandidatePassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Confirm password"
                                       class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                            </div>
                        </fieldset>

                        {{-- Employer Step 0 inputs --}}
                        <fieldset x-show="role === 'employer'" class="flex flex-col gap-4 border-0 p-0 m-0" :disabled="role !== 'employer'">
                            <div>
                                <label for="employer_company_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Company name <span class="text-[#B3261E]">*</span></label>
                                <div class="relative">
                                    <input id="employer_company_name" name="company_name" type="text" value="{{ old('company_name') }}" :required="role === 'employer'" placeholder="e.g. Acme Accessibility Corp."
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                @error('company_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="employer_company_type" class="mb-1.5 block text-sm font-semibold text-primary-dark">Company type <span class="text-[#B3261E]">*</span></label>
                                    <select id="employer_company_type" name="company_type" x-model="employerCompanyType" :required="role === 'employer'" @change="$nextTick(() => updateState())"
                                            class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <option value="">Select company type…</option>
                                        @foreach ([
                                            'Private Corporation',
                                            'SME / Sole Proprietorship',
                                            'Partnership',
                                            'BPO / Multinational',
                                            'Cooperative / Social Enterprise',
                                            'NGO / Non-Profit Organization',
                                            'Government Agency / LGU',
                                            'Educational Institution',
                                            'Other',
                                        ] as $ct)
                                            <option value="{{ $ct }}" {{ old('company_type') === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                                        @endforeach
                                    </select>
                                    <div x-show="employerCompanyType === 'Other'" x-cloak class="mt-2 relative">
                                        <input id="employer_company_type_other"
                                               name="company_type_other"
                                               type="text"
                                               value="{{ old('company_type_other') }}"
                                               :disabled="role !== 'employer' || employerCompanyType !== 'Other'"
                                               :required="role === 'employer' && employerCompanyType === 'Other'"
                                               @input="updateState()"
                                               placeholder="Specify company type…"
                                               class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 pr-8 text-xs text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('company_type')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                    @error('company_type_other')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="employer_industry" class="mb-1.5 block text-sm font-semibold text-primary-dark">Industry sector</label>
                                    <select id="employer_industry" name="industry" x-model="employerIndustry" @change="$nextTick(() => updateState())"
                                            class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <option value="">Select industry…</option>
                                        @foreach ([
                                            'Information Technology & Software',
                                            'BPO & Customer Experience',
                                            'Healthcare & Medical Services',
                                            'Banking, Financial Services & FinTech',
                                            'Education & Academic Institutions',
                                            'Manufacturing & Logistics',
                                            'Retail, E-Commerce & Hospitality',
                                            'Government & Non-Profit Services',
                                            'Creative, Media & Design',
                                            'Other',
                                        ] as $ind)
                                            <option value="{{ $ind }}" {{ old('industry') === $ind ? 'selected' : '' }}>{{ $ind }}</option>
                                        @endforeach
                                    </select>
                                    <div x-show="employerIndustry === 'Other'" x-cloak class="mt-2 relative">
                                        <input id="employer_industry_other"
                                               name="industry_other"
                                               type="text"
                                               value="{{ old('industry_other') }}"
                                               :disabled="role !== 'employer' || employerIndustry !== 'Other'"
                                               :required="role === 'employer' && employerIndustry === 'Other'"
                                               @input="updateState()"
                                               placeholder="Specify industry sector…"
                                               class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 pr-8 text-xs text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('industry')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                    @error('industry_other')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="employer_first_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Rep. first name</label>
                                    <div class="relative">
                                        <input id="employer_first_name" name="first_name" type="text" value="{{ old('first_name') }}" autocomplete="given-name" placeholder="First name"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('first_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_middle_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Rep. middle name</label>
                                    <div class="relative">
                                        <input id="employer_middle_name" name="middle_name" type="text" value="{{ old('middle_name') }}" autocomplete="additional-name" placeholder="Middle name"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('middle_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_last_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">Rep. last name</label>
                                    <div class="relative">
                                        <input id="employer_last_name" name="last_name" type="text" value="{{ old('last_name') }}" autocomplete="family-name" placeholder="Last name"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('last_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="employer_email" class="mb-1.5 block text-sm font-semibold text-primary-dark">Work email address <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="employer_email" name="email" type="email" value="{{ old('email') }}" :required="role === 'employer'" autocomplete="email" placeholder="hr@company.com"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('email')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_phone" class="mb-1.5 block text-sm font-semibold text-primary-dark">Contact phone <span class="text-[#B3261E]">*</span></label>
                                    <div class="phone-input-group flex h-12 w-full overflow-hidden rounded-lg border border-[#CBD5E1] bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/30">
                                        <select id="employer_phone_country_code"
                                                name="phone_country_code"
                                                aria-label="Country code"
                                                :disabled="role !== 'employer'"
                                                class="h-full shrink-0 border-r border-[#CBD5E1] bg-slate-50 pl-3 pr-2 text-sm font-semibold text-primary-dark focus:outline-none cursor-pointer">
                                            @foreach ($phoneCountryCodes as $codeVal => $codeLabel)
                                                <option value="{{ $codeVal }}" {{ $selectedPhoneCode === $codeVal ? 'selected' : '' }}>{{ $codeLabel }}</option>
                                            @endforeach
                                        </select>
                                        <input id="employer_phone"
                                               name="phone"
                                               type="tel"
                                               inputmode="tel"
                                               value="{{ $oldLocalPhone }}"
                                               :required="role === 'employer'"
                                               :disabled="role !== 'employer'"
                                               autocomplete="tel-national"
                                               placeholder="917 000 0000"
                                               class="h-full min-w-0 flex-1 border-0 bg-transparent px-3 text-base text-primary-dark placeholder:text-[#94A3B8] focus:outline-none focus:ring-0">
                                    </div>
                                    @error('phone')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="employer_password" class="mb-1.5 block text-sm font-semibold text-primary-dark">Password <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="employer_password" name="password" :type="showEmployerPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Min. 8 characters"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-12 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <button type="button" @click="showEmployerPassword = !showEmployerPassword" :aria-label="showEmployerPassword ? 'Hide password' : 'Show password'"
                                                class="absolute right-1 top-1 grid h-10 w-10 place-items-center rounded-md text-body-muted hover:text-primary-dark focus:outline-none focus:ring-2 focus:ring-primary/30">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>
                                    </div>
                                    @error('password')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_password_confirmation" class="mb-1.5 block text-sm font-semibold text-primary-dark">Confirm password <span class="text-[#B3261E]">*</span></label>
                                    <input id="employer_password_confirmation" name="password_confirmation" :type="showEmployerPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Confirm password"
                                           class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                            </div>
                        </fieldset>

                        <div class="flex gap-3">
                            <button type="button" @click="next()" :disabled="!canContinue" :class="canContinue ? 'bg-[#2A5D8F] hover:bg-[#224B73]' : 'bg-[#94A3B8] cursor-not-allowed'" class="flex h-[52px] w-full items-center justify-center gap-2 rounded-lg text-base font-semibold text-white disabled:opacity-60">
                                Continue
                            </button>
                        </div>
                    </div>

                    {{-- Employer Step 1: Office / Branch Toggle, Chopped Address & Main HQ --}}
                    <fieldset x-show="role === 'employer' && step === 1" x-cloak :disabled="role !== 'employer'" class="flex flex-col gap-4 border-0 p-0 m-0">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-colors"
                               :class="employerIsBranch ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-[#CBD5E1] bg-slate-50/70 hover:bg-slate-50'">
                            <input id="employer_is_branch_office"
                                   type="checkbox"
                                   name="is_branch_office"
                                   value="1"
                                   x-model="employerIsBranch"
                                   @change="$nextTick(() => updateState())"
                                   class="mt-0.5 h-4 w-4 rounded border-[#CBD5E1] text-primary focus:ring-primary shrink-0">
                            <div>
                                <p class="text-sm font-bold text-primary-dark">Registering as a branch or regional office</p>
                                <p class="text-xs text-body-muted mt-0.5">
                                    Check this if your office hires independently under a separate Philippine or overseas Main Headquarters.
                                </p>
                            </div>
                        </label>

                        {{-- Section 1: Operating Branch (if toggle checked) OR Main Headquarters (if single-site) --}}
                        <div class="rounded-xl border border-[#CBD5E1] bg-white p-4 space-y-3.5">
                            <div>
                                <h3 class="text-sm font-bold text-primary-dark"
                                    x-text="employerIsBranch ? '1. Your Branch / Hiring Office Address' : 'Main Headquarters / Primary Office Address'">
                                    Main Headquarters / Primary Office Address
                                </h3>
                                <p class="text-xs text-body-muted mt-0.5"
                                   x-text="employerIsBranch ? 'Enter the local branch or site that this account manages for recruitment.' : 'Provide your main company address. Additional branch addresses can be added anytime in your Company Profile.'">
                                    Provide your main company address. Additional branch addresses can be added anytime in your Company Profile.
                                </p>
                            </div>

                            <div x-show="employerIsBranch" x-cloak>
                                <label for="employer_branch_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">
                                    Branch / Site Name <span class="text-[#B3261E]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="employer_branch_name"
                                           name="branch_name"
                                           type="text"
                                           value="{{ old('branch_name') }}"
                                           :disabled="role !== 'employer' || !employerIsBranch"
                                           :required="role === 'employer' && employerIsBranch"
                                           @input="updateState()"
                                           placeholder="e.g. Zamboanga City Branch or Philippine Main Office — BGC"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                @error('branch_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="employer_street_address" class="mb-1.5 block text-sm font-semibold text-primary-dark">Building / Floor / Street Address</label>
                                <div class="relative">
                                    <input id="employer_street_address" name="street_address" type="text" value="{{ old('street_address') }}" placeholder="e.g. 12F Inclusion Tower, Ayala Ave."
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                @error('street_address')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="employer_country" class="mb-1.5 block text-sm font-semibold text-primary-dark">Country</label>
                                    <input id="employer_country" name="country" type="text" value="{{ old('country', 'Philippines') }}"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('country')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_province" class="mb-1.5 block text-sm font-semibold text-primary-dark">Province <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="employer_province" name="province" type="text" list="psgc-provinces-list" value="{{ old('province') }}" :required="role === 'employer'" @input="updateState()" @change="updateState()" placeholder="e.g. Metro Manila"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('province')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_city" class="mb-1.5 block text-sm font-semibold text-primary-dark">City / Municipality <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="employer_city" name="city" type="text" list="psgc-cities-list" value="{{ old('city') }}" :required="role === 'employer'" @input="syncEmployerCity()" @change="syncEmployerCity()" placeholder="e.g. Makati City"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('city')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div class="sm:col-span-2">
                                    <label for="employer_barangay" class="mb-1.5 block text-sm font-semibold text-primary-dark">Barangay</label>
                                    <div class="relative">
                                        <input id="employer_barangay" name="barangay" type="text" value="{{ old('barangay') }}" placeholder="e.g. Barangay San Lorenzo"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('barangay')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_zip_code" class="mb-1.5 block text-sm font-semibold text-primary-dark">Zip code</label>
                                    <input id="employer_zip_code" name="zip_code" type="text" value="{{ old('zip_code') }}" placeholder="e.g. 1223"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('zip_code')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        {{-- Section 2: Main Headquarters / Parent Office (Shown when registering as a branch) --}}
                        <div x-show="employerIsBranch" x-cloak class="rounded-xl border border-primary/30 bg-primary-tint/25 p-4 space-y-3.5">
                            <div>
                                <h3 class="text-sm font-bold text-primary-dark">2. Main Headquarters / Principal Office</h3>
                                <p class="text-xs text-body-muted mt-0.5">
                                    Provide your registered parent Head Office (Philippine or overseas Global HQ) for corporate and tax compliance reference.
                                </p>
                            </div>

                            <div>
                                <label for="employer_hq_name" class="mb-1.5 block text-sm font-semibold text-primary-dark">
                                    Main Headquarters / Parent Entity Name <span class="text-[#B3261E]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="employer_hq_name"
                                           name="headquarters_name"
                                           type="text"
                                           value="{{ old('headquarters_name') }}"
                                           :disabled="role !== 'employer' || !employerIsBranch"
                                           :required="role === 'employer' && employerIsBranch"
                                           @input="updateState()"
                                           placeholder="e.g. Acme Corp. — Makati Head Office or Acme Global Inc. (Singapore)"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                @error('headquarters_name')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="employer_hq_street_address" class="mb-1.5 block text-sm font-semibold text-primary-dark">Main HQ Street / Building Address</label>
                                <div class="relative">
                                    <input id="employer_hq_street_address"
                                           name="hq_street_address"
                                           type="text"
                                           value="{{ old('hq_street_address') }}"
                                           :disabled="role !== 'employer' || !employerIsBranch"
                                           placeholder="e.g. One Raffles Place / 25F Ayala Tower One"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                @error('hq_street_address')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="employer_hq_country" class="mb-1.5 block text-sm font-semibold text-primary-dark">Country <span class="text-[#B3261E]">*</span></label>
                                    <input id="employer_hq_country"
                                           name="hq_country"
                                           type="text"
                                           value="{{ old('hq_country', 'Philippines') }}"
                                           :disabled="role !== 'employer' || !employerIsBranch"
                                           :required="role === 'employer' && employerIsBranch"
                                           @input="updateState()"
                                           placeholder="e.g. Philippines or Singapore"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('hq_country')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_hq_province" class="mb-1.5 block text-sm font-semibold text-primary-dark">Province / State</label>
                                    <div class="relative">
                                        <input id="employer_hq_province"
                                               name="hq_province"
                                               type="text"
                                               list="psgc-provinces-list"
                                               value="{{ old('hq_province') }}"
                                               :disabled="role !== 'employer' || !employerIsBranch"
                                               placeholder="e.g. Metro Manila / California"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('hq_province')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_hq_city" class="mb-1.5 block text-sm font-semibold text-primary-dark">City <span class="text-[#B3261E]">*</span></label>
                                    <div class="relative">
                                        <input id="employer_hq_city"
                                               name="hq_city"
                                               type="text"
                                               list="psgc-cities-list"
                                               value="{{ old('hq_city') }}"
                                               :disabled="role !== 'employer' || !employerIsBranch"
                                               :required="role === 'employer' && employerIsBranch"
                                               @input="syncEmployerHqCity()"
                                               @change="syncEmployerHqCity()"
                                               placeholder="e.g. Makati City / Tokyo"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('hq_city')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div class="sm:col-span-2">
                                    <label for="employer_hq_barangay" class="mb-1.5 block text-sm font-semibold text-primary-dark">Barangay / District <span class="text-xs font-normal text-body-muted">(Optional)</span></label>
                                    <div class="relative">
                                        <input id="employer_hq_barangay"
                                               name="hq_barangay"
                                               type="text"
                                               value="{{ old('hq_barangay') }}"
                                               :disabled="role !== 'employer' || !employerIsBranch"
                                               placeholder="e.g. Legazpi Village"
                                               class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-8 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('hq_barangay')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="employer_hq_zip_code" class="mb-1.5 block text-sm font-semibold text-primary-dark">Zip / Postal Code</label>
                                    <input id="employer_hq_zip_code"
                                           name="hq_zip_code"
                                           type="text"
                                           value="{{ old('hq_zip_code') }}"
                                           :disabled="role !== 'employer' || !employerIsBranch"
                                           placeholder="e.g. 1229"
                                           class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('hq_zip_code')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <datalist id="psgc-provinces-list">
                            @foreach($psgcProvinces as $provOpt)
                                <option value="{{ $provOpt }}"></option>
                            @endforeach
                        </datalist>
                        <datalist id="psgc-cities-list">
                            @foreach($psgcCities as $cityOpt)
                                <option value="{{ $cityOpt->name }}">{{ $cityOpt->province_name }} (ZIP {{ $cityOpt->zip_code }})</option>
                            @endforeach
                        </datalist>

                        <div class="flex gap-3">
                            <button type="button" @click="prev()" class="flex h-[52px] flex-1 items-center justify-center rounded-lg border border-[#CBD5E1] text-base font-semibold text-primary-dark hover:bg-primary-tint">Back</button>
                            <button type="button" @click="next()" :disabled="!canContinue" :class="canContinue ? 'bg-[#2A5D8F] hover:bg-[#224B73]' : 'bg-[#94A3B8] cursor-not-allowed'" class="flex h-[52px] flex-1 items-center justify-center gap-2 rounded-lg text-base font-semibold text-white disabled:opacity-60">
                                Continue
                            </button>
                        </div>
                    </fieldset>

                    {{-- Employer Step 2: Business permit upload for verification --}}
                    <fieldset x-show="role === 'employer' && step === 2" x-cloak :disabled="role !== 'employer'" class="flex flex-col gap-4 border-0 p-0 m-0">
                        <div>
                            <h3 class="font-heading text-lg font-bold text-primary-dark">Business verification</h3>
                            <p class="mt-1 text-sm leading-relaxed text-body-muted">
                                Upload your business registration so an administrator can verify your company. Your account is activated once the review is complete.
                            </p>
                        </div>

                        <div class="flex flex-col rounded-xl border border-[#CBD5E1] bg-slate-50/70 p-3.5">
                            <label for="business_permit_number" class="mb-2 block text-sm font-semibold leading-snug text-primary-dark">
                                Business permit / DTI / SEC registration number
                                <span class="mt-0.5 block text-xs font-normal text-body-muted">The reference number an administrator will check against the issuing agency record.</span>
                            </label>
                            <input id="business_permit_number" name="business_permit_number" type="text" value="{{ old('business_permit_number') }}"
                                   :disabled="role !== 'employer'" placeholder="e.g. BP-2026-004512 / DTI-1234567 / BIR 2303 TIN"
                                   @input="updateState()"
                                   class="h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                            @error('business_permit_number')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror

                            <label for="business_permit_file" class="mt-3.5 mb-2 block text-sm font-semibold leading-snug text-primary-dark">
                                Upload business permit / DTI / SEC / BIR registration
                                <span class="mt-0.5 block text-xs font-normal text-body-muted">Photo or PDF (max 5 MB). BIR Form 2303 is also accepted.</span>
                            </label>
                            <div class="mt-auto pt-1">
                                <input id="business_permit_file" name="business_permit_file" type="file" accept=".jpg,.jpeg,.png,.pdf" :disabled="role !== 'employer'"
                                       @change="updateState()"
                                       class="block w-full text-xs text-body-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-dark">
                            </div>
                            @error('business_permit_file')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            <p class="mt-2 text-xs text-body-muted">Reviewed by a PWD-E administrator before your account is activated. PESO does not verify business registration — DTI, SEC and BIR do.</p>
                        </div>

                        <label class="flex cursor-pointer items-start gap-2 text-sm text-primary-dark pt-1">
                            <input id="employer_terms" type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} class="mt-1 h-4 w-4" @change="updateState()">
                            <span>I accept the Terms and Conditions. <span class="text-[#B3261E]">*</span></span>
                        </label>
                        @error('terms')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror

                        <div class="flex gap-3">
                            <button type="button" @click="prev()" class="flex h-[52px] flex-1 items-center justify-center rounded-lg border border-[#CBD5E1] text-base font-semibold text-primary-dark hover:bg-primary-tint">Back</button>
                            <button type="submit" :disabled="!canContinue" :class="canContinue ? 'bg-[#2A5D8F] hover:bg-[#224B73]' : 'bg-[#94A3B8] cursor-not-allowed'" class="flex h-[52px] flex-1 items-center justify-center gap-2 rounded-lg text-base font-semibold text-white disabled:opacity-60">
                                Create account
                            </button>
                        </div>
                    </fieldset>

                    {{-- Candidate Step 1: DOB --}}
                    <fieldset x-show="role === 'candidate' && step === 1" x-cloak :disabled="role !== 'candidate'" class="flex flex-col gap-5 border-0 p-0 m-0">
                        <div>
                            <label for="date_of_birth" class="mb-1.5 block text-sm font-semibold text-primary-dark">Date of birth <span class="text-[#B3261E]">*</span></label>
                            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" :required="role === 'candidate'" @input="updateState()" @change="updateState()"
                                   class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-base text-primary-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                            @error('date_of_birth')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex gap-3">
                            <button type="button" @click="prev()" class="flex h-[52px] flex-1 items-center justify-center rounded-lg border border-[#CBD5E1] text-base font-semibold text-primary-dark hover:bg-primary-tint">Back</button>
                            <button type="button" @click="next()" :disabled="!canContinue" :class="canContinue ? 'bg-[#2A5D8F] hover:bg-[#224B73]' : 'bg-[#94A3B8] cursor-not-allowed'" class="flex h-[52px] flex-1 items-center justify-center rounded-lg text-base font-semibold text-white disabled:opacity-60">Next</button>
                        </div>
                    </fieldset>

                    {{-- Candidate Step 2: PWD ID, Medical Cert, or Both --}}
                    <fieldset x-show="role === 'candidate' && step === 2" x-cloak :disabled="role !== 'candidate'" class="flex flex-col gap-5 border-0 p-0 m-0">
                        <div class="relative" @click.outside="disabilityDropdownOpen = false" @keydown.escape.window="disabilityDropdownOpen = false">
                            <label for="disability-multiselect-trigger" class="mb-1.5 block text-sm font-semibold text-primary-dark">
                                Disability type(s) <span class="text-[#B3261E]">*</span>
                            </label>
                            <button id="disability-multiselect-trigger"
                                    type="button"
                                    @click="disabilityDropdownOpen = !disabilityDropdownOpen"
                                    aria-haspopup="listbox"
                                    :aria-expanded="disabilityDropdownOpen.toString()"
                                    class="flex h-12 w-full items-center justify-between gap-2 rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-left text-base text-primary-dark hover:border-primary/60 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30 transition-colors cursor-pointer">
                                <span class="truncate" :class="selectedDisabilities.length === 0 ? 'text-[#94A3B8]' : 'text-primary-dark font-medium'"
                                      x-text="selectedDisabilities.length === 0 ? 'Select disability type(s)…' : selectedDisabilities.join(', ')">
                                    Select disability type(s)…
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    <span x-show="selectedDisabilities.length > 0" x-cloak
                                          class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary"
                                          x-text="selectedDisabilities.length + ' selected'"></span>
                                    <svg class="h-4 w-4 text-body-muted transition-transform duration-150" :class="disabilityDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </span>
                            </button>

                            <div x-show="disabilityDropdownOpen"
                                 x-cloak
                                 role="listbox"
                                 aria-multiselectable="true"
                                 aria-label="Disability types"
                                 class="absolute left-0 right-0 z-30 mt-1.5 overflow-hidden rounded-xl border border-[#CBD5E1] bg-white shadow-xl">
                                <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 py-1">
                                    @foreach (['Visual','Hearing','Motor/Physical','Speech','Cerebral Palsy','Psychosocial','Intellectual','Chronic / Orthopedic'] as $dt)
                                        <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-sm text-primary-dark hover:bg-primary-tint/50 cursor-pointer transition-colors"
                                               :class="selectedDisabilities.includes('{{ $dt }}') ? 'bg-primary/5 font-semibold' : ''">
                                            <span class="flex items-center gap-2.5">
                                                <input type="checkbox"
                                                       name="disability_types[]"
                                                       value="{{ $dt }}"
                                                       x-model="selectedDisabilities"
                                                       @change="$nextTick(() => updateState())"
                                                       class="candidate-disability-checkbox h-4 w-4 rounded border-[#CBD5E1] text-primary focus:ring-primary shrink-0">
                                                <span>{{ $dt }}</span>
                                            </span>
                                            <svg x-show="selectedDisabilities.includes('{{ $dt }}')" x-cloak class="h-4 w-4 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-3.5 py-2 text-xs">
                                    <button type="button"
                                            x-show="selectedDisabilities.length > 0"
                                            @click="selectedDisabilities = []; $nextTick(() => updateState())"
                                            class="font-semibold text-body-muted hover:text-[#B3261E] cursor-pointer">
                                        Clear all
                                    </button>
                                    <span x-show="selectedDisabilities.length === 0" class="text-body-muted">Select one or more categories</span>
                                    <button type="button"
                                            @click="disabilityDropdownOpen = false"
                                            class="ml-auto rounded-md bg-primary px-3 py-1 font-bold text-white hover:bg-primary-dark cursor-pointer">
                                        Done
                                    </button>
                                </div>
                            </div>

                            <div x-show="selectedDisabilities.length > 0" x-cloak class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="item in selectedDisabilities" :key="item">
                                    <span class="inline-flex items-center gap-1 rounded-full border border-primary/30 bg-primary/5 px-2.5 py-0.5 text-xs font-semibold text-primary-dark">
                                        <span x-text="item"></span>
                                        <button type="button" @click="removeDisability(item)" :aria-label="'Remove ' + item" class="ml-0.5 text-primary hover:text-[#B3261E] font-bold leading-none cursor-pointer">&times;</button>
                                    </span>
                                </template>
                            </div>

                            @error('disability_types')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            @error('disability_type')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <label class="block text-sm font-semibold text-primary-dark">
                                    Qualification Credential(s) <span class="text-[#B3261E]">*</span>
                                </label>
                                <span class="text-xs font-medium text-body-muted">Select one or both</span>
                            </div>
                            <input type="hidden" name="_credential_multiselect" value="1" :disabled="role !== 'candidate'">
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="group" aria-label="Qualification credentials">
                                <label class="flex items-start gap-2.5 rounded-xl border p-3.5 cursor-pointer transition-all"
                                       :class="selectedCredentials.includes('pwd_id') ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-[#CBD5E1] hover:bg-slate-50'">
                                    <input type="checkbox"
                                           name="pwd_document_types[]"
                                           value="pwd_id"
                                           x-model="selectedCredentials"
                                           @change="$nextTick(() => updateState())"
                                           class="mt-0.5 rounded border-[#CBD5E1] text-primary focus:ring-primary h-4 w-4 shrink-0">
                                    <div>
                                        <p class="text-xs font-bold text-primary-dark">Government PWD ID</p>
                                        <p class="text-[11px] text-body-muted">Official LGU PDAO / CSWDO card</p>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 rounded-xl border p-3.5 cursor-pointer transition-all"
                                       :class="selectedCredentials.includes('medical_certificate') ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-[#CBD5E1] hover:bg-slate-50'">
                                    <input type="checkbox"
                                           name="pwd_document_types[]"
                                           value="medical_certificate"
                                           x-model="selectedCredentials"
                                           @change="$nextTick(() => updateState())"
                                           class="mt-0.5 rounded border-[#CBD5E1] text-primary focus:ring-primary h-4 w-4 shrink-0">
                                    <div>
                                        <p class="text-xs font-bold text-primary-dark">Clinical Medical Certificate</p>
                                        <p class="text-[11px] text-body-muted">Fit-to-Work / Medical diagnosis</p>
                                    </div>
                                </label>
                            </div>
                            <p x-show="selectedCredentials.length === 0" x-cloak class="mt-1.5 text-xs font-medium text-[#B3261E]">
                                Please select at least one credential (Government PWD ID and/or Clinical Medical Certificate).
                            </p>
                            @error('pwd_document_types')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            @error('pwd_document_type')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        </div>

                        <div x-show="resolvedDocType() !== ''" class="space-y-2">
                            <div class="grid grid-cols-1 gap-3" :class="resolvedDocType() === 'both' ? 'sm:grid-cols-2' : ''">
                                <div class="flex flex-col">
                                    <label for="pwd_id_number" class="mb-1.5 block text-sm font-semibold text-primary-dark">
                                        <span x-text="resolvedDocType() === 'medical_certificate' ? 'Medical Certificate / PRC License Ref. No.' : 'PWD ID Card Number'">PWD ID or Medical Certificate Number</span> <span class="text-[#B3261E]">*</span>
                                    </label>
                                    <div class="relative mt-auto">
                                        <input id="pwd_id_number" name="pwd_id_number" type="text" value="{{ old('pwd_id_number') }}" :required="role === 'candidate'" @input="updateState()"
                                               :placeholder="resolvedDocType() === 'medical_certificate' ? 'e.g. MED-2026-001 / PRC-123456' : 'e.g. 12-3456-7890'"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('pwd_id_number')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>

                                <div x-show="resolvedDocType() === 'both'" x-cloak class="flex flex-col">
                                    <label for="medical_certificate_number" class="mb-1.5 block text-sm font-semibold text-primary-dark">
                                        Med Cert / PRC Ref. No. <span class="text-xs font-normal text-body-muted">(Optional)</span>
                                    </label>
                                    <div class="relative mt-auto">
                                        <input id="medical_certificate_number" name="medical_certificate_number" type="text" value="{{ old('medical_certificate_number') }}" :disabled="role !== 'candidate' || resolvedDocType() !== 'both'"
                                               placeholder="e.g. MED-2026-001 / PRC-123456"
                                               class="h-12 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 pr-9 text-base text-primary-dark placeholder:text-[#94A3B8] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    </div>
                                    @error('medical_certificate_number')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <p class="text-xs text-body-muted" x-show="resolvedDocType() === 'medical_certificate'">
                                <strong>PESO Qualification Note:</strong> A Clinical Medical Certificate qualifies you for immediate job application. You may upload an official PWD ID card later for employer R.A. 10524 tax credits.
                            </p>
                            <p class="text-xs text-body-muted" x-show="resolvedDocType() === 'pwd_id'">
                                <strong>Tax Compliance Note:</strong> Your official PWD ID validates qualification and enables participating employers to claim statutory R.A. 10524 gross wage tax deductions.
                            </p>
                            <p class="text-xs text-body-muted" x-show="resolvedDocType() === 'both'" x-cloak>
                                <strong>Complete Credential Note:</strong> Submitting both your official PWD ID and Clinical Medical Certificate provides immediate occupational fitness clearance and full R.A. 10524 employer tax credit eligibility.
                            </p>
                        </div>

                        <div x-show="resolvedDocType() !== ''" class="grid grid-cols-1 gap-3" :class="resolvedDocType() === 'both' ? 'sm:grid-cols-2' : ''">
                            <div x-show="selectedCredentials.includes('pwd_id')"
                                 class="flex flex-col rounded-xl border border-[#CBD5E1] bg-slate-50/70 p-3.5">
                                <label for="pwd_id_file" class="mb-2 block text-sm font-semibold leading-snug text-primary-dark">
                                    Upload PWD ID Card
                                    <span class="mt-0.5 block text-xs font-normal text-body-muted">Photo or PDF (max 5 MB)</span>
                                </label>
                                <div class="mt-auto pt-1">
                                    <input id="pwd_id_file" name="pwd_id_file" type="file" accept=".jpg,.jpeg,.png,.pdf" :disabled="role !== 'candidate' || !selectedCredentials.includes('pwd_id')"
                                           class="block w-full text-xs text-body-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-dark">
                                </div>
                                @error('pwd_id_file')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>

                            <div x-show="selectedCredentials.includes('medical_certificate')" x-cloak
                                 class="flex flex-col rounded-xl border border-[#CBD5E1] bg-slate-50/70 p-3.5">
                                <label for="medical_certificate_file" class="mb-2 block text-sm font-semibold leading-snug text-primary-dark">
                                    Upload Medical Certificate
                                    <span class="mt-0.5 block text-xs font-normal text-body-muted">Photo or PDF (max 5 MB)</span>
                                </label>
                                <div class="mt-auto pt-1">
                                    <input id="medical_certificate_file" name="medical_certificate_file" type="file" accept=".jpg,.jpeg,.png,.pdf" :disabled="role !== 'candidate' || !selectedCredentials.includes('medical_certificate')"
                                           class="block w-full text-xs text-body-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-dark">
                                </div>
                                @error('medical_certificate_file')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-start gap-2 text-sm text-primary-dark">
                            <input id="candidate_consent" type="checkbox" name="consent" value="1" {{ old('consent') ? 'checked' : '' }} class="mt-1 h-4 w-4" @change="updateState()">
                            <span>I consent to the collection of my disability information for matching purposes (RA 10173). <span class="text-[#B3261E]">*</span></span>
                        </label>
                        @error('consent')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        <label class="flex cursor-pointer items-start gap-2 text-sm text-primary-dark">
                            <input id="candidate_terms" type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} class="mt-1 h-4 w-4" @change="updateState()">
                            <span>I accept the Terms and Conditions. <span class="text-[#B3261E]">*</span></span>
                        </label>
                        @error('terms')<p class="mt-1.5 text-sm text-[#B3261E]">{{ $message }}</p>@enderror
                        <div class="flex gap-3">
                            <button type="button" @click="prev()" class="flex h-[52px] flex-1 items-center justify-center rounded-lg border border-[#CBD5E1] text-base font-semibold text-primary-dark hover:bg-primary-tint">Back</button>
                            <button type="submit" :disabled="!canContinue" :class="canContinue ? 'bg-[#2A5D8F] hover:bg-[#224B73]' : 'bg-[#94A3B8] cursor-not-allowed'" class="flex h-[52px] flex-1 items-center justify-center gap-2 rounded-lg text-base font-semibold text-white disabled:opacity-60">
                                Create account
                            </button>
                        </div>
                    </fieldset>



                    <p class="text-center text-base text-body-muted">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Sign in</a>
                    </p>
                </form>
            </section>
        </div>
    </main>

    <x-site-footer />

    <script>
        (function () {
            const fields = document.querySelectorAll('input[name], select[name]');
            const validate = function (el) {
                if (el.disabled || el.closest('[disabled]')) {
                    const grp = el.parentElement && (el.parentElement.classList.contains('relative') || el.parentElement.classList.contains('phone-input-group')) ? el.parentElement.parentElement : el.parentElement;
                    const existing = grp ? grp.querySelector('.client-error') : null;
                    if (existing) existing.remove();
                    return;
                }
                const name = el.name;
                const val = (el.value || '').trim();
                let msg = '';
                if (el.hasAttribute('required') && val === '') {
                    msg = 'This field is required.';
                } else if (name === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    msg = 'Please enter a valid email address.';
                } else if (name === 'phone' && val && val.replace(/\D/g, '').length < 7) {
                    msg = 'Please enter a valid phone number (at least 7 digits).';
                } else if (name === 'password' && val && val.length < 8) {
                    msg = 'Password must be at least 8 characters.';
                } else if (name === 'password_confirmation' && val) {
                    const fieldset = el.closest('fieldset');
                    const pw = fieldset ? fieldset.querySelector('input[name="password"]') : document.querySelector('input[name="password"]');
                    if (pw && val !== pw.value) msg = 'Passwords do not match.';
                } else if (name === 'date_of_birth' && val) {
                    const parts = val.split('-').map(Number);
                    if (parts.length !== 3 || parts.some(isNaN)) msg = 'Please enter a valid date.';
                    else {
                        const now = new Date();
                        let age = now.getFullYear() - parts[0];
                        const m = (now.getMonth() + 1) - parts[1];
                        if (m < 0 || (m === 0 && now.getDate() < parts[2])) age--;
                        if (age < 18) msg = 'You must be at least 18 years old.';
                    }
                } else if (name === 'disability_type' && val === '') {
                    msg = 'Please select a disability type.';
                } else if ((name === 'pwd_id_number' || name === 'company_name' || (el.hasAttribute('required') && (name === 'first_name' || name === 'last_name'))) && val === '') {
                    msg = 'This field is required.';
                }
                const anchor = el.parentElement && (el.parentElement.classList.contains('relative') || el.parentElement.classList.contains('phone-input-group')) ? el.parentElement : el;
                const container = anchor.parentElement || el.parentElement;
                const span = container.querySelector('.client-error');
                if (msg) {
                    if (!span) {
                        const p = document.createElement('p');
                        p.className = 'mt-1.5 text-sm text-[#FF0000] client-error';
                        p.textContent = msg;
                        anchor.insertAdjacentElement('afterend', p);
                    } else {
                        span.textContent = msg;
                    }
                    el.setAttribute('aria-invalid', 'true');
                } else if (span) {
                    span.remove();
                    el.setAttribute('aria-invalid', 'false');
                }
            };
            fields.forEach(function (el) {
                if (el.type === 'checkbox' || el.type === 'hidden') return;
                if (el.type === 'file') {
                    el.addEventListener('change', function () {
                        const f = el.files && el.files[0];
                        const span = el.parentElement.querySelector('.client-error');
                        if (f && f.size > 5 * 1024 * 1024) {
                            if (!span) {
                                const p = document.createElement('p');
                                p.className = 'mt-1.5 text-sm text-[#FF0000] client-error';
                                p.textContent = 'File must be 5 MB or smaller.';
                                el.insertAdjacentElement('afterend', p);
                            } else {
                                span.textContent = 'File must be 5 MB or smaller.';
                            }
                            el.value = '';
                        } else if (span) {
                            span.remove();
                        }
                    });
                    return;
                }
                let t;
                const schedule = function () { clearTimeout(t); t = setTimeout(function () { validate(el); }, 2000); };
                el.addEventListener('input', schedule);
                el.addEventListener('change', schedule);
                el.addEventListener('blur', function () { clearTimeout(t); validate(el); });
            });
        })();
    </script>
</x-layouts::auth.full>