@props(['career', 'search' => ''])

@php
    $occupational = collect($career['occupational_skills']);
    $software = collect($career['software_skills']);
    $visibleSoftware = $software->sortByDesc(fn ($skill) => trim($search) !== '' && \Illuminate\Support\Str::contains($skill['name'], trim($search), ignoreCase: true) ? 1 : 0)->take(12);
@endphp

<section aria-label="Skills for {{ $career['name'] }}" class="space-y-4 border-t border-slate-200 pt-5">
    <h4 class="font-semibold">Skills associated with this career</h4>
    <p class="text-sm text-slate-600">These describe the occupation. They do not assess your ability or change your RIASEC result. Importance is rated from 1 to 5 and level from 0 to 7 in O*NET.</p>
    @if ($occupational->isNotEmpty())
        <details>
            <summary class="cursor-pointer font-medium">Occupational skills ({{ $occupational->count() }})</summary>
            <dl class="mt-3 space-y-3">
                @foreach ($occupational as $skill)
                    <div class="rounded bg-slate-50 p-3">
                        <dt class="font-medium">{{ $skill['name'] }} <span class="text-sm font-normal text-slate-500">({{ $skill['kind'] }})</span></dt>
                        <dd class="text-sm mt-1">{{ $skill['description'] }}</dd>
                        <dd class="text-sm text-slate-600 mt-1">
                            Importance: {{ $skill['importance'] === null ? 'not reported' : number_format($skill['importance'], 2).'/5' }};
                            level: {{ $skill['level'] === null ? 'not reported or not relevant' : number_format($skill['level'], 2).'/7' }}.
                            @if ($skill['date_updated']) Source update: {{ $skill['date_updated'] }}. @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </details>
        <p class="text-sm"><span class="font-medium">Leading skills:</span> {{ $occupational->where('importance_suppressed', false)->take(5)->pluck('name')->implode(', ') }}.</p>
    @else
        <p class="text-sm text-slate-600">General skill ratings are unavailable in the loaded O*NET release for this career.</p>
    @endif

    <div>
        <h5 class="font-medium mb-2">Software examples ({{ $software->count() }})</h5>
        @if ($software->isNotEmpty())
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach ($visibleSoftware as $skill)
                    <li>{{ $skill['name'] }} — {{ $skill['category'] }}@if ($skill['in_demand']) <span class="text-slate-500">(in demand in O*NET)</span>@elseif ($skill['hot_technology']) <span class="text-slate-500">(hot technology in O*NET)</span>@endif</li>
                @endforeach
            </ul>
            <p class="text-sm text-slate-600 mt-2">Showing up to 12 examples, with search matches first. Search a software name above or ask the chatbot about this career. These are workplace examples, not mandatory qualifications or proficiency ratings.</p>
        @else
            <p class="text-sm text-slate-600">Software examples are unavailable for this career.</p>
        @endif
    </div>
    <p class="text-xs text-slate-500">Source: O*NET {{ $occupational->first()['source_version'] ?? $software->first()['source_version'] ?? 'Database' }}, U.S. Department of Labor, Employment and Training Administration. ITPath selected occupations, joined files and formatted records.
        <a class="underline" href="https://www.onetcenter.org/database.html" target="_blank" rel="noopener noreferrer">O*NET database</a> ·
        <a class="underline" href="https://www.onetcenter.org/license_db.html" target="_blank" rel="noopener noreferrer">CC BY 4.0 attribution</a>
    </p>
</section>
