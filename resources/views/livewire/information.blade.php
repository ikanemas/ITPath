<?php

use App\Services\InformationContent;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public string $careerSearch = '';

    /**
     * @return array{content: array{sections: array, careers: array}}
     */
    public function with(): array
    {
        $content = app(InformationContent::class)->all();
        $search = trim($this->careerSearch);

        if ($search !== '') {
            $content['careers'] = array_values(array_filter(
                $content['careers'],
                static fn (array $career): bool => Str::contains(implode(' ', [
                    $career['name'], $career['emasco_title'], $career['onet_soc_code'], $career['emasco_code'],
                    ...array_column($career['occupational_skills'], 'name'),
                    ...array_column($career['software_skills'], 'name'),
                ]), $search, ignoreCase: true),
            ));
        }

        return ['content' => $content];
    }
};
?>

<div class="max-w-5xl mx-auto p-6 sm:p-8" data-information-page>
    @can('access-user-features')
        <a href="{{ route('dashboard') }}" class="inline-block underline mb-6">Back to dashboard</a>
    @endcan
    <h1 class="text-3xl font-bold mb-8">More Information</h1>

    @inject('renderer', 'App\Services\ArticleRenderer')
    <div class="space-y-4">
        @foreach ($content['sections'] as $section)
            <details id="{{ $section['slug'] }}" class="information-section scroll-mt-6" wire:key="information-{{ $section['id'] }}">
                <summary class="information-summary">
                    <h2 class="text-xl font-semibold">{{ $section['title'] }}</h2>
                    <span class="disclosure-arrow" aria-hidden="true">+</span>
                </summary>
                <div class="px-6 pb-6">
                    <div class="article-content">{!! $renderer->render($section['body']) !!}</div>

                @if ($section['items'])
                    <dl class="grid md:grid-cols-2 gap-4 mt-6">
                        @foreach ($section['items'] as $item)
                            <div class="rounded-lg bg-slate-50 p-4" wire:key="information-{{ $section['id'] }}-item-{{ $loop->index }}">
                                <dt class="font-semibold mb-2">{{ $item['title'] }}</dt>
                                <dd class="article-content">{!! $renderer->render($item['body']) !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($section['source_url'])
                    <a href="{{ $section['source_url'] }}" class="inline-block underline mt-4" target="_blank" rel="noopener noreferrer">
                        {{ $section['slug'] === 'riasec' ? 'Learn about interest areas at O*NET My Next Move' : 'Explore the official eMASCO portal' }}
                    </a>
                @endif
                </div>
            </details>
        @endforeach

        <details id="careers" wire:ignore.self class="information-section scroll-mt-6">
            <summary class="information-summary">
                <h2 class="text-xl font-semibold">IT career directory <span class="text-sm font-normal text-slate-500">({{ count($content['careers']) }})</span></h2>
                <span class="disclosure-arrow" aria-hidden="true">+</span>
            </summary>

            <div class="space-y-3 px-4 pb-6 sm:px-6">
                <div class="mb-5">
                    <p class="text-sm text-slate-600 mb-4">Explore digital technology careers and related fields, including healthcare, engineering and digital design. Related fields may require specialist education or professional registration. RIASEC matches describe interests, not qualifications.</p>
                    <label for="career-search" class="admin-label">Search jobs, occupations and skills</label>
                    <input id="career-search" type="search" wire:model.live.debounce.250ms="careerSearch"
                        class="admin-input" placeholder="Job title, skill, software or occupation code" maxlength="100">
                </div>
                @forelse ($content['careers'] as $career)
                    <details id="career-{{ $career['id'] }}" class="career-detail scroll-mt-6" wire:key="career-detail-{{ $career['id'] }}">
                        <summary class="information-summary">
                            <h3 class="font-semibold">{{ $career['name'] }}</h3>
                            <span class="disclosure-arrow" aria-hidden="true">+</span>
                        </summary>

                        <div class="space-y-5 px-6 pb-6">
                            @if ($career['catalogue_group'])
                                <p class="text-sm text-slate-600">{{ $career['catalogue_group'] }}</p>
                            @endif
                            @unless ($career['is_active'])
                                <p class="text-sm text-slate-500">Not currently included in new recommendations.</p>
                            @endunless

                            <div>
                                <h4 class="font-semibold mb-2">Job scope</h4>
                                <p class="whitespace-pre-line leading-relaxed">{{ $career['job_scope'] ?: 'Job scope not available yet.' }}</p>
                            </div>

                            <dl class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-sm text-slate-500">O*NET occupation code</dt>
                                    <dd><a href="{{ $career['onet_url'] }}" class="underline" target="_blank" rel="noopener noreferrer">{{ $career['onet_soc_code'] }}</a></dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-slate-500">eMASCO occupation</dt>
                                    <dd>
                                        @if ($career['emasco_url'])
                                            {{ $career['emasco_title'] }}
                                            <a href="{{ $career['emasco_url'] }}" class="underline" target="_blank" rel="noopener noreferrer">{{ $career['emasco_code'] }}</a>
                                        @else
                                            eMASCO mapping not available.
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if ($career['interest_profile'])
                                <div>
                                    <h4 class="font-semibold mb-2">Career interest profile</h4>
                                    <dl class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                                        @foreach ($career['interest_profile'] as $code => $score)
                                            <div class="rounded bg-slate-50 p-3 text-center">
                                                <dt class="text-sm text-slate-500">{{ $code }}</dt>
                                                <dd class="font-semibold">{{ number_format($score, 2) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endif
                            <x-career-skills :career="$career" :search="$careerSearch" />
                        </div>
                    </details>
                @empty
                    <p role="status" class="px-2 text-slate-600">{{ trim($careerSearch) === '' ? 'No career details are available yet.' : 'No matching careers. Try another title or code.' }}</p>
                @endforelse
            </div>
        </details>
    </div>
</div>
