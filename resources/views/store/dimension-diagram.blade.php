@php
    $definitions = \App\Support\ProductDimensions::FIELDS[$type];
    // Coordinates mark the endpoints of each measured span within its drawing.
    $arrows = match ($type) {
        'ring' => ['diameter' => [98, 68, 182, 68], 'width' => [197, 120, 197, 135]],
        'bangle' => ['diameter' => [81, 67, 199, 67], 'width' => [218, 112, 218, 137]],
        'necklace' => ['length' => [54, 25, 226, 25], 'height' => [172, 100, 172, 141]],
        'bracelet' => ['length' => [40, 35, 241, 35], 'width' => [140, 66, 140, 100]],
        'anklet' => ['length' => [38, 35, 207, 35], 'extension' => [207, 111, 254, 111]],
        'earrings' => ['height' => [191, 24, 191, 124], 'width' => [112, 138, 168, 138]],
    };
@endphp
<figure class="dimension-figure" data-dimension-diagram="{{ $type }}">
    <svg width="280" height="155" viewBox="0 0 280 155" fill="none" aria-hidden="true">
        <defs>
            <marker id="dimension-arrow-{{ $type }}" markerWidth="5" markerHeight="5" refX="4" refY="2.5" orient="auto-start-reverse">
                <path d="M0 0 5 2.5 0 5z" fill="#435b60"/>
            </marker>
        </defs>
        <circle class="dimension-halo" fill="#f1e8d7" cx="140" cy="76" r="67"/>
        <g class="dimension-jewel" stroke="#a27539" stroke-width="2.6">
            @switch($type)
                @case('ring')
                    <circle cx="140" cy="68" r="49"/>
                    <circle cx="140" cy="68" r="42"/>
                    <rect x="98" y="120" width="84" height="15" rx="6"/>
                    @break
                @case('bangle')
                    <ellipse cx="140" cy="67" rx="69" ry="47"/>
                    <ellipse cx="140" cy="67" rx="59" ry="38"/>
                    <rect x="72" y="112" width="136" height="25" rx="10"/>
                    <path d="M80 119h120 M80 129h120"/>
                    @break
                @case('necklace')
                    <path d="M54 35 Q59 94 140 100 Q221 94 226 35"/>
                    <circle cx="54" cy="35" r="3"/>
                    <circle cx="226" cy="35" r="3"/>
                    <path d="m140 100 15 19-15 22-15-22z M125 119h30"/>
                    @break
                @case('bracelet')
                    <path d="M40 77h199 M40 87h199"/>
                    <rect x="36" y="74" width="15" height="16" rx="4"/>
                    <circle cx="241" cy="82" r="6"/>
                    <path d="m140 66 17 16-17 18-17-18z"/>
                    @break
                @case('anklet')
                    <path d="M38 71h216 M38 79h159 M207 63v24 M238 66v10"/>
                    <rect x="30" y="67" width="15" height="16" rx="5"/>
                    <path d="M79 79v10 m43-10v10 m43-10v10"/>
                    <circle cx="79" cy="93" r="4"/>
                    <circle cx="122" cy="93" r="4"/>
                    <circle cx="165" cy="93" r="4"/>
                    <circle cx="254" cy="71" r="4"/>
                    @break
                @case('earrings')
                    <path d="M134 27c0-14 17-11 17 0s-11 17-11 30 M140 57c2 14 28 24 28 43a28 24 0 0 1-56 0c0-19 26-29 28-43z"/>
                    @break
            @endswitch
        </g>
        @foreach($arrows as $key => [$x1, $y1, $x2, $y2])
            @continue(!isset($values[$key]))
            @if($type === 'necklace' && $key === 'length')
                <path class="dimension-arrow" stroke="#435b60" stroke-width="1.35" d="M47 35 Q53 102 140 107 Q227 102 233 35" marker-start="url(#dimension-arrow-{{ $type }})" marker-end="url(#dimension-arrow-{{ $type }})"/>
                <text class="dimension-marker" fill="#304a50" text-anchor="middle" x="140" y="77">۱</text>
                @continue
            @endif
            <line class="dimension-arrow" stroke="#435b60" stroke-width="1.35" x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" marker-start="url(#dimension-arrow-{{ $type }})" marker-end="url(#dimension-arrow-{{ $type }})"/>
            <text class="dimension-marker" fill="#304a50" text-anchor="middle" x="{{ $x1 === $x2 ? $x1 + 11 : ($x1 + $x2) / 2 }}" y="{{ $y1 === $y2 ? $y1 - 5 : ($y1 + $y2) / 2 + 5 }}">{{ $loop->first ? '۱' : '۲' }}</text>
        @endforeach
    </svg>
    <figcaption>
        <dl class="dimension-values">
            @foreach($definitions as $key => [$label, $unit])
                @continue(!isset($values[$key]))
                <div>
                    <dt><span aria-hidden="true">{{ $loop->first ? '۱' : '۲' }}</span>{{ $label }}</dt>
                    <dd><bdi>{{ \App\Support\PersianFormat::measurement($values[$key]) }}</bdi> {{ $unit }}</dd>
                </div>
            @endforeach
            @if($type === 'bangle' && isset($values['diameter']))
                <div>
                    <dt>محیط داخلی تقریبی</dt>
                    <dd><bdi>{{ \App\Support\PersianFormat::measurement($values['diameter'] * M_PI / 10) }}</bdi> سانتی‌متر</dd>
                </div>
            @endif
        </dl>
        <small>نمای شماتیک بدون مقیاس</small>
    </figcaption>
</figure>
