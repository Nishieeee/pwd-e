<?php

namespace App\Services\Matching;

use App\Models\Accommodation;
use App\Models\CandidateAchievement;
use App\Models\CandidateProfile;
use App\Models\JobPosting;
use Illuminate\Support\Facades\Schema;

class ProfileMatchScorer implements MatchScorer
{
    private const TECH_ROLE_PATTERN = '/\b(software|developer|engineer|frontend|front-end|backend|back-end|full[\s-]?stack|web|mobile|qa|quality assurance|tester|cyber|security|infosec|pentest|soc|devops|cloud|data|machine learning|ai|python|javascript|typescript|php|laravel|react|java|c\+\+|golang|it\b|systems?|programmer|programming)\b/i';

    private const TECH_COMPETITION_PATTERN = '/\b(hackathon|ctf|capture the flag|icpc|codejam|codeforces|leetcode|kaggle|datathon|cybersecurity|bug bounty|coding competition|programming contest|olympiad|devfest|open[\s-]?source)\b/i';

    private const STOP_WORDS = [
        'with', 'from', 'that', 'this', 'have', 'will', 'your', 'team', 'work',
        'role', 'year', 'years', 'place', 'award', 'winner', 'first', 'second',
        'third', 'national', 'regional', 'annual', 'student', 'company', 'using',
    ];

    /**
     * Compute a match score between a candidate profile and a job posting.
     *
     * @return array{accessibility_score: float, skills_score: float, total_score: float}
     */
    public function score(int $candidateProfileId, int $jobPostingId): array
    {
        $relations = ['accessibilityNeeds', 'workExperiences', 'certifications'];
        if (Schema::hasTable('candidate_trainings')) {
            $relations[] = 'trainings';
        }
        if (Schema::hasTable('candidate_achievements')) {
            $relations[] = 'achievements';
        }

        $profile = CandidateProfile::with($relations)->find($candidateProfileId);
        $job = JobPosting::with('accommodations')->find($jobPostingId);

        if (! $profile || ! $job) {
            return [
                'accessibility_score' => 0.90,
                'skills_score' => 0.90,
                'total_score' => 0.90,
            ];
        }

        return $this->scoreModels($profile, $job);
    }

    /**
     * Compute match scores directly from loaded Eloquent models.
     *
     * @param  array<int, int|string>|null  $overrideAccommodationIds
     * @return array{accessibility_score: float, skills_score: float, total_score: float}
     */
    public function scoreModels(CandidateProfile $profile, JobPosting $job, ?array $overrideAccommodationIds = null): array
    {
        $jobAccs = $job->relationLoaded('accommodations') ? $job->accommodations : $job->accommodations()->get();

        $needIds = $overrideAccommodationIds !== null && count($overrideAccommodationIds) > 0
            ? array_values(array_map('intval', $overrideAccommodationIds))
            : ($profile->relationLoaded('accessibilityNeeds')
                ? $profile->accessibilityNeeds->pluck('accommodation_id')->map(fn ($id) => (int) $id)->all()
                : $profile->accessibilityNeeds()->pluck('accommodation_id')->map(fn ($id) => (int) $id)->all());

        $accessibilityScore = self::evaluateAccessibilityScore($needIds, $jobAccs->all(), $job->work_arrangement ?? null);

        $experiences = $profile->relationLoaded('workExperiences')
            ? $profile->workExperiences
            : $profile->workExperiences()->get();
        $trainings = Schema::hasTable('candidate_trainings')
            ? ($profile->relationLoaded('trainings') ? $profile->trainings : $profile->trainings()->get())
            : collect();
        $certs = $profile->relationLoaded('certifications')
            ? $profile->certifications
            : $profile->certifications()->get();
        $proCerts = $certs->filter(fn ($c) => ($c->category ?? 'certification') !== 'education_diploma');
        $achievements = Schema::hasTable('candidate_achievements')
            ? ($profile->relationLoaded('achievements') ? $profile->achievements : $profile->achievements()->get())
            : collect();

        $evidenceCorpus = strtolower(implode(' ', array_filter([
            (string) ($profile->headline ?? ''),
            (string) ($profile->bio ?? ''),
            $experiences->map(fn ($e) => ($e->job_title ?? '').' '.($e->description ?? ''))->implode(' '),
            $trainings->map(fn ($t) => ($t->title ?? '').' '.($t->description ?? ''))->implode(' '),
            $proCerts->map(fn ($c) => ($c->name ?? '').' '.($c->issuing_organization ?? ''))->implode(' '),
            $achievements->map(fn ($a) => ($a->title ?? '').' '.($a->issuer ?? '').' '.($a->description ?? ''))->implode(' '),
        ])));

        $jobSkills = is_array($job->required_skills)
            ? array_values(array_filter(array_map('trim', $job->required_skills)))
            : [];
        $candidateSkills = is_array($profile->skills)
            ? array_values(array_filter(array_map('trim', $profile->skills)))
            : [];

        $achievementBoost = $this->computeAchievementBoost($achievements->all(), $job);
        $backgroundBoost = ($experiences->isNotEmpty() ? 0.04 : 0.0)
            + ($trainings->isNotEmpty() ? 0.03 : 0.0)
            + ($proCerts->isNotEmpty() ? 0.03 : 0.0);

        if (count($jobSkills) > 0) {
            $matchedWeight = 0.0;
            foreach ($jobSkills as $reqSkill) {
                $matchedWeight += self::matchSingleSkillWeight($reqSkill, $candidateSkills, $evidenceCorpus);
            }

            $skillRatio = $matchedWeight / count($jobSkills);
            $skillsScore = min(1.0, max(0.35, ($skillRatio * 0.78) + 0.10 + $achievementBoost + $backgroundBoost));
        } else {
            $base = ! empty($candidateSkills) ? 0.86 : 0.84;
            $skillsScore = min(1.0, $base + ($achievementBoost * 0.65) + ($backgroundBoost * 0.50));
        }

        $skillsScore = round($skillsScore, 4);
        $totalScore = round(min(1.0, max(0.40, ($accessibilityScore * 0.45) + ($skillsScore * 0.55))), 4);

        return [
            'accessibility_score' => $accessibilityScore,
            'skills_score' => $skillsScore,
            'total_score' => $totalScore,
        ];
    }

