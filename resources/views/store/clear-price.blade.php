@php
    $rateDisplay = \App\Support\GoldRateDisplay::from($rate);
    $formatPrice = \App\Support\PersianFormat::number(...);
    $offset = 0;
    $gross = $quote['total'] + $quote['discount'];
    $priceParts = [
        'gold' => ['ارزش اصل طلا', 'وزن این قطعه به گرم × نرخ هر گرم طلای ۱۸ عیار.'],
        'labor' => ['اجرت ساخت', 'اجرت ثبت‌شده برای ساخت این قطعه.'],
        'profit' => ['سود فروشنده', 'درصد سود ثبت‌شده × مجموع ارزش اصل طلا و اجرت ساخت.'],
        'tax' => ['مالیات', 'درصد مالیات ثبت‌شده × مجموع اجرت و سود پس از کسر تخفیف.'],
        'discount' => ['تخفیف', 'تخفیف محصول یا کمپین، هرکدام بیشتر باشد، از مجموع اجرت و سود کسر می‌شود.'],
    ];
@endphp
<details class="product-tool barin-clear" id="barin-clear" name="product-tools" data-clear-price>
    <summary class="product-tool-summary">
        <svg class="product-tool-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3v9h9 M10 3.2a9 9 0 1 0 10.8 10.8 M15 3.5a8.6 8.6 0 0 1 5.5 5.5"/></svg>
        <span>
            <strong class="product-tool-title">قیمت شفاف برین زر</strong>
            <span data-quote-price @if(!$hasRate) hidden @endif><bdi data-quote-field="total">{{ $formatPrice($quote['total']) }}</bdi> تومان</span>
            <span data-quote-missing @if($hasRate) hidden @endif>در انتظار دریافت نرخ طلا</span>
        </span>
    </summary>
    <div class="product-tool-body">
        <div class="clear-rate">
            <div data-quote-price @if(!$hasRate) hidden @endif>
                <span>هر گرم طلای ۱۸ عیار</span>
                <strong><bdi data-quote-field="rate">{{ $formatPrice($quote['rate']) }}</bdi> تومان</strong>
                <time dir="ltr" data-clear-time @if($rateDisplay['datetime']) datetime="{{ $rateDisplay['datetime'] }}" @else hidden @endif>{{ $rateDisplay['updated'] }}</time>
                <small data-clear-source @if(!$rateDisplay['source']) hidden @endif>{{ $rateDisplay['source'] }}</small>
            </div>
            <button type="button" class="tool-button" data-clear-refresh hidden>به‌روزرسانی نرخ <span aria-hidden="true">↻</span></button>
            <p class="clear-feedback" data-clear-feedback role="status" hidden></p>
        </div>
        <div data-quote-price @if(!$hasRate) hidden @endif>
            <div class="clear-breakdown">
                <figure class="clear-chart">
                    <div class="clear-donut">
                        <svg width="160" height="160" viewBox="0 0 160 160" fill="none" stroke="#ae8242" stroke-width="13" aria-hidden="true">
                            <circle stroke="#ece5d8" class="clear-track" cx="80" cy="80" r="66"/>
                            @foreach(array_diff(array_keys($priceParts), ['discount']) as $key)
                                @php
                                    $share = $gross > 0 ? $quote[$key] / $gross * 100 : 0;
                                    $start = $offset;
                                    $offset += $share;
                                @endphp
                                <circle class="clear-part-{{ $key }}" cx="80" cy="80" r="66" pathLength="100"
                                    data-clear-segment="{{ $key }}" stroke-dasharray="{{ $share }} 100" stroke-dashoffset="{{ -$start }}"/>
                            @endforeach
                        </svg>
                        <div class="clear-donut-total">
                            <span>پیش از تخفیف</span>
                            <strong><bdi data-clear-gross>{{ $formatPrice($gross) }}</bdi></strong>
                            <span>تومان</span>
                        </div>
                    </div>
                    <figcaption class="clear-chart-label">سهم اجزا پیش از کسر تخفیف</figcaption>
                </figure>
                <div class="clear-parts">
                    @foreach($priceParts as $key => [$label, $explanation])
                        @php
                            $share = $gross > 0 ? $quote[$key] / $gross : 0;
                            $percent = \App\Support\PersianFormat::measurement($share * 100).'٪';
                        @endphp
                        <details class="clear-part-{{ $key }}" data-clear-part="{{ $key }}" name="barin-price-parts">
                            <summary>
                                <span class="clear-part-name">{{ $label }}</span>
                                <span class="clear-part-amount"><bdi>@if($key === 'discount')<span data-clear-minus @if(!$quote[$key]) hidden @endif>−</span>@endif<span data-quote-field="{{ $key }}">{{ $formatPrice($quote[$key]) }}</span></bdi> تومان</span>
                            </summary>
                            <p>
                                @if($key !== 'discount')
                                    <strong class="clear-part-share"><bdi data-clear-share="{{ $key }}">{{ $percent }}</bdi> از مبلغ پیش از تخفیف</strong>
                                @endif
                                {{ $explanation }}
                            </p>
                        </details>
                    @endforeach
                </div>
            </div>
            <p class="tool-note">قیمت محصول هنگام ثبت سفارش با آخرین نرخ بررسی می‌شود.</p>
        </div>
    </div>
</details>
