@props(['result', 'type' => 'bar', 'showDescription' => true, 'explanations' => []])

@php
    $categories = [
        'R' => ['label' => 'Realistic', 'score' => $result->r_score, 'color' => 'bg-blue-600'],
        'I' => ['label' => 'Investigative', 'score' => $result->i_score, 'color' => 'bg-violet-600'],
        'A' => ['label' => 'Artistic', 'score' => $result->a_score, 'color' => 'bg-pink-600'],
        'S' => ['label' => 'Social', 'score' => $result->s_score, 'color' => 'bg-teal-600'],
        'E' => ['label' => 'Enterprising', 'score' => $result->e_score, 'color' => 'bg-amber-600'],
        'C' => ['label' => 'Conventional', 'score' => $result->c_score, 'color' => 'bg-indigo-600'],
    ];

    $chartId = 'riasec-'.$type.'-'.$result->attempt_id;

    $radarPoint = static function (int $index, float $score): string {
        $angle = deg2rad($index * 60 - 90);
        $radius = $score / 40 * 140;

        return round(280 + cos($angle) * $radius, 2).','.round(210 + sin($angle) * $radius, 2);
    };

    $radarPolygon = static function (array $scores) use ($radarPoint): string {
        return implode(' ', array_map($radarPoint, array_keys($scores), $scores));
    };
@endphp

<figure class="mb-8" data-chart-type="{{ $type }}" aria-labelledby="{{ $chartId }}-caption">
    <figcaption id="{{ $chartId }}-caption" @class(['mb-4 text-sm text-gray-600' => $showDescription, 'sr-only' => ! $showDescription])>
        {{ $type === 'radar' ? 'RIASEC spider graph' : 'RIASEC bar chart' }}. Each interest area is scored from 0 to 40.
    </figcaption>

    @if ($type === 'radar')
        <svg viewBox="0 0 560 420" class="mx-auto w-full max-w-xl" role="img" aria-labelledby="{{ $chartId }}-title {{ $chartId }}-description">
            <title id="{{ $chartId }}-title">RIASEC interest profile</title>
            <desc id="{{ $chartId }}-description">Six axes in RIASEC order, from 0 at the centre to 40 at the outer ring. Exact scores are listed below.</desc>

            @foreach ([10, 20, 30, 40] as $tick)
                <polygon points="{{ $radarPolygon(array_fill(0, 6, $tick)) }}" fill="none" stroke="#cbd5e1" stroke-width="1" />
            @endforeach

            @foreach (array_values($categories) as $index => $category)
                @php
                    [$axisX, $axisY] = explode(',', $radarPoint($index, 40));
                    [$labelX, $labelY] = explode(',', $radarPoint($index, 51));
                @endphp
                <line x1="280" y1="210" x2="{{ $axisX }}" y2="{{ $axisY }}" stroke="#cbd5e1" stroke-width="1" />
                <text x="{{ $labelX }}" y="{{ $labelY }}" text-anchor="middle" dominant-baseline="middle" fill="#334155" font-size="13">{{ $category['label'] }} ({{ array_keys($categories)[$index] }})</text>
            @endforeach

            @foreach ([0, 10, 20, 30, 40] as $tick)
                <text x="288" y="{{ 210 - $tick / 40 * 140 }}" dy="4" fill="#64748b" font-size="11">{{ $tick }}</text>
            @endforeach

            <polygon data-riasec-profile points="{{ $radarPolygon(array_column($categories, 'score')) }}" fill="#111d5e" fill-opacity="0.12" stroke="#111d5e" stroke-width="2.5" stroke-linejoin="round" />

            @foreach (array_values($categories) as $index => $category)
                @php([$pointX, $pointY] = explode(',', $radarPoint($index, $category['score'])))
                <circle cx="{{ $pointX }}" cy="{{ $pointY }}" r="4" fill="#fe346e" stroke="white" stroke-width="1.5">
                    <title>{{ $category['label'] }}: {{ $category['score'] }} out of 40</title>
                </circle>
            @endforeach
        </svg>
    @endif

    <dl @class(['grid grid-cols-1 gap-4 sm:grid-cols-2' => $type === 'radar', 'space-y-4' => $type !== 'radar'])>
        @foreach ($categories as $code => $category)
            <div aria-label="{{ $category['label'] }}: {{ $category['score'] }} out of 40" @class(['score-tile' => $type === 'radar'])>
                <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                    <dt><x-explanation :text="$explanations[$code] ?? $category['label'].' interest score, from 0 to 40.'">{{ $category['label'] }} ({{ $code }})</x-explanation></dt>
                    <dd class="font-semibold">{{ $category['score'] }} / 40</dd>
                </div>

                @if ($type !== 'radar')
                    <div class="h-4 rounded bg-slate-100" role="meter" aria-label="{{ $category['label'] }}" aria-valuemin="0" aria-valuemax="40" aria-valuenow="{{ $category['score'] }}">
                        <div class="h-full rounded {{ $category['color'] }}" style="width: {{ $category['score'] / 40 * 100 }}%"></div>
                    </div>
                @endif
            </div>
        @endforeach
    </dl>
</figure>