    /**
     * Evaluate how strongly a candidate's achievements/competitions/awards boost fit for a specific job.
     *
     * @param  array<int, CandidateAchievement>  $achievements
     */
    public static function computeAchievementBoost(array $achievements, ?JobPosting $job): float
    {
        if (empty($achievements)) {
            return 0.0;
        }

        $count = count($achievements);
        $baseBoost = min(0.10, 0.05 + max(0, $count - 1) * 0.025);

        if (! $job) {
            return $baseBoost;
        }

        $relevantCount = 0;
        foreach ($achievements as $ach) {
            if (self::isAchievementRelevantToJob($ach, $job)) {
                $relevantCount++;
            }
        }

        $relevanceBoost = $relevantCount > 0
            ? min(0.12, 0.07 + max(0, $relevantCount - 1) * 0.025)
            : 0.0;

        return round(min(0.22, $baseBoost + $relevanceBoost), 4);
    }

    public static function isAchievementRelevantToJob(CandidateAchievement $achievement, ?JobPosting $job): bool
    {
        if (! $job) {
            return false;
        }

        $achText = strtolower(trim(implode(' ', array_filter([
            $achievement->title,
            $achievement->issuer,
            $achievement->description,
        ]))));

        $jobSkills = is_array($job->required_skills) ? implode(' ', $job->required_skills) : '';
        $jobText = strtolower(trim(implode(' ', array_filter([
            $job->title,
            $job->description,
            $jobSkills,
        ]))));

        // Software / IT / QA / Cybersecurity roles strongly value Hackathons, CTFs, & Coding Competitions
        if (preg_match(self::TECH_ROLE_PATTERN, $jobText) && preg_match(self::TECH_COMPETITION_PATTERN, $achText)) {
            return true;
        }

        // Direct skill keyword mention inside achievement title/description
        if (is_array($job->required_skills)) {
            foreach ($job->required_skills as $skill) {
                $clean = strtolower(trim((string) $skill));
                if ($clean !== '' && strlen($clean) >= 2 && stripos($achText, $clean) !== false) {
                    return true;
                }
            }
        }

        // Meaningful token overlap between job title/skills and achievement
        $jobTokens = preg_split('/[^a-z0-9\+#]+/i', strtolower($job->title.' '.$jobSkills)) ?: [];
        foreach ($jobTokens as $token) {
            if (strlen($token) >= 4 && ! in_array($token, self::STOP_WORDS, true) && str_contains($achText, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Canonicalize synonym accommodations across seeders (e.g. "Accessible restroom" vs "Accessible Restroom",
     * "Captioned meetings" vs "Live Captions", "Screen reader compatible" vs "Screen Reader Compatibility").
     */
    public static function canonicalAccommodationKey(string $name): string
    {
        $norm = strtolower(trim($name));
        $synonyms = [
            'wheelchair-accessible entrance' => 'mobility_ramp',
            'ramp access' => 'mobility_ramp',
            'wheelchair ramp access' => 'mobility_ramp',
            'accessible restroom' => 'mobility_restroom',
            'screen reader compatible' => 'visual_screen_reader',
            'screen reader compatibility' => 'visual_screen_reader',
            'screen reader test files' => 'visual_screen_reader',
            'high-contrast display' => 'visual_contrast',
            'high-contrast displays' => 'visual_contrast',
            'large text / zoom' => 'visual_large_text',
            'large print materials' => 'visual_large_text',
            'sign language (fsl) interpreter' => 'hearing_fsl',
            'fsl bilingual staff' => 'hearing_fsl',
            'captioned meetings' => 'hearing_captions',
            'live captions' => 'hearing_captions',
        ];

        return $synonyms[$norm] ?? $norm;
    }

    /**
     * Evaluate accessibility compatibility (0.0 to 1.0) with canonical synonym matching
     * and remote-work / category-level partial support.
     *
     * @param  array<int, int>  $needIds
     * @param  array<int, Accommodation>  $jobAccommodations
     */
    public static function evaluateAccessibilityScore(array $needIds, array $jobAccommodations, ?string $workArrangement = null): float
    {
        if (empty($needIds)) {
            return 1.0;
        }

        $accMap = Accommodation::whereIn('id', array_map('intval', $needIds))
            ->get(['id', 'name', 'category'])
            ->keyBy('id');

        $jobIds = [];
        $jobCanonicalKeys = [];
        $jobCategories = [];
        foreach ($jobAccommodations as $ja) {
            $jobIds[(int) $ja->id] = true;
            $jobCanonicalKeys[self::canonicalAccommodationKey((string) $ja->name)] = true;
            if (! empty($ja->category)) {
                $jobCategories[strtolower((string) $ja->category)] = true;
            }
        }

        $isRemote = strtolower((string) $workArrangement) === 'remote';
        $totalPoints = 0.0;

        foreach ($needIds as $needId) {
            $id = (int) $needId;
            $needModel = $accCacheMap = $accMap->get($id);
            $canonKey = $needModel ? self::canonicalAccommodationKey((string) $needModel->name) : (string) $id;
            $cat = strtolower((string) ($needModel?->category ?? ''));

            if (isset($jobIds[$id]) || isset($jobCanonicalKeys[$canonKey])) {
                $totalPoints += 1.0;
            } elseif ($isRemote && in_array($cat, ['mobility', 'flexible_work'], true)) {
                // 100% remote home-office roles inherently bypass physical building/commute barriers
                $totalPoints += 0.85;
            } elseif ($cat !== '' && isset($jobCategories[$cat])) {
                // Employer provides accommodations in the same disability category (e.g. hearing/visual)
                $totalPoints += 0.65;
            }
        }

        return round(min(1.0, $totalPoints / count($needIds)), 4);
    }

    /**
     * Match a single required job skill (including compound skills like "HTML & CSS") against candidate skills & corpus.
     *
     * @param  array<int, string>  $candidateSkills
     */
    public static function matchSingleSkillWeight(string $reqSkill, array $candidateSkills, string $evidenceCorpus = ''): float
    {
        $reqTrim = trim($reqSkill);
        if ($reqTrim === '') {
            return 0.0;
        }

        foreach ($candidateSkills as $cSkill) {
            if (strcasecmp($reqTrim, $cSkill) === 0 || stripos($cSkill, $reqTrim) !== false || (strlen($cSkill) >= 3 && stripos($reqTrim, $cSkill) !== false && ! str_contains($reqTrim, '&') && ! str_contains($reqTrim, '/'))) {
                return 1.0;
            }
        }

        // Split compound skills like "HTML & CSS" or "HTML/CSS"
        if (preg_match('/\s*(?:&|\/|\band\b)\s*/i', $reqTrim)) {
            $parts = array_values(array_filter(array_map('trim', preg_split('/\s*(?:&|\/|\band\b)\s*/i', $reqTrim) ?: [])));
            if (count($parts) > 1) {
                $partHits = 0;
                foreach ($parts as $part) {
                    foreach ($candidateSkills as $cSkill) {
                        if (strcasecmp($part, $cSkill) === 0 || stripos($cSkill, $part) !== false) {
                            $partHits++;
                            break;
                        }
                    }
                }
                if ($partHits > 0) {
                    return $partHits / count($parts);
                }
            }
        }

        if ($evidenceCorpus !== '' && stripos($evidenceCorpus, strtolower($reqTrim)) !== false) {
            return 0.85;
        }

        return 0.0;
    }
}
