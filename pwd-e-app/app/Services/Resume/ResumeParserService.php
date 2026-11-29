<?php

namespace App\Services\Resume;

use App\Models\AccessibilityNeed;
use App\Models\Accommodation;
use App\Models\CandidateAchievement;
use App\Models\CandidateCertification;
use App\Models\CandidateEducation;
use App\Models\CandidateProfile;
use App\Models\CandidateTraining;
use App\Models\CandidateWorkExperience;
use App\Models\EducationLevel;
use App\Models\LocationBarangay;
use App\Models\LocationCity;
use App\Models\SkillOption;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;
use ZipArchive;

class ResumeParserService
{
    /**
     * Parse an uploaded resume or file path into structured candidate profile data.
     *
     * @param  string|UploadedFile  $file
     * @param  string|null  $originalFilename
     * @return array
     */
    public function parse(string|UploadedFile $file, ?string $originalFilename = null): array
    {
        $filePath = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $filename = $originalFilename ?? ($file instanceof UploadedFile ? $file->getClientOriginalName() : basename($filePath));
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $rawText = $this->extractText($filePath, $extension);

        return $this->extractProfileData($rawText, $filename);
    }

    /**
     * Extract plain text content from PDF, DOCX, or text files.
     */
    public function extractText(string $filePath, string $extension): string
    {
        if (! file_exists($filePath)) {
            return '';
        }

        return match ($extension) {
            'pdf' => $this->extractFromPdf($filePath),
            'docx' => $this->extractFromDocx($filePath),
            'txt', 'text', 'rtf', 'md' => @file_get_contents($filePath) ?: '',
            default => @file_get_contents($filePath) ?: '',
        };
    }

    protected function extractFromPdf(string $filePath): string
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();

