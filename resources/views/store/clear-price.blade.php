@php
    $rateDisplay = \App\Support\GoldRateDisplay::from($rate);
    $formatPrice = \App\Support\PersianFormat::number(...);
    $gross = $quote['total'] + $quote['discount'];
    $priceParts = [
        'gold' => ['ارزش اصل طلا', 'وزن این قطعه به گرم × نرخ هر گرم طلای ۱۸ عیار.'],
        'labor' => ['اجرت ساخت', 'اجرت ثبت‌شده برای ساخت این قطعه.'],
        'profit' => ['سود فروشنده', 'درصد سود ثبت‌شده × مجموع ارزش اصل طلا و اجرت ساخت.'],
        'tax' => ['مالیات', 'درصد مالیات ثبت‌شده × مجموع اجرت و سود پس از کسر تخفیف.'],
        'discount' => ['تخفیف', 'تخفیف محصول یا کمپین، هرکدام بیشتر باشد، از مجموع اجرت و سود کسر می‌شود.'],
    ];
@endphp
<section class="product-tool barin-clear" id="barin-clear" aria-labelledby="barin-clear-title" data-clear-price>
    <header class="clear-header">
        <h2 id="barin-clear-title">قیمت شفاف برین زر</h2>
        <div class="clear-payable" data-quote-price @if(!$hasRate) hidden @endif>
            <span>قیمت نهایی محصول</span>
            <div><strong><bdi data-quote-field="total">{{ $formatPrice($quote['total']) }}</bdi></strong> تومان</div>
        </div>
        <p data-quote-missing @if($hasRate) hidden @endif>در انتظار دریافت نرخ طلا</p>
    </header>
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
            <p class="clear-chart-label">سهم اجزا پیش از کسر تخفیف</p>
            <div class="clear-price-bar" aria-hidden="true">
                @foreach(array_diff(array_keys($priceParts), ['discount']) as $key)
                    <span class="clear-part-{{ $key }}" data-clear-segment="{{ $key }}" style="flex-grow: {{ $quote[$key] }}"></span>
                @endforeach
            </div>
            <div class="clear-parts">
                @foreach($priceParts as $key => [$label, $explanation])
                    @php
                        $share = $gross > 0 ? $quote[$key] / $gross : 0;
                        $percent = \Morilog\Jalali\CalendarUtils::convertNumbers(str_replace('.', '٫', (string) round($share * 100, 1))).'٪';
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
            <p class="tool-note">قیمت محصول هنگام ثبت سفارش با آخرین نرخ بررسی می‌شود.</p>
        </div>
    </div>
</section>
