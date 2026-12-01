@php
    $guides = [
        'ring' => ['دور انگشت را با نوار کاغذی بدون فشار اندازه بگیرید؛ نوار باید از بند انگشت نیز عبور کند.', 'دور انگشت (میلی‌متر)', 40, 85, 54],
        'bracelet' => ['دور مچ را با متر نرم در محل قرارگیری دستبند اندازه بگیرید. این راهنما برای دستبند زنجیری است، نه النگو.', 'دور مچ (سانتی‌متر)', 10, 30, 16],
        'anklet' => ['دور مچ پا را در محل قرارگیری پابند با متر نرم اندازه بگیرید.', 'دور مچ پا (سانتی‌متر)', 15, 40, 22],
        'necklace' => ['دور گردن را بدون فشار اندازه بگیرید. طول پیشنهادی به فرم بدن و محل آویز بستگی دارد.', 'دور گردن (سانتی‌متر)', 25, 65, 35],
        'earrings' => ['طول گوشواره را از محل اتصال تا انتهای آویز و عرض آن را در پهن‌ترین نقطه بررسی کنید. وزن و نوع قفل نیز در راحتی مؤثرند.'],
        'set' => ['اندازه هر قطعه نیم‌ست را جداگانه بررسی کنید؛ طول گردنبند، دور داخلی انگشتر یا طول دستبند و ابعاد گوشواره یکسان نیستند.'],
    ];
    $fit = $guides[$productCategory] ?? null;
@endphp
@if($fit)
<section class="barin-fit" data-fit-category="{{ $productCategory }}" aria-labelledby="fit-title">
    <h2 id="fit-title">راهنمای هوشمند اندازه و تناسب</h2>
    <p>{{ $fit[0] }}</p>
    @if(!empty($data['dimensions']))
        <p><strong>ابعاد ثبت‌شده محصول:</strong> {{ $data['dimensions'] }}</p>
    @else
        <p>ابعاد دقیق این محصول هنوز ثبت نشده است؛ برای تأیید اندازه با گالری تماس بگیرید.</p>
    @endif
    @if(isset($fit[1]))
        <div data-fit-controls hidden>
            <label for="fit-measure">{{ $fit[1] }}</label>
            <input id="fit-measure" data-fit-measure type="text" inputmode="decimal" maxlength="6" placeholder="{{ $fit[4] }}">
            @if($productCategory !== 'ring')
                <label for="fit-style">نوع قرارگیری</label>
                <select id="fit-style" data-fit-style>
                    <option value="close">نزدیک بدن</option>
                    <option value="normal" selected>معمولی</option>
                    <option value="loose">آزادتر</option>
                </select>
            @endif
            <p data-fit-result role="status">اندازه خود را وارد کنید.</p>
        </div>
    @endif
    @if($productCategory === 'necklace')
        <svg viewBox="0 0 280 150" role="img" aria-label="نمای شماتیک سه طول نسبی گردنبند؛ بدون مقیاس واقعی">
            <path d="M105 8 V30 Q105 48 60 55 L25 75 M175 8 V30 Q175 48 220 55 L255 75" fill="none" stroke="currentColor" stroke-width="2"/>
            <g fill="none" stroke-width="3">
                <path d="M100 35 Q140 82 180 35" stroke="#87643e"/>
                <path d="M91 43 Q140 122 189 43" stroke="#b99866"/>
                <path d="M80 49 Q140 174 200 49" stroke="#667789"/>
            </g>
            <g font-size="11" fill="currentColor"><text x="185" y="69">کوتاه</text><text x="192" y="99">متوسط</text><text x="201" y="130">بلند</text></g>
        </svg>
    @endif
    <small>پیشنهادها تقریبی هستند و به مدل، قفل و فرم بدن بستگی دارند. این راهنما اندازه واقعی محصول یا تضمین تناسب نیست.</small>
    <a href="tel:{{ $contact['dial'] }}">مشاوره اندازه با گالری</a>
</section>
@endif
