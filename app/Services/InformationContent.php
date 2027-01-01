<?php

namespace App\Services;

use App\Models\Career;
use App\Models\CareerSkill;
use App\Models\Information;

class InformationContent
{
    /**
     * @return array{sections: list<array{id: int, slug: string, title: string, body: string, items: ?array, source_url: ?string}>, careers: list<array{id: int, name: string, onet_soc_code: string, job_scope: ?string, is_active: bool, information_url: string, onet_url: string, emasco_code: ?string, emasco_title: ?string, emasco_url: ?string, interest_profile: ?array{R: float, I: float, A: float, S: float, E: float, C: float}}>}
     */
    public function all(bool $includeSkills = true): array
    {
        return [
            'sections' => Information::query()->inDisplayOrder()->get()
                ->map(static fn (Information $section): array => [
                    'id' => $section->id,
                    'slug' => $section->slug,
                    'title' => $section->title,
                    'body' => $section->body,
                    'items' => $section->items,
                    'source_url' => match ($section->slug) {
                        'riasec' => 'https://www.mynextmove.org/find/interests',
                        'emasco' => 'https://emasco.mohr.gov.my/',
                        default => null,
                    },
                ])->all(),
            'careers' => Career::query()->where('is_active', true)->with($includeSkills ? ['mapping', 'interestProfile', 'skills'] : ['mapping', 'interestProfile'])->orderBy('name')->get()
                ->map(static function (Career $career) use ($includeSkills): array {
                    $profile = $career->interestProfile;

                    return [
                        'id' => $career->id,
                        'name' => $career->name,
                        'onet_soc_code' => $career->onet_soc_code,
                        'job_scope' => $career->description,
                        'is_active' => $career->is_active,
                        'catalogue_group' => $career->catalogue_group,
                        'interest_source_version' => $profile?->onet_version,
                        'information_url' => $career->informationUrl(),
                        'onet_url' => 'https://www.onetonline.org/link/summary/'.rawurlencode($career->onet_soc_code),
                        'emasco_code' => $career->mapping?->emasco_code,
                        'emasco_title' => $career->mapping?->emasco_title,
                        'emasco_url' => $career->mapping?->officialUrl(),
                        'interest_profile' => $profile === null ? null : [
                            'R' => (float) $profile->realistic,
                            'I' => (float) $profile->investigative,
                            'A' => (float) $profile->artistic,
                            'S' => (float) $profile->social,
                            'E' => (float) $profile->enterprising,
                            'C' => (float) $profile->conventional,
                        ],
                        ...($includeSkills ? [
                            'occupational_skills' => $career->skills->where('kind', '!=', 'software')->map(static fn (CareerSkill $skill): array => $skill->reference())->values()->all(),
                            'software_skills' => $career->skills->where('kind', 'software')->map(static fn (CareerSkill $skill): array => $skill->reference())->values()->all(),
                        ] : []),
                    ];
                })->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function interestAreas(): array
    {
        $items = Information::query()->where('slug', 'riasec')->first()?->items ?? [];
        $descriptions = [];

        foreach ($items as $item) {
            if (preg_match('/\(([RIASEC])\)$/', $item['title'], $matches)) {
                $descriptions[$matches[1]] = app(ArticleRenderer::class)->plainText($item['body']);
            }
        }

        return $descriptions;
    }
}
