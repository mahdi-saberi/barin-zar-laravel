@php
    $guides = [
        'necklace' => [
            'methods' => ['neck' => ['دور گردن', 'متر نرم را دور پایهٔ گردن بگیرید. برای دیدن جای آویز، یک نخ به طول پیشنهادی دور گردن بگیرید و جلوی آینه با یقهٔ لباس امتحان کنید.', 'سانتی‌متر', 25, 65, 35]],
            'styles' => ['نزدیک گردن' => 3, 'حوالی ترقوه' => 10, 'افت بلندتر' => 20],
            'note' => 'جای آویز با قد، یقه و طول خود آویز تغییر می‌کند.',
        ],
        'earrings' => [
            'methods' => ['drop' => ['طول آویز دلخواه', 'جلوی آینه خط‌کش را از سوراخ گوش تا جایی که دوست دارید انتهای گوشواره قرار بگیرد نگه دارید.', 'میلی‌متر', 1, 120, 25]],
            'note' => 'طول را از محل اتصال تا انتها مقایسه کنید. برای استفادهٔ طولانی، وزن هر لنگه و نوع قفل را با گالری بررسی کنید.',
        ],
        'ring' => [
            'methods' => [
                'circumference' => ['دور انگشت', 'نوار کاغذی را دور انگشت بپیچید، محل اتصال را علامت بزنید و طول نوار را با خط‌کش بخوانید. نوار باید از بند انگشت هم عبور کند.', 'میلی‌متر', 40, 85, 54],
                'diameter' => ['قطر انگشتر', 'انگشتری که اندازه است روی خط‌کش بگذارید و فاصلهٔ دو لبهٔ داخلی را از وسط حلقه بخوانید.', 'میلی‌متر', 12.7, 27.1, 17.2],
            ],
            'note' => 'برای حلقه‌های پهن، تناسب را با گالری بررسی کنید.',
        ],
        'bracelet' => [
            'methods' => ['wrist' => ['دور مچ', 'متر نرم را دور مچ، روی محل قرارگیری دستبند بگیرید. متر روی پوست بنشیند و به مچ فشار نیاورد.', 'سانتی‌متر', 10, 30, 16]],
            'styles' => ['نزدیک مچ' => 1, 'راحت' => 1.5, 'آزاد' => 2.5],
            'note' => 'طول پیشنهادی برای مدل زنجیری است. اندازهٔ النگو به پهنای دست هم بستگی دارد.',
        ],
        'anklet' => [
            'methods' => ['ankle' => ['دور مچ پا', 'ایستاده، متر نرم را دور مچ پا در ارتفاعی که پابند می‌نشیند بگیرید. اندازه را بدون کشیدن متر بخوانید.', 'سانتی‌متر', 15, 40, 22]],
            'styles' => ['بالای قوزک' => 1, 'روی قوزک' => 2, 'افت آزاد' => 3],
            'note' => 'با کفشی که می‌خواهید بپوشید بررسی کنید قفل یا آویز به لبهٔ کفش گیر نکند.',
        ],
    ];
    $isSet = $productCategory === 'set';
    $fitGuides = $isSet ? $guides : array_intersect_key($guides, [$productCategory => true]);
@endphp
@if($fitGuides)
<section class="product-tool barin-fit" id="barin-fit" data-fit-category="{{ $productCategory }}" aria-labelledby="fit-title">
    <header class="fit-header" style="--fit-photo: url('{{ config('barin.catalog.collections.'.$productCategory.'.cover') }}')">
        <div>
            <span>{{ $categories[$productCategory] }}</span>
            <h2 id="fit-title">راهنمای هوشمند اندازه و تناسب</h2>
        </div>
    </header>
    <div class="product-tool-body">
        <div class="fit-dimensions">
            <strong>ابعاد این محصول</strong>
            <p>{{ ($data['dimensions'] ?? '') ?: 'ابعاد دقیق این محصول هنوز ثبت نشده است.' }}</p>
        </div>
        @if($isSet)
            <p class="fit-set-intro">برای هر قطعهٔ موجود در سرویس، اندازه را جداگانه بررسی کنید.</p>
        @endif
        @foreach($fitGuides as $type => $fit)
            <details class="fit-piece" data-fit-piece="{{ $type }}" @if($loop->first) open @endif @if($isSet) name="barin-fit-pieces" @endif>
                <summary>{{ $isSet ? $categories[$type] : 'روش اندازه‌گیری' }}</summary>
                @if(count($fit['methods']) > 1)
                    <div class="fit-choices" data-fit-choices role="group" aria-label="روش اندازه‌گیری انگشتر" hidden>
                        @foreach($fit['methods'] as $method => [$label])
                            <button type="button" class="tool-button" data-fit-choice="{{ $method }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                @endif
                <div class="fit-methods">
                    @foreach($fit['methods'] as $method => [$label, $instructions, $unit, $min, $max, $example])
                        <div class="fit-method" data-fit-method="{{ $method }}" data-fit-min="{{ $min }}" data-fit-max="{{ $max }}">
                            <p>{{ $instructions }}</p>
                            <div class="fit-controls" data-fit-controls hidden>
                                <label>
                                    <span>{{ $label }} ({{ $unit }})</span>
                                    <input type="text" inputmode="decimal" maxlength="8" autocomplete="off" placeholder="مثلاً {{ \Morilog\Jalali\CalendarUtils::convertNumbers(str_replace('.', '٫', (string) $example)) }}" data-fit-measure>
                                </label>
                                @isset($fit['styles'])
                                    <label>
                                        <span>نحوهٔ قرارگیری</span>
                                        <select data-fit-style>
                                            @foreach($fit['styles'] as $style => $allowance)
                                                <option value="{{ $allowance }}" @selected($loop->index === 1)>{{ $style }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                @endisset
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="fit-result" data-fit-result role="status" hidden>
                    <span data-fit-result-label>اندازهٔ خود را وارد کنید.</span>
                    <strong data-fit-result-value></strong>
                    <small data-fit-result-detail hidden></small>
                </div>
                @if($type === 'necklace')
                    <figure class="fit-neck-preview" data-fit-neck-preview>
                        <svg viewBox="0 0 280 124" aria-hidden="true">
                            <path class="fit-neck-outline" d="M105 8 V30 Q105 48 60 55 L25 75 M175 8 V30 Q175 48 220 55 L255 75"/>
                            <path data-fit-neck-position="3" d="M100 35 Q140 82 180 35"/>
                            <path data-fit-neck-position="10" d="M91 43 Q140 122 189 43"/>
                            <path data-fit-neck-position="20" d="M80 49 Q140 174 200 49"/>
                        </svg>
                        <figcaption>نمای تقریبی افت زنجیر<span data-fit-neck-caption></span></figcaption>
                    </figure>
                @endif
                <p class="tool-note">{{ $fit['note'] }}</p>
            </details>
        @endforeach
        <a class="tool-button fit-contact" href="tel:{{ $contact['dial'] }}">تأیید اندازه با گالری <span aria-hidden="true">←</span></a>
    </div>
</section>
@endif
