<?php

namespace App\Services;

use App\Models\Career;
use App\Models\CareerSkill;
use App\Models\Recommendation;
use App\Models\Result;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CareerSkillContext
{
    private const SOURCE = 'https://www.onetcenter.org/database.html';

    /** @var array<string, ?string> */
    private array $termCache = [];

    /** @param list<array{role: string, content: string}> $history
     * @return array<string, mixed>
     */
    public function context(string $message, array $history = [], ?Result $result = null): array
    {
        $careers = $this->selectCareers($message, $history, $result);

        return [
            'source' => 'O*NET 31.1 Database, U.S. Department of Labor, Employment and Training Administration; CC BY 4.0. ITPath selected, joined and formatted records.',
            'source_url' => self::SOURCE,
            'meaning' => 'Occupational skills: importance 1–5; level 0–7. Software entries are examples, not proficiency scores. Suppressed ratings are null. No student skill assessment has been performed.',
            'careers' => $careers->map(fn (Career $career): array => [
                'onet_soc_code' => $career->onet_soc_code, 'name' => $career->name,
                'information_url' => $career->informationUrl(),
                'occupational_skills' => $career->skills->where('kind', '!=', 'software')->map(fn (CareerSkill $skill): array => $skill->reference())->values()->all(),
                'software_examples' => $this->softwareFor($career, $message)->map(fn (CareerSkill $skill): array => $skill->reference())->all(),
                'software_example_count' => $career->skills->where('kind', 'software')->count(),
            ])->all(),
        ];
    }

    /** Return factual database lookups directly, even when the external model is unavailable.
     * @param  list<array{role: string, content: string}>  $history
     */
    public function answer(string $message, array $history = [], ?Result $result = null): ?string
    {
        if (! preg_match('/\b(skill[s]?|software|technolog(?:y|ies)|tools?|python|javascript|sql)\b/i', $message)
            || app(ChatSafetyService::class)->detect($message) !== null
            || preg_match('/\b(compare|difference|explain|why|plan|course|learn|assess|evaluate|lack|gap|qualified|proficiency|proficient|ability|my skills|do i have|am i)\b/i', $message)) {
            return null;
        }

        $term = $this->skillTerm($message);

        if ($term !== null && preg_match('/\b(careers?|jobs?|roles?|occupations?)\b/i', $message)
            && $this->namedCareers($message)->isEmpty()) {
            $matches = Career::query()->where('is_active', true)
                ->whereHas('skills', fn ($query) => $query->whereIn('id', $this->matchingSkillIds($term)))
                ->orderByRaw("CASE WHEN catalogue_group = 'Digital technology' THEN 0 ELSE 1 END")
                ->orderBy('name')->get();

            if ($matches->isNotEmpty()) {
                return 'The ITPath catalogue lists '.count($matches).' careers with '.Str::limit($term, 80).' in their O*NET skill or software records: '
                    .$matches->take(10)->map(fn (Career $career): string => $career->name.' ('.$career->onet_soc_code.')')->implode('; ')
                    .($matches->count() > 10 ? '. Showing 10; search the career directory for more.' : '.')
                    ."\n\nThese are occupational examples, not a ranking or a measure of your ability. Source: O*NET 31.1 — ".self::SOURCE;
            }
        }

        $careers = $this->selectCareers($message, $history, $result);
        if ($careers->isEmpty()) {
            if ($this->asksForSavedCareers($message)) {
                return $result === null
                    ? 'No completed assessment is available. Complete the RIASEC assessment to save career recommendations, then ask about their occupational skills. RIASEC measures interests, not skill proficiency.'
                    : 'No suitable career recommendations are available in the current ITPath catalogue for this saved assessment. You can ask about the skills of a named career that is currently listed.';
            }

            return null;
        }

        $parts = [];
        foreach ($careers->take(3) as $career) {
            if ($career->skills->isEmpty()) {
                continue;
            }
            $core = $career->skills->where('kind', '!=', 'software')->where('importance_suppressed', false)->take(5);
            $software = $this->softwareFor($career, $message)->take(8);
            $parts[] = $career->name.' ('.$career->onet_soc_code.")\n"
                .($core->isEmpty() ? 'General skill ratings are unavailable in O*NET 31.1.' : 'Leading occupational skills: '.$core->map(fn (CareerSkill $skill): string => $skill->name.' (importance '.number_format($skill->importance, 2).'/5)')->implode('; ').'.')
                ."\n".($software->isEmpty() ? 'Software examples are unavailable.' : 'Software examples: '.$software->pluck('name')->implode(', ').'.')
                ."\nCareer details: ".$career->informationUrl();
        }

        return $parts === [] ? null : implode("\n\n", $parts)
            ."\n\nThese describe occupations, not your assessed skills or a personalised skills gap. Software examples are not mandatory qualifications. Source: O*NET 31.1 — ".self::SOURCE;
    }

    /** @param list<array{role: string, content: string}> $history
     * @return Collection<int, Career>
     */
    private function selectCareers(string $message, array $history, ?Result $result): Collection
    {
        $careers = $this->namedCareers($message);
        if ($careers->isEmpty() && $this->asksForSavedCareers($message)) {
            if ($result === null) {
                return collect();
            }

            $ids = Recommendation::query()->where('attempt_id', $result->attempt_id)->where('correlation_score', '>=', 0)->orderBy('rank')->limit(3)->pluck('career_id');
            $byId = Career::query()->where('is_active', true)->whereIn('id', $ids)->get()->keyBy('id');
            $careers = $ids->map(fn ($id) => $byId->get($id))->filter()->values();

            return (new \Illuminate\Database\Eloquent\Collection($careers->all()))->load('skills');
        }

        if ($careers->isEmpty() && preg_match('/\b(it|this|that|those|their|these|skills?|software|tools?)\b/i', $message)) {
            foreach (array_reverse(array_slice($history, -6)) as $entry) {
                if ($entry['role'] !== 'user') {
                    continue;
                }
                $careers = $this->namedCareers($entry['content']);
                if ($careers->isNotEmpty()) {
                    break;
                }
            }
        }

        $term = $this->skillTerm($message);
        if ($careers->isEmpty() && $term !== null) {
            $careers = Career::query()->where('is_active', true)
                ->whereHas('skills', fn ($query) => $query->whereIn('id', $this->matchingSkillIds($term)))
                ->orderBy('name')->limit(5)->get();
        }

        return (new \Illuminate\Database\Eloquent\Collection($careers->take(5)->all()))->load('skills');
    }

    private function asksForSavedCareers(string $message): bool
    {
        return (bool) preg_match('/\b(my|recommended|recommendations)\b/i', $message);
    }

    /** @return Collection<int, Career> */
    private function namedCareers(string $message): Collection
    {
        $query = Str::lower($message);
        $query = str_replace(['software engineer', 'cybersecurity analyst', 'cyber security analyst'], ['software developer', 'information security analyst', 'information security analyst'], $query);
        $tokens = $this->tokens($query);
        $scored = Career::query()->where('is_active', true)->orderBy('name')->get()->map(function (Career $career) use ($query, $tokens): array {
            $nameTokens = $this->tokens($career->name);
            $overlap = count(array_intersect($nameTokens, $tokens));
            $score = str_contains($query, $career->onet_soc_code) ? 100 : ($overlap >= min(2, count($nameTokens)) && $overlap > 0 ? $overlap / max(1, count($nameTokens)) : 0);

            return ['career' => $career, 'score' => $score];
        })->filter(fn (array $row): bool => $row['score'] > 0)->sortByDesc('score');

        if ($scored->isEmpty()) {
            return collect();
        }

        $best = $scored->first()['score'];

        return $scored->filter(fn (array $row): bool => $row['score'] >= $best)->take(5)->pluck('career')->values();
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower($text), flags: PREG_SPLIT_NO_EMPTY);
        $words = array_diff($words, ['and', 'or', 'the', 'a', 'an', 'for', 'of', 'what', 'which', 'skills', 'skill', 'career', 'careers', 'it', 'related', 'do', 'does', 'need']);

        return array_values(array_unique(array_map(fn (string $word): string => Str::singular($word), $words)));
    }

    private function skillTerm(string $message): ?string
    {
        if (array_key_exists($message, $this->termCache)) {
            return $this->termCache[$message];
        }

        foreach (['Python', 'JavaScript', 'TypeScript', 'Java', 'SQL', 'Linux', 'Excel', 'C++', 'C#', 'PHP', 'HTML', 'CSS'] as $term) {
            if (preg_match('/(?<![a-z0-9])'.preg_quote($term, '/').'(?![a-z0-9])/i', $message)) {
                return $this->termCache[$message] = $term;
            }
        }

        $names = CareerSkill::query()->whereHas('career', fn ($query) => $query->where('is_active', true))->distinct()->pluck('name')->sortByDesc(fn (string $name): int => strlen($name));
        foreach ($names as $name) {
            $alias = preg_replace('/^(Microsoft|Adobe|Oracle|Google|Amazon Web Services)\s+/i', '', $name);
            foreach (array_unique([$name, $alias]) as $phrase) {
                if (strlen($phrase) >= 3 && preg_match('/(?<![a-z0-9])'.preg_quote($phrase, '/').'(?![a-z0-9])/i', $message)) {
                    return $this->termCache[$message] = $name;
                }
            }
        }

        return $this->termCache[$message] = null;
    }

    /** @return list<int> */
    private function matchingSkillIds(string $term): array
    {
        return CareerSkill::query()->whereHas('career', fn ($query) => $query->where('is_active', true))->where('name', 'like', '%'.$term.'%')->get(['id', 'name'])
            ->filter(fn (CareerSkill $skill): bool => (bool) preg_match('/(?<![a-z0-9])'.preg_quote($term, '/').'(?![a-z0-9])/i', $skill->name))
            ->pluck('id')->all();
    }

    /** @return Collection<int, CareerSkill> */
    private function softwareFor(Career $career, string $message): Collection
    {
        $software = $career->skills->where('kind', 'software');
        $term = $this->skillTerm($message);

        return $software->sortByDesc(fn (CareerSkill $skill): int => ($term !== null && Str::contains($skill->name, $term, ignoreCase: true) ? 100 : 0) + ($skill->in_demand ? 2 : 0) + ($skill->hot_technology ? 1 : 0))->take(20)->values();
    }
}