            if (! empty(trim($text))) {
                return $text;
            }
        } catch (Throwable) {
            // Fallback to stream extraction below
        }

        $content = @file_get_contents($filePath) ?: '';
        $chunks = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $streams)) {
            foreach ($streams[1] as $rawStream) {
                $decoded = @gzuncompress($rawStream) ?: (@gzinflate($rawStream) ?: $rawStream);
                if (preg_match_all('/\((.*?)\)\s*Tj/s', $decoded, $tj)) {
                    $chunks[] = implode(' ', $tj[1]);
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $tjArr)) {
                    foreach ($tjArr[1] as $arrItem) {
                        if (preg_match_all('/\((.*?)\)/s', $arrItem, $sub)) {
                            $chunks[] = implode('', $sub[1]);
                        }
                    }
                }
            }
        }

        if (! empty($chunks)) {
            return implode("\n", $chunks);
        }

        if (preg_match_all('/\((.*?)\)\s*Tj/s', $content, $matches)) {
            return implode(' ', $matches[1]);
        }

        return '';
    }

    protected function extractFromDocx(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml) {
                // Preserve paragraph and row breaks
                $xml = str_replace(['</w:p>', '</w:tr>'], "\n", $xml);

                return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return '';
    }

    /**
     * Analyze extracted resume text and convert it to structured profile fields.
     */
    public function extractProfileData(string $text, string $filename = ''): array
    {
        $cleanText = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
        $cleanText = (string) preg_replace('/[ \t]+/', ' ', $cleanText);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $cleanText))));

        $email = $this->extractEmail($cleanText);
        $phone = $this->extractPhone($cleanText);
        $nameParts = $this->extractName($lines, $email);
        $location = $this->extractLocation($cleanText, $lines);
        $headline = $this->extractHeadline($lines, $cleanText);
        $bio = $this->extractBio($lines, $cleanText);
        $skills = $this->extractSkills($cleanText);
        $education = $this->extractEducation($lines, $cleanText);
        $experiences = $this->extractExperiences($lines, $cleanText);
        $trainings = $this->extractTrainings($lines, $cleanText);
        $certifications = $this->extractCertifications($lines, $cleanText);
        $achievements = $this->extractAchievements($lines, $cleanText);
        $languages = $this->extractLanguages($cleanText);
        $accommodations = $this->extractAccommodations($cleanText);

        return [
            'filename' => $filename,
            'first_name' => $nameParts['first_name'] ?? '',
            'middle_name' => $nameParts['middle_name'] ?? '',
            'last_name' => $nameParts['last_name'] ?? '',
            'full_name' => $nameParts['full_name'] ?? '',
            'email' => $email,
            'phone' => $phone,
            'address' => $location['address'] ?? '',
            'country' => $location['country'] ?? 'Philippines',
            'province' => $location['province'] ?? '',
            'city' => $location['city'] ?? '',
            'barangay' => $location['barangay'] ?? '',
            'location_city_id' => $location['location_city_id'] ?? null,
            'location_barangay_id' => $location['location_barangay_id'] ?? null,
            'zip_code' => $location['zip_code'] ?? '',
            'headline' => $headline,
            'bio' => $bio,
            'skills' => $skills,
            'highest_education' => $education['highest_education'] ?? 'Tertiary (College / University)',
            'institution_name' => $education['institution_name'] ?? '',
            'year_graduated' => $education['year_graduated'] ?? '',
            'degree' => $education['degree'] ?? '',
            'experiences' => $experiences,
            'trainings' => $trainings,
            'certifications' => $certifications,
            'achievements' => $achievements,
            'spoken_languages' => $languages,
            'suggested_accommodations' => $accommodations,
            'raw_text_length' => strlen($cleanText),
        ];
    }

    /**
     * Auto-populate a CandidateProfile directly from an uploaded résumé file when Standard Typing was skipped (REV-11).
     */
    public function populateCandidateProfileFromFile(
        CandidateProfile $profile,
        string|UploadedFile $file,
        ?string $originalFilename = null,
        bool $onlyFillEmpty = true
    ): array {
        $parsed = $this->parse($file, $originalFilename);

        $updates = [];
        if (! empty($parsed['headline']) && (! $onlyFillEmpty || empty(trim((string) $profile->headline)))) {
            $updates['headline'] = $parsed['headline'];
        }
        if (! empty($parsed['bio']) && (! $onlyFillEmpty || empty(trim((string) $profile->bio)))) {
            $updates['bio'] = $parsed['bio'];
        }
        if (! empty($parsed['phone']) && (! $onlyFillEmpty || empty(trim((string) $profile->phone)))) {
            $updates['phone'] = $parsed['phone'];
        }
        if (! empty($parsed['city']) && (! $onlyFillEmpty || empty(trim((string) $profile->city)))) {
            $updates['city'] = $parsed['city'];
            $updates['location_city_id'] = $parsed['location_city_id'];
            if (! empty($parsed['location_city_id'])) {
                $cityRec = LocationCity::find($parsed['location_city_id']);
                if ($cityRec?->province_name) {
                    $updates['province'] = $cityRec->province_name;
                }
            }
        }
        if (! empty($parsed['barangay']) && (! $onlyFillEmpty || empty(trim((string) $profile->barangay)))) {
            $updates['barangay'] = $parsed['barangay'];
            $updates['location_barangay_id'] = $parsed['location_barangay_id'];
        }
        if (! empty($parsed['zip_code']) && (! $onlyFillEmpty || empty(trim((string) $profile->zip_code)))) {
            $updates['zip_code'] = $parsed['zip_code'];
        }
        if (! empty($parsed['highest_education']) && (! $onlyFillEmpty || empty(trim((string) $profile->highest_education)))) {
            $updates['highest_education'] = $parsed['highest_education'];
        }
        if (! empty($parsed['skills'])) {
            $existingSkills = is_array($profile->skills) ? array_filter($profile->skills) : [];
            if (! $onlyFillEmpty || empty($existingSkills)) {
                $updates['skills'] = array_values(array_unique(array_merge($existingSkills, $parsed['skills'])));
            }
        }
        if (! empty($parsed['spoken_languages'])) {
            $existingLangs = is_array($profile->spoken_languages) ? array_filter($profile->spoken_languages) : [];
            if (! $onlyFillEmpty || empty($existingLangs)) {
                $updates['spoken_languages'] = array_values(array_unique(array_merge($existingLangs, $parsed['spoken_languages'])));
            }
        }

        if (! empty($updates)) {
            $profile->update($updates);
        }

        if (! empty($parsed['institution_name']) && (! $onlyFillEmpty || $profile->education()->count() === 0)) {
            $gradYear = ! empty($parsed['year_graduated']) && is_numeric($parsed['year_graduated'])
                ? (int) $parsed['year_graduated']
                : null;
            CandidateEducation::create([
                'candidate_profile_id' => $profile->id,
                'institution_name' => $parsed['institution_name'],
                'degree' => $parsed['degree'] ?: ($parsed['highest_education'] ?? 'Educational Attainment'),
                'field_of_study' => $parsed['degree'] ?: ($parsed['highest_education'] ?? ''),
                'start_date' => $gradYear ? Carbon::createFromDate(max(1970, $gradYear - 4), 1, 1) : null,
                'end_date' => $gradYear ? Carbon::createFromDate(max(1970, $gradYear), 1, 1) : null,
                'is_current' => false,
            ]);
        }

        if (! empty($parsed['experiences']) && (! $onlyFillEmpty || $profile->workExperiences()->count() === 0)) {
            foreach ($parsed['experiences'] as $exp) {
                $startYear = ! empty($exp['start_year']) && is_numeric($exp['start_year']) ? (int) $exp['start_year'] : (int) date('Y');
                $startMonth = ! empty($exp['start_month']) && (int) $exp['start_month'] >= 1 && (int) $exp['start_month'] <= 12 ? (int) $exp['start_month'] : 1;
                $isCurrent = ! empty($exp['is_current']);
                $endYear = ! $isCurrent && ! empty($exp['end_year']) && is_numeric($exp['end_year']) ? (int) $exp['end_year'] : null;
                $endMonth = ! $isCurrent && ! empty($exp['end_month']) && (int) $exp['end_month'] >= 1 && (int) $exp['end_month'] <= 12 ? (int) $exp['end_month'] : 1;

                CandidateWorkExperience::create([
                    'candidate_profile_id' => $profile->id,
                    'job_title' => $exp['job_title'] ?: 'Professional Role',
                    'company_name' => $exp['company_name'] ?: 'Employer',
                    'location' => $exp['location'] ?? ($profile->city ?: 'Philippines'),
                    'start_date' => Carbon::createFromDate(max(1970, $startYear), $startMonth, 1),
                    'end_date' => $endYear ? Carbon::createFromDate(max(1970, $endYear), $endMonth, 1) : null,
                    'is_current' => $isCurrent,
                    'description' => $exp['description'] ?? null,
                ]);
            }
        }

        if (! empty($parsed['trainings']) && (! $onlyFillEmpty || $profile->trainings()->count() === 0)) {
            foreach ($parsed['trainings'] as $tr) {
                CandidateTraining::create([
                    'candidate_profile_id' => $profile->id,
                    'title' => $tr['title'],
                    'organizer' => $tr['organizer'] ?: null,
                    'year_completed' => $tr['year_completed'] ?: null,
                    'description' => $tr['description'] ?: null,
                ]);
            }
        }

        if (! empty($parsed['certifications']) && (! $onlyFillEmpty || $profile->certifications()->where('category', '!=', 'education_diploma')->count() === 0)) {
            foreach ($parsed['certifications'] as $cert) {
                $certYear = ! empty($cert['year_obtained']) && is_numeric($cert['year_obtained']) ? (int) $cert['year_obtained'] : (int) date('Y');
                CandidateCertification::create([
                    'candidate_profile_id' => $profile->id,
                    'category' => 'certification',
                    'name' => $cert['name'],
                    'issuing_organization' => $cert['issuing_organization'] ?: 'Certifying Authority',
                    'year_obtained' => $cert['year_obtained'] ?: null,
                    'issued_at' => Carbon::createFromDate(max(1970, $certYear), 1, 1),
                    'credential_id' => $cert['credential_id'] ?: null,
                ]);
            }
        }

        if (! empty($parsed['achievements']) && Schema::hasTable('candidate_achievements') && (! $onlyFillEmpty || $profile->achievements()->count() === 0)) {
            foreach ($parsed['achievements'] as $ach) {
                CandidateAchievement::create([
                    'candidate_profile_id' => $profile->id,
                    'title' => $ach['title'],
                    'issuer' => $ach['issuer'] ?: null,
                    'category' => $ach['category'] ?? CandidateAchievement::CATEGORY_COMPETITION,
                    'year_achieved' => $ach['year_achieved'] ?: null,
                    'description' => $ach['description'] ?: null,
                ]);
            }
        }

        if (! empty($parsed['suggested_accommodations']) && (! $onlyFillEmpty || $profile->accessibilityNeeds()->count() === 0)) {
            foreach ($parsed['suggested_accommodations'] as $accId) {
                AccessibilityNeed::firstOrCreate(
                    [
                        'candidate_profile_id' => $profile->id,
                        'accommodation_id' => (int) $accId,
                    ],
                    [
                        'is_required' => true,
                        'visible_to_employers' => true,
                    ]
                );
            }
        }

        return $parsed;
    }

    protected function extractEmail(string $text): string
    {
        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $text, $matches)) {
            return trim($matches[0]);
        }

        return '';
    }

    protected function extractPhone(string $text): string
    {
        if (preg_match('/(?:\+?63|0)[\s.-]?(?:9[\d\s.-]{7,14}\d)/', $text, $matches)) {
            $digits = preg_replace('/\D/', '', $matches[0]);
            if (str_starts_with($digits, '63')) {
                $digits = substr($digits, 2);
            } elseif (str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            if (strlen($digits) === 10) {
                return '+63 ' . substr($digits, 0, 3) . ' ' . substr($digits, 3, 3) . ' ' . substr($digits, 6, 4);
            }

            return trim($matches[0]);
        }

        return '';
    }

    protected function extractName(array $lines, string $email): array
    {
        $ignoreWords = ['resume', 'curriculum', 'vitae', 'cv', 'profile', 'summary', 'contact', 'education', 'skills', 'experience', 'email', 'phone'];

        foreach (array_slice($lines, 0, 8) as $line) {
            $line = trim($line);
            if (empty($line) || strlen($line) > 50) {
                continue;
            }
            if (str_contains($line, '@') || preg_match('/\d{4}/', $line)) {
                continue;
            }
            if (in_array(strtolower($line), $ignoreWords, true)) {
                continue;
            }

            // Looks like a name (2 to 4 capitalized words)
            $words = preg_split('/\s+/', $line);
            if (count($words) >= 2 && count($words) <= 4) {
                $allAlpha = true;
                foreach ($words as $w) {
                    if (! preg_match('/^[A-Z][a-zA-Z\.\'-]*$/', $w)) {
                        $allAlpha = false;
                        break;
                    }
                }
                if ($allAlpha) {
                    if (count($words) === 2) {
                        $firstName = $words[0];
                        $middleName = '';
                        $lastName = $words[1];
                    } elseif (count($words) === 3) {
                        if (strlen($words[1]) <= 2 || str_ends_with($words[1], '.')) {
                            $firstName = $words[0];
                            $middleName = rtrim($words[1], '.');
                            $lastName = $words[2];
                        } else {
                            $firstName = $words[0] . ' ' . $words[1];
                            $middleName = '';
                            $lastName = $words[2];
                        }
                    } else {
                        $firstName = $words[0] . ' ' . $words[1];
                        $middleName = $words[2];
                        $lastName = $words[3];
                    }

                    return [
                        'first_name' => $firstName,
                        'middle_name' => $middleName,
                        'last_name' => $lastName,
                        'full_name' => $line,
                    ];
                }
            }
        }

        // Fallback from email prefix if clean
        if ($email) {
            $prefix = explode('@', $email)[0];
            $parts = preg_split('/[\._-]/', $prefix);
            if (count($parts) >= 2) {
                return [
                    'first_name' => ucfirst($parts[0]),
                    'middle_name' => '',
                    'last_name' => ucfirst(end($parts)),
                    'full_name' => ucfirst($parts[0]).' '.ucfirst(end($parts)),
                ];
            }
        }

        return ['first_name' => '', 'middle_name' => '', 'last_name' => '', 'full_name' => ''];
    }

    protected function extractLocation(string $text, array $lines = []): array
    {
        $result = [
            'address' => '',
            'country' => 'Philippines',
            'province' => '',
            'city' => '',
            'barangay' => '',
            'location_city_id' => null,
            'location_barangay_id' => null,
            'zip_code' => '',
        ];

        if (preg_match('/(?:address|residence|location)\s*:\s*([^\n]+)/i', $text, $addrMatch)) {
            $result['address'] = trim($addrMatch[1]);
        } else {
            foreach (array_slice($lines, 0, 10) as $line) {
                if (preg_match('/\b(purok|st\.|street|ave\.|avenue|road|rd\.|subd\.|subdivision|village|blk|block|lot)\b/i', $line)) {
                    $result['address'] = trim($line);
                    break;
                }
            }
        }

        // Search through known Philippine Cities
        $cities = LocationCity::query()->select(['id', 'name', 'province_name', 'zip_code'])->get();
        foreach ($cities as $c) {
            if (stripos($text, $c->name) !== false) {
                $result['city'] = $c->name;
                $result['province'] = $c->province_name ?: '';
                $result['location_city_id'] = $c->id;
                $result['zip_code'] = $c->zip_code ?: '';

                // Search for barangays belonging to this city
                $barangays = LocationBarangay::where('location_city_id', $c->id)->select(['id', 'name'])->get();
                foreach ($barangays as $b) {
                    if (stripos($text, $b->name) !== false) {
                        $result['barangay'] = $b->name;
                        $result['location_barangay_id'] = $b->id;
                        break;
                    }
                }
                break;
            }
        }

        // Common defaults if not found in db
        if (empty($result['city'])) {
            $commonCities = ['Zamboanga City', 'Quezon City', 'Manila', 'Cebu City', 'Davao City', 'Makati City', 'Taguig', 'Pasig', 'Iloilo City', 'Cagayan de Oro', 'Baguio City'];
            foreach ($commonCities as $cityName) {
                if (stripos($text, $cityName) !== false) {
                    $result['city'] = $cityName;
                    break;
                }
            }
        }

        return $result;
    }

    protected function extractHeadline(array $lines, string $text): string
    {
        $commonHeadlines = [
            'Software Engineer',
            'Frontend Developer',
            'Backend Developer',
            'Full Stack Developer',
            'Web Developer',
            'Accessibility Tester',
            'Accessibility Specialist',
            'Customer Support Specialist',
            'Customer Service Representative',
            'Data Entry Specialist',
            'Data Entry Clerk',
            'Virtual Assistant',
            'FSL Interpreter',
            'Quality Assurance Tester',
            'QA Engineer',
            'Administrative Assistant',
            'IT Support Specialist',
        ];

        foreach ($commonHeadlines as $h) {
            if (stripos($text, $h) !== false) {
                // If headline is followed by specialization in text, capture up to 80 chars
                if (preg_match('/'.preg_quote($h, '/').'[^\n,\.]+/i', $text, $m)) {
                    $val = trim($m[0]);
                    if (strlen($val) <= 90) {
                        return $val;
                    }
                }

                return $h;
            }
        }

        // Look at lines 2 to 5 for a concise title
        foreach (array_slice($lines, 1, 4) as $line) {
            if (strlen($line) >= 8 && strlen($line) <= 70 && ! str_contains($line, '@') && ! preg_match('/\d{5}/', $line)) {
                return $line;
            }
        }

        return 'PWD-E Candidate Professional';
    }

    protected function extractBio(array $lines, string $text): string
    {
        $summaryHeaders = ['summary', 'professional summary', 'career objective', 'about me', 'profile', 'executive summary'];
        $foundSection = false;
        $bioLines = [];

        foreach ($lines as $line) {
            $clean = strtolower(trim($line, " \t\n\r\0\x0B:"));
            if (in_array($clean, $summaryHeaders, true)) {
                $foundSection = true;
                continue;
            }

            if ($foundSection) {
                // Stop at next major section
                if (preg_match('/^(experience|work experience|education|skills|trainings|seminars|certifications|licenses|projects|awards)/i', $line)) {
                    break;
                }
                if (! empty($line)) {
                    $bioLines[] = $line;
                    if (count($bioLines) >= 4) {
                        break;
                    }
                }
            }
        }

        if (! empty($bioLines)) {
            return implode(' ', $bioLines);
        }

        // Fallback: look for a descriptive paragraph in the first 15 lines
        foreach (array_slice($lines, 2, 10) as $line) {
            if (strlen($line) > 60 && ! str_contains($line, '@') && ! str_contains($line, 'http')) {
                return $line;
            }
        }

        return '';
    }

    protected function extractSkills(string $text): array
    {
        $detected = [];

        // 1. Check database SkillOptions
        $catalogSkills = SkillOption::pluck('name')->toArray();
        if (empty($catalogSkills)) {
            $catalogSkills = [
                'Data Entry', 'Customer Service', 'Administrative Support', 'Cleaning',
                'Packaging & Sorting', 'Bookkeeping', 'QA Testing', 'Office Tools',
                'Record Keeping', 'Communication', 'Teamwork', 'Inventory Management',
            ];
        }

        // Expanded technology and workplace skills
        $additionalSkills = [
            'HTML', 'CSS', 'JavaScript', 'React', 'PHP', 'Laravel', 'Python', 'Java',
            'SQL', 'Excel', 'Word', 'PowerPoint', 'Google Docs', 'Google Sheets',
            'WCAG', 'Screen Readers', 'Assistive Technology', 'Filipino Sign Language', 'FSL',
            'Chat Support', 'Technical Writing', 'Graphic Design', 'Troubleshooting',
        ];

        $allSkills = array_unique(array_merge($catalogSkills, $additionalSkills));

        foreach ($allSkills as $skill) {
            // Match whole word
            if (preg_match('/\b' . preg_quote($skill, '/') . '\b/i', $text)) {
                $detected[] = $skill;
            }
        }

        // Also parse comma-separated lists under "Skills" header
        if (preg_match('/(?:skills|technical skills|key competencies)[:\s]+([^\n]+(?:\n[^\n]+)?)/i', $text, $matches)) {
            $rawList = $matches[1];
            $items = preg_split('/[,•|·\n\t]+/', $rawList);
            foreach ($items as $item) {
                $clean = trim($item);
                if (strlen($clean) >= 2 && strlen($clean) <= 30 && ! in_array(strtolower($clean), ['and', 'etc', 'skills', 'experience'], true)) {
                    $detected[] = ucwords(strtolower($clean));
                }
            }
        }

        return array_values(array_unique($detected));
    }

    protected function extractEducation(array $lines, string $text): array
    {
        $result = [
            'highest_education' => 'Tertiary (College / University)',
            'institution_name' => '',
            'year_graduated' => '',
            'degree' => '',
        ];

        // Detect education level
        if (stripos($text, 'college') !== false || stripos($text, 'university') !== false || stripos($text, 'bachelor') !== false || stripos($text, 'bs ') !== false) {
            $result['highest_education'] = 'Tertiary (College / University)';
        } elseif (stripos($text, 'vocational') !== false || stripos($text, 'tesda') !== false || stripos($text, 'technical certification') !== false) {
            $result['highest_education'] = 'Vocational / Technical Certification';
        } elseif (stripos($text, 'high school') !== false || stripos($text, 'secondary') !== false) {
            $result['highest_education'] = 'Secondary (High School)';
        }

        // Detect known universities
        $knownInstitutions = [
            'Western Mindanao State University',
            'University of the Philippines',
            'Ateneo de Manila University',
            'De La Salle University',
            'University of Santo Tomas',
            'Polytechnic University of the Philippines',
            'Zamboanga Peninsula Polytechnic State University',
            'Ateneo de Zamboanga University',
            'Universidad de Zamboanga',
        ];

        foreach ($knownInstitutions as $inst) {
            if (stripos($text, $inst) !== false) {
                $result['institution_name'] = $inst;
                break;
            }
        }

        // If not found, look for pattern "X University" or "X College"
        if (empty($result['institution_name'])) {
            if (preg_match('/([A-Z][a-zA-Z\s]+(?:University|College|Institute|Academy|School))/i', $text, $m)) {
                $result['institution_name'] = trim($m[1]);
            }
        }

        // Graduation Year (prefer end year in ranges like 2020-2024, or Class of 2025)
        if (preg_match('/\b(?:19\d{2}|20\d{2})\s*(?:–|-|to)\s*(19\d{2}|20\d{2})\b/i', $text, $rangeMatch)) {
            $result['year_graduated'] = $rangeMatch[1];
        } elseif (preg_match('/(?:graduated|class of|batch)\s*:?\s*(19\d{2}|20\d{2})\b/i', $text, $gradMatch)) {
            $result['year_graduated'] = $gradMatch[1];
        } elseif (preg_match('/\b(199\d|20[0-3]\d)\b/', $text, $m)) {
            $result['year_graduated'] = $m[1];
        }

        // Degree (e.g. BS Information Technology, BS Computer Science, AB, Diploma)
        if (preg_match('/((?:Bachelor|Master|Associate|Diploma)\s+(?:of|in)\s+[^\n,]+|(?:BS|AB|BA|BSIT|BSCS|BSBA|BSED|BEED)\s*[^\n,]*)/i', $text, $m)) {
            $result['degree'] = trim($m[1]);
        }

        return $result;
    }

    protected function parseMonthNumber(?string $token): string
    {
        $clean = strtolower(trim((string) $token, " \t./-"));
        if ($clean === '') {
            return '';
        }
        if (is_numeric($clean) && (int) $clean >= 1 && (int) $clean <= 12) {
            return str_pad((string) (int) $clean, 2, '0', STR_PAD_LEFT);
        }

        $map = [
            'jan' => '01', 'january' => '01',
            'feb' => '02', 'february' => '02',
            'mar' => '03', 'march' => '03',
            'apr' => '04', 'april' => '04',
            'may' => '05',
            'jun' => '06', 'june' => '06',
            'jul' => '07', 'july' => '07',
            'aug' => '08', 'august' => '08',
            'sep' => '09', 'sept' => '09', 'september' => '09',
            'oct' => '10', 'october' => '10',
            'nov' => '11', 'november' => '11',
            'dec' => '12', 'december' => '12',
        ];

        return $map[$clean] ?? '';
    }

    protected function extractExperiences(array $lines, string $text): array
    {
        $experiences = [];

        // 1. Single-line pattern: Job Title at/-/,/| Company (Jan 2022 - Present or 02/2026 - 06/2026)
        $expPattern = '/^[\s•\-]*([A-Z][a-zA-Z0-9\s\/&\-]{2,55}?)\s+(?:at|@|\||–|—|-|,)\s+([A-Z0-9][a-zA-Z0-9\s\.\'&,\-]{1,55}?)\s*[\(\[\|,]?\s*(?:([A-Za-z]{3,9}|\d{1,2})[\s\/.-]+)?(\d{4})\s*(?:–|—|-|to)\s*(?:([A-Za-z]{3,9}|\d{1,2})[\s\/.-]+)?(Present|Current|\d{4})[\)\]]?/im';

        if (preg_match_all($expPattern, $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $titleCandidate = trim($m[1]);
                if (preg_match('/^(bachelor|master|associate|college|university|high school|education|skills|trainings|certifications)$/i', $titleCandidate)) {
                    continue;
                }
                $isPresent = in_array(strtolower($m[6]), ['present', 'current'], true);

                // Look for description line(s) right after the matched header line
                $descLines = [];
                $pos = strpos($text, $m[0]);
                if ($pos !== false) {
                    $after = substr($text, $pos + strlen($m[0]), 450);
                    foreach (explode("\n", $after) as $dLine) {
                        $trimmedD = trim($dLine);
                        if ($trimmedD === '') {
                            if (! empty($descLines)) {
                                break;
                            }
                            continue;
                        }
                        if (preg_match('/^(education|skills|trainings|seminars|certifications|licenses|accommodations|references)\b/i', $trimmedD)
                            || preg_match('/\b\d{4}\s*(?:–|—|-|to)\s*(?:Present|Current|\d{4})\b/i', $trimmedD)) {
                            break;
                        }
                        $descLines[] = ltrim($trimmedD, "-•*●▪ \t");
                        if (count($descLines) >= 3) {
                            break;
                        }
                    }
                }

                $experiences[] = [
                    'job_title' => $titleCandidate,
                    'company_name' => trim($m[2]),
                    'location' => 'Philippines',
                    'start_month' => $this->parseMonthNumber($m[3] ?? ''),
                    'start_year' => $m[4],
                    'end_month' => $isPresent ? '' : $this->parseMonthNumber($m[5] ?? ''),
                    'end_year' => $isPresent ? '' : $m[6],
                    'is_current' => $isPresent,
                    'is_present' => $isPresent,
                    'description' => ! empty($descLines) ? implode(' ', $descLines) : '',
                ];
            }
        }

        // 2. Multi-line block parser under Experience section header
        if (empty($experiences)) {
            $inExp = false;
            $activeEntry = null;
            $pendingHeaders = [];

            foreach ($lines as $line) {
                $clean = strtolower(trim($line, " \t\n\r\0\x0B:"));
                if (in_array($clean, ['experience', 'work experience', 'employment history', 'professional experience', 'relevant experience', 'internship experience'], true)) {
                    $inExp = true;
                    continue;
                }

                if ($inExp) {
                    if (preg_match('/^(education|educational background|skills|technical skills|trainings|seminars|workshops|certifications|licenses|eligibility|projects|awards|references|accommodations)\b/i', $clean)) {
                        break;
                    }

                    if (preg_match('/(?:([A-Za-z]{3,9}|\d{1,2})[\s\/.-]+)?(\d{4})\s*(?:–|—|-|to)\s*(?:([A-Za-z]{3,9}|\d{1,2})[\s\/.-]+)?(Present|Current|\d{4})/i', $line, $ym)) {
                        if ($activeEntry !== null) {
                            $experiences[] = $activeEntry;
                        }

                        $startMonth = $this->parseMonthNumber($ym[1] ?? '');
                        $startYear = $ym[2];
                        $isPresent = in_array(strtolower($ym[4]), ['present', 'current'], true);
                        $endMonth = $isPresent ? '' : $this->parseMonthNumber($ym[3] ?? '');
                        $endYear = $isPresent ? '' : $ym[4];

                        $inlineRemainder = trim((string) str_replace($ym[0], '', $line), " \t()[]|,-–—");
                        if ($inlineRemainder !== '') {
                            $parts = preg_split('/\s+(?:at|@|\||–|—|-|,)\s+/i', $inlineRemainder, 2);
                            foreach ($parts as $pt) {
                                if (trim($pt) !== '') {
                                    $pendingHeaders[] = trim($pt);
                                }
                            }
                        }

                        $activeEntry = [
                            'job_title' => $pendingHeaders[0] ?? 'Professional Role',
                            'company_name' => $pendingHeaders[1] ?? '',
                            'location' => 'Philippines',
                            'start_month' => $startMonth,
                            'start_year' => $startYear,
                            'end_month' => $endMonth,
                            'end_year' => $endYear,
                            'is_current' => $isPresent,
                            'is_present' => $isPresent,
                            'description' => '',
                        ];
                        $pendingHeaders = [];
                    } elseif (preg_match('/^\s*[-•*●▪]/', $line)) {
                        $bullet = trim(ltrim($line, "-•*●▪ \t"));
                        if ($activeEntry !== null && $bullet !== '') {
                            $activeEntry['description'] = trim($activeEntry['description'].' '.$bullet);
                        }
                    } elseif (strlen($line) <= 70) {
                        if ($activeEntry !== null && $activeEntry['company_name'] === '' && empty($pendingHeaders)) {
                            $activeEntry['company_name'] = $line;
                        } else {
                            $pendingHeaders[] = $line;
                        }
                    } elseif ($activeEntry !== null) {
                        $activeEntry['description'] = trim($activeEntry['description'].' '.$line);
                    }
                }
            }

            if ($activeEntry !== null) {
                $experiences[] = $activeEntry;
            }
        }

        return $experiences;
    }

    /**
     * Extract Trainings, Seminars & Workshops from résumé text (REV-13).
     *
     * @return array<int, array{title: string, organizer: string, year_completed: string, description: string}>
     */
    protected function extractTrainings(array $lines, string $text): array
    {
        $trainings = [];
        $inSection = false;
        $headers = [
            'trainings', 'trainings & seminars', 'trainings and seminars',
            'seminars', 'seminars & trainings', 'seminars and trainings',
            'seminars & workshops', 'workshops', 'professional development',
        ];

        foreach ($lines as $line) {
            $cleanHeader = strtolower(trim($line, " \t\n\r\0\x0B:"));
            if (in_array($cleanHeader, $headers, true) || preg_match('/^(trainings?|seminars?|workshops?)(\s*(?:&|and|\/)\s*(?:seminars?|trainings?|workshops?|attended))*\s*(?:attended)?$/i', $cleanHeader)) {
                $inSection = true;
                continue;
            }

            if ($inSection) {
                if (preg_match('/^(education|experience|work experience|skills|certifications|licenses|eligibility|projects|awards|achievements|honors|competitions|hackathons|references|accommodations)/i', $line)) {
                    break;
                }

                $entry = trim(ltrim($line, "-•* \t"));
                if ($entry === '' || strlen($entry) < 4) {
                    continue;
                }

                $year = '';
                if (preg_match('/\b(19\d{2}|20\d{2})\b/', $entry, $ym)) {
                    $year = $ym[1];
                }

                $cleaned = trim((string) preg_replace('/[\(\[]?\b(19\d{2}|20\d{2})\b[\)\]]?/', '', $entry), " \t-–,");
                $parts = preg_split('/\s+(?:–|—|-|\||by|at)\s+/i', $cleaned, 2);

                $trainings[] = [
                    'title' => trim($parts[0] ?? $cleaned),
                    'organizer' => trim($parts[1] ?? ''),
                    'year_completed' => $year,
                    'description' => '',
                ];
            }
        }

        return array_slice($trainings, 0, 10);
    }

    /**
     * Extract Certifications, TESDA NC credentials & Civil Service / PRC eligibility (REV-13).
     *
     * @return array<int, array{name: string, issuing_organization: string, year_obtained: string, credential_id: string}>
     */
    protected function extractCertifications(array $lines, string $text): array
    {
        $certs = [];
        $seen = [];

        // 1. Detect explicit TESDA NC / Civil Service / PRC lines anywhere in text
        if (preg_match_all('/([^\n•\-]*\b(?:NC\s*(?:I|II|III|IV)|TESDA\s+[A-Za-z0-9\s]+|Civil Service\s+(?:Professional|Sub-?Professional)|PRC\s+Licensed?[A-Za-z\s]*)[^\n]*)/i', $text, $matches)) {
            foreach ($matches[1] as $raw) {
                $entry = trim(ltrim($raw, "-•* \t"));
                $year = '';
                if (preg_match('/\b(19\d{2}|20\d{2})\b/', $entry, $ym)) {
                    $year = $ym[1];
                }
                $cleaned = trim((string) preg_replace('/[\(\[]?\b(19\d{2}|20\d{2})\b[\)\]]?/', '', $entry), " \t-–,");
                $org = stripos($cleaned, 'TESDA') !== false || preg_match('/\bNC\s*(I|II|III|IV)\b/i', $cleaned)
                    ? 'TESDA'
                    : (stripos($cleaned, 'Civil Service') !== false ? 'Civil Service Commission' : (stripos($cleaned, 'PRC') !== false ? 'PRC' : 'Certifying Body'));

                $key = strtolower($cleaned);
                if ($cleaned !== '' && ! isset($seen[$key])) {
                    $seen[$key] = true;
                    $certs[] = [
                        'name' => $cleaned,
                        'issuing_organization' => $org,
                        'year_obtained' => $year,
                        'credential_id' => '',
                    ];
                }
            }
        }

        // 2. Parse under Certifications / Licenses / Eligibility section header
        $inSection = false;
        $headers = ['certifications', 'licenses & certifications', 'licenses and certifications', 'certifications & eligibility', 'eligibility'];

        foreach ($lines as $line) {
            $cleanHeader = strtolower(trim($line, " \t\n\r\0\x0B:"));
            if (in_array($cleanHeader, $headers, true) || preg_match('/^(certifications?|licenses?|eligibility|tesda\s*certifications?)(\s*(?:&|and|\/)\s*(?:certifications?|licenses?|eligibility))*$/i', $cleanHeader)) {
                $inSection = true;
                continue;
            }

            if ($inSection) {
                if (preg_match('/^(education|experience|work experience|skills|trainings|seminars|projects|awards|achievements|honors|competitions|hackathons|references|accommodations)/i', $line)) {
                    break;
                }

                $entry = trim(ltrim($line, "-•* \t"));
                if ($entry === '' || strlen($entry) < 4) {
                    continue;
                }

                $year = '';
                if (preg_match('/\b(19\d{2}|20\d{2})\b/', $entry, $ym)) {
                    $year = $ym[1];
                }

                $cleaned = trim((string) preg_replace('/[\(\[]?\b(19\d{2}|20\d{2})\b[\)\]]?/', '', $entry), " \t-–,");
                $parts = preg_split('/\s+(?:–|—|-|\||issued by|by)\s+/i', $cleaned, 2);
                $name = trim($parts[0] ?? $cleaned);
                $key = strtolower($name);

                if ($name !== '' && ! isset($seen[$key])) {
                    $seen[$key] = true;
                    $certs[] = [
                        'name' => $name,
                        'issuing_organization' => trim($parts[1] ?? 'Certifying Authority'),
                        'year_obtained' => $year,
                        'credential_id' => '',
                    ];
                }
            }
        }

        return array_slice($certs, 0, 10);
    }

    /**
     * Extract Achievements, Hackathons, CTFs, Competitions & Academic/Industry Awards.
     *
     * @return array<int, array{title: string, issuer: string, category: string, year_achieved: string, description: string}>
     */
    protected function extractAchievements(array $lines, string $text): array
    {
        $achievements = [];
        $seen = [];

        $classifyCategory = static function (string $value): string {
            if (preg_match('/\b(hackathon|ctf|capture the flag|competition|contest|olympiad|icpc|kaggle|datathon|1st place|2nd place|3rd place|first place|champion|finalist|runner-?up|medalist)\b/i', $value)) {
                return CandidateAchievement::CATEGORY_COMPETITION;
            }
            if (preg_match('/\b(cum laude|magna cum laude|summa cum laude|dean\'?s list|scholar|scholarship|valedictorian|salutatorian|best thesis|best capstone|academic)\b/i', $value)) {
                return CandidateAchievement::CATEGORY_ACADEMIC;
            }
            if (preg_match('/\b(open[\s-]?source|volunteer|community|civic|leadership)\b/i', $value)) {
                return CandidateAchievement::CATEGORY_COMMUNITY;
            }

            return CandidateAchievement::CATEGORY_PROFESSIONAL;
        };

        $parseEntry = static function (string $raw) use ($classifyCategory): ?array {
            $entry = trim(ltrim($raw, "-•* \t"));
            if ($entry === '' || strlen($entry) < 4) {
                return null;
            }

            $year = '';
            if (preg_match('/\b(19\d{2}|20\d{2})\b/', $entry, $ym)) {
                $year = $ym[1];
            }

            $cleaned = trim((string) preg_replace('/[\(\[]?\b(19\d{2}|20\d{2})\b[\)\]]?/', '', $entry), " \t-–,");
            $parts = preg_split('/\s+(?:–|—|-|\||at|by|organized by|hosted by)\s+/i', $cleaned, 2);
            $title = trim($parts[0] ?? $cleaned);
            if ($title === '') {
                return null;
            }

            return [
                'title' => $title,
                'issuer' => trim($parts[1] ?? ''),
                'category' => $classifyCategory($entry),
                'year_achieved' => $year,
                'description' => '',
            ];
        };

        // 1. Parse under Achievements / Awards / Hackathons / Competitions section header
        $inSection = false;
        $headers = [
            'achievements', 'achievements & awards', 'achievements and awards',
            'awards', 'awards & achievements', 'awards and achievements',
            'honors & awards', 'honors and awards', 'awards & recognitions',
            'competitions', 'competitions & awards', 'hackathons', 'hackathons & ctfs',
            'hackathons and competitions', 'distinctions', 'accomplishments',
        ];

        foreach ($lines as $line) {
            $cleanHeader = strtolower(trim($line, " \t\n\r\0\x0B:"));
            if (in_array($cleanHeader, $headers, true) || preg_match('/^(achievements?|awards?|honors?|competitions?|hackathons?|distinctions?)(\s*(?:&|and|\/|,)\s*(?:achievements?|awards?|honors?|competitions?|hackathons?|ctfs?|recognitions?))*$/i', $cleanHeader)) {
                $inSection = true;
                continue;
            }

            if ($inSection) {
                if (preg_match('/^(education|experience|work experience|skills|trainings|seminars|certifications|licenses|eligibility|projects|references|accommodations)/i', $line)) {
                    $inSection = false;
                    continue;
                }

                $parsedItem = $parseEntry($line);
                if ($parsedItem) {
                    $key = strtolower($parsedItem['title']);
                    if (! isset($seen[$key])) {
                        $seen[$key] = true;
                        $achievements[] = $parsedItem;
                    }
                }
            }
        }

        // 2. Also detect unmistakable Hackathon / CTF / Honor lines outside a dedicated header
        foreach ($lines as $line) {
            if (strlen($line) > 160) {
                continue;
            }
            if (preg_match('/\b(hackathon|capture the flag|\bctf\b|1st place|2nd place|3rd place|grand champion|runner-?up|finalist|cum laude|magna cum laude|summa cum laude|dean\'?s list|best thesis|best capstone)\b/i', $line)) {
                if (preg_match('/^(achievements?|awards?|honors?|competitions?|hackathons?)\s*:?$/i', trim($line))) {
                    continue;
                }
                $parsedItem = $parseEntry($line);
                if ($parsedItem) {
                    $key = strtolower($parsedItem['title']);
                    if (! isset($seen[$key])) {
                        $seen[$key] = true;
                        $achievements[] = $parsedItem;
                    }
                }
            }
        }

        return array_slice($achievements, 0, 12);
    }

    protected function extractLanguages(string $text): array
    {
        $languages = [];
        $candidates = ['English', 'Tagalog', 'Chavacano', 'Cebuano', 'FSL', 'Ilocano', 'Bicolano', 'Waray'];

        foreach ($candidates as $lang) {
            if (preg_match('/\b' . preg_quote($lang, '/') . '\b/i', $text)) {
                $languages[] = $lang;
            }
        }

        if (empty($languages)) {
            $languages = ['English', 'Tagalog'];
        }

        return array_values(array_unique($languages));
    }

    protected function extractAccommodations(string $text): array
    {
        $suggested = [];

        $mappings = [
            'Wheelchair Ramp Access' => ['wheelchair', 'ramp', 'step-free', 'elevator', 'mobility aid', 'paraplegia', 'cerebral palsy'],
            'Accessible Restroom' => ['accessible restroom', 'accessible toilet', 'grab bars', 'barrier-free restroom'],
            'Adjustable Workstation' => ['adjustable desk', 'ergonomic desk', 'height-adjustable', 'workstation'],
            'Screen Reader Compatibility' => ['screen reader', 'nvda', 'jaws', 'voiceover', 'talkback', 'blind', 'visual impairment'],
            'High-Contrast Displays' => ['high contrast', 'low vision', 'magnifier', 'visual clarity'],
            'Large Print Materials' => ['large print', 'large font', 'zoomed text'],
            'FSL Bilingual Staff' => ['fsl', 'filipino sign language', 'sign language', 'deaf', 'hard of hearing'],
            'Live Captions' => ['captions', 'subtitles', 'closed captions', 'captioned meetings'],
            'Visual Alerts' => ['visual alerts', 'flashing alerts', 'visual notifications'],
            'Quiet workspace' => ['quiet workspace', 'low sensory', 'noise-cancelling', 'adhd', 'autism'],
            'Flexible schedule' => ['flexible schedule', 'flexible hours', 'therapy visits', 'medical appointments'],
            'Remote work option' => ['remote work', 'work from home', 'hybrid schedule'],
        ];

        foreach ($mappings as $accName => $keywords) {
            foreach ($keywords as $kw) {
                if (stripos($text, $kw) !== false) {
                    $acc = Accommodation::where('name', $accName)->first();
                    if ($acc) {
                        $suggested[] = $acc->id;
                    }
                    break;
                }
            }
        }

        return array_values(array_unique($suggested));
    }
}
