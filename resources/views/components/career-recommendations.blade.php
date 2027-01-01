@props(['recommendations', 'showCorrelation' => true, 'carousel' => false])

@php($hasCarousel = $carousel && count($recommendations) > 0)

<div
    @if ($hasCarousel)
        class="career-carousel"
        role="region"
        aria-roledescription="carousel"
        aria-label="Recommended IT careers"
        x-data="{
            activeRank: 1,
            scrollable: false,
            cards() {
                return Array.from(this.$refs.track.querySelectorAll('[data-career-rank]'))
                    .sort((left, right) => left.offsetLeft - right.offsetLeft);
            },
            refresh() {
                const track = this.$refs.track;
                this.scrollable = track.scrollWidth > track.clientWidth + 1;
                const center = track.scrollLeft + track.clientWidth / 2;
                const closest = this.cards().reduce((nearest, card) => {
                    const distance = Math.abs(card.offsetLeft + card.offsetWidth / 2 - center);
                    return distance < nearest.distance ? { card, distance } : nearest;
                }, { card: null, distance: Infinity });
                if (closest.card) this.activeRank = Number(closest.card.dataset.careerRank);
            },
            centerRank(rank, animate = true) {
                const card = this.cards().find(card => Number(card.dataset.careerRank) === Number(rank));
                if (!card) return;
                const track = this.$refs.track;
                track.scrollTo({
                    left: card.offsetLeft - (track.clientWidth - card.offsetWidth) / 2,
                    behavior: animate && !window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'auto'
                });
                this.activeRank = Number(card.dataset.careerRank);
            },
            move(direction) {
                const cards = this.cards();
                const index = cards.findIndex(card => Number(card.dataset.careerRank) === this.activeRank);
                const next = cards[Math.max(0, Math.min(cards.length - 1, index + direction))];
                if (next) this.centerRank(next.dataset.careerRank);
            },
            init() {
                this.$nextTick(() => {
                    this.centerRank(1, false);
                    this.refresh();
                });
            }
        }"
        x-on:resize.window.debounce.150ms="$nextTick(() => { centerRank(activeRank, false); refresh(); })"
    @endif
>
<ol
    @class(['career-carousel-track' => $hasCarousel, 'space-y-4' => ! $hasCarousel])
    aria-label="Ranked career recommendations"
    @if ($hasCarousel)
        x-ref="track"
        x-on:scroll.debounce.100ms="refresh()"
    @endif
>
    @forelse ($recommendations as $recommendation)
        @php($careerAvailable = $recommendation->career->is_active && ! $recommendation->career->trashed())
        <li class="career-card" data-career-rank="{{ $recommendation->rank }}" wire:key="recommendation-{{ $recommendation->id }}" @if ($hasCarousel) aria-roledescription="slide" @endif>
            <div class="career-card-heading flex flex-wrap justify-between items-start gap-3">
                <div>
                    <p class="text-sm mb-3"><x-explanation :text="'Position '.$recommendation->rank.' in the saved career recommendations.'"><span class="rank-badge">Rank #{{ $recommendation->rank }}</span></x-explanation></p>

                    <h3 class="text-xl font-semibold">
                        @if ($careerAvailable)
                        <x-explanation :text="'Open the job scope and details for '.$recommendation->career->name.'.'" :focusable="false">
                            <a href="{{ $recommendation->career->informationUrl() }}" class="career-title-link">{{ $recommendation->career->name }}</a>
                        </x-explanation>
                        @else
                            {{ $recommendation->career->name }}
                        @endif
                    </h3>
                    @unless ($careerAvailable)
                        <p class="mt-2 text-sm text-slate-500">Historical result — this career has been removed from the current catalogue.</p>
                    @endunless
                </div>

                <x-explanation text="The saved fit category describes how closely the six interest areas align with this career."><span class="fit-badge">{{ $recommendation->fit_category }}</span></x-explanation>
            </div>

            @if ($showCorrelation)
            <div class="mt-4">
                <p>
                    Profile correlation:
                    {{ number_format($recommendation->correlation_score, 3) }}
                </p>
            </div>
            @endif

            @if ($recommendation->career->mapping)
                <div class="career-card-mapping mt-3">
                    <p>
                        <strong>eMASCO:</strong>
                        @if ($careerAvailable)
                            <a href="{{ $recommendation->career->informationUrl() }}" class="underline">{{ $recommendation->career->mapping->emasco_title }}</a>
                        @else
                            {{ $recommendation->career->mapping->emasco_title }}
                        @endif
                    </p>

                    <p class="mt-2">
                        <x-explanation text="Open this occupation's entry in the official eMASCO portal." :focusable="false">
                            <a href="{{ $recommendation->career->mapping->officialUrl() }}" class="underline" target="_blank" rel="noopener noreferrer">Code: {{ $recommendation->career->mapping->emasco_code }}</a>
                        </x-explanation>
                    </p>
                </div>
            @endif
        </li>
    @empty
        <li class="text-slate-600">No suitable career recommendations are available.</li>
    @endforelse
</ol>

@if ($hasCarousel)
    <div class="career-carousel-controls" style="display: none" x-show="scrollable">
        <button type="button" class="career-carousel-button" aria-label="Previous career" x-on:click="move(-1)" x-bind:disabled="activeRank === Number(cards()[0]?.dataset.careerRank)">
            <span aria-hidden="true">&larr;</span>
        </button>
        <span class="text-sm font-medium text-slate-600" aria-live="polite" x-text="'Rank #' + activeRank">Rank #1</span>
        <button type="button" class="career-carousel-button" aria-label="Next career" x-on:click="move(1)" x-bind:disabled="activeRank === Number(cards().at(-1)?.dataset.careerRank)">
            <span aria-hidden="true">&rarr;</span>
        </button>
    </div>
@endif
</div>
