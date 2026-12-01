@php
    $isRing = $type === 'ring';
    [$initialLabel, , $unit, $min, $max, $example] = reset($fit['methods']);
    $measurementId = 'fit-visual-'.$type;
@endphp
<div class="visual-fit" data-visual-fit="{{ $type }}" data-visual-product-size="{{ $comparison }}">
    <div class="visual-fit-heading">
        <span class="visual-fit-brand" lang="en" dir="ltr">Barin Fit</span>
        <span>{{ $fitLabels[$type] }} · اندازهٔ مناسب خودتان را پیدا کنید</span>
    </div>

    <div class="visual-fit-interactive" data-visual-controls hidden>
        @if($isRing)
            <label class="screen-reader-only" for="{{ $measurementId }}-method">روش اندازه‌گیری انگشتر</label>
        @endif
        <select id="{{ $measurementId }}-method" class="visual-fit-mode" data-visual-method @if(!$isRing) hidden @endif>
            @foreach($fit['methods'] as $method => [$label, , , $methodMin, $methodMax])
                <option value="{{ $method }}" data-min="{{ $methodMin }}" data-max="{{ $methodMax }}">{{ $label }}</option>
            @endforeach
        </select>

        <figure class="visual-fit-preview">
            <div class="visual-fit-shape">
                <svg width="176" height="176" viewBox="0 0 176 176" fill="none" aria-hidden="true">
                    @if($isRing)
                        <circle cx="88" cy="88" r="77" stroke="#C9A975" stroke-width="12"/>
                    @else
                        <circle cx="88" cy="88" r="75" stroke="#C9A975" stroke-width="16"/>
                        <circle cx="88" cy="88" r="79" stroke="#F0D8A5" stroke-width="1.5"/>
                        <circle cx="88" cy="88" r="69" stroke="#886B46" stroke-width="1.5"/>
                    @endif
                    <path d="M22 88H154" stroke="#F9F4EB" stroke-width="1.5" stroke-dasharray="4 4"/>
                    <path d="m29 83-7 5 7 5m118-10 7 5-7 5" stroke="#F9F4EB" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span data-visual-diameter aria-hidden="true"></span>
            </div>
            <figcaption>نمای شماتیک بدون مقیاس واقعی</figcaption>
        </figure>

        <div class="visual-fit-measure">
            <label for="{{ $measurementId }}-range" data-visual-range-label>{{ $initialLabel }}</label>
            <label class="visual-fit-input">
                <span class="screen-reader-only" data-visual-input-label>{{ $initialLabel }} ({{ $unit }})</span>
                <input type="text" inputmode="decimal" maxlength="8" autocomplete="off" data-visual-precise>
                <span aria-hidden="true">{{ $unit }}</span>
            </label>
            <input id="{{ $measurementId }}-range" class="visual-fit-range" type="range" min="{{ $min }}" max="{{ $max }}" step="0.1" value="{{ $example }}" data-visual-range>
        </div>

        <div class="visual-fit-estimate" role="status">
            <dl class="visual-fit-results" data-visual-results>
                <div>
                    <dt>{{ $isRing ? 'سایز اروپایی پیشنهادی' : 'قطر داخلی پیشنهادی' }}</dt>
                    <dd data-visual-primary></dd>
                </div>
                <div>
                    <dt>{{ $isRing ? 'قطر داخلی تقریبی' : 'محیط داخلی تقریبی' }}</dt>
                    <dd data-visual-secondary></dd>
                </div>
            </dl>
            <p class="visual-fit-error" data-visual-error hidden></p>
            <p class="visual-fit-sample" data-visual-sample>این عدد نمونه است. اسلایدر را جابه‌جا کنید یا اندازهٔ خودتان را وارد کنید.</p>
            <p class="visual-fit-compare" data-visual-compare hidden></p>
        </div>
    </div>

    <details class="visual-fit-help">
        <summary>چطور اندازه بگیرم؟</summary>
        @foreach($fit['methods'] as $method => [$label, $instructions])
            <p data-visual-help="{{ $method }}"><strong>{{ $label }}</strong> · {{ $instructions }}</p>
        @endforeach
        <p>{{ $fit['note'] }}</p>
    </details>

    @if($values)
        <details class="visual-fit-help">
            <summary>ابعاد ثبت‌شدهٔ محصول</summary>
            @include('store.dimension-diagram')
        </details>
    @elseif(!$isSet)
        <p class="visual-fit-registered">{{ ($data['dimensions'] ?? '') ?: 'ابعاد دقیق این محصول هنوز ثبت نشده است.' }}</p>
    @endif
</div>
