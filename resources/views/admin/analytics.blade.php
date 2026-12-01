@php
    $num = fn ($value) => \App\Support\PersianFormat::number((int) $value);
    $pct = fn ($a, $b) => $b ? \App\Support\PersianFormat::decimal(100 * $a / $b, 1).'٪' : '—';
    $maxDay = max(1, max(array_column($daily, 'views')));
    $labels = [
        'page_view' => 'بازدید صفحه', 'product_view' => 'مشاهده محصول', 'category_view' => 'مشاهده دسته',
        'search' => 'جست‌وجو', 'search_no_result' => 'جست‌وجوی بدون نتیجه',
        'add_to_cart' => 'افزودن به سبد', 'remove_from_cart' => 'حذف از سبد',
        'checkout_started' => 'ثبت سفارش', 'size_guide_open' => 'راهنمای اندازه',
        'price_details_open' => 'جزئیات قیمت', 'product_image_view' => 'گالری محصول', 'contact_click' => 'تماس',
    ];
@endphp
<link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('assets/analytics-admin.css') }}">
<section class="analytics-panel">
    <div class="analytics-toolbar">
        <p>آمار رفتار مشتریان و فروش واقعی · زمان ایران</p>
        <div class="analytics-actions">
            @foreach([7, 30, 90] as $period)
                <a class="admin-button {{ $days === $period ? 'admin-primary' : '' }}" href="{{ route('admin.index', ['tab' => 'analytics', 'days' => $period, 'sort' => $sort]) }}">{{ $num($period) }} روز</a>
            @endforeach
            <a class="admin-button" href="{{ route('admin.analytics.export', ['days' => $days, 'sort' => $sort]) }}">خروجی CSV محصولات</a>
        </div>
    </div>
    @if(!config('analytics.enabled'))
        <p class="notice">ثبت آمار جدید غیرفعال است؛ گزارش سفارش‌ها همچنان قابل مشاهده است.</p>
    @endif
    <div class="analytics-metrics">
        @foreach(['بازدید کل' => $totalViews, 'بازدیدکنندگان یکتا' => $visitors, 'نشست‌ها' => $visitCount, 'بازدید محصول' => $counts['product_view'] ?? 0, 'افزودن به سبد' => $counts['add_to_cart'] ?? 0, 'خرید موفق' => $paidOrders] as $label => $value)
            <div class="analytics-metric"><span>{{ $label }}</span><strong>{{ $num($value) }}</strong>
                @if($label === 'بازدید کل')
                    <small>دوره قبلی: {{ $num($previousViews) }}</small>
                @endif
            </div>
        @endforeach
        <div class="analytics-metric"><span>فروش پرداخت‌شده (تومان)</span><strong>{{ $num($sales) }}</strong></div>
        <div class="analytics-metric"><span>تبدیل نشست‌های رهگیری‌شده</span><strong>{{ $pct($paidVisits, $visitCount) }}</strong></div>
    </div>
    <div class="analytics-grid">
        <section class="admin-card">
            <h2>روند روزانه بازدید</h2>
            <div class="analytics-chart" role="img" aria-label="نمودار میله‌ای بازدید روزانه">
                @foreach($daily as $day)
                    <div class="analytics-day" title="{{ \App\Support\PersianFormat::dateTime($day['date'], 'Y/m/d') }}: {{ $num($day['views']) }}">
                        <i style="height:{{ max(1, 100 * $day['views'] / $maxDay) }}%"></i>
                    </div>
                @endforeach
            </div>
            <div class="analytics-axis"><span>{{ \App\Support\PersianFormat::dateTime($daily[0]['date'], 'Y/m/d') }}</span><span>{{ \App\Support\PersianFormat::dateTime($daily[count($daily)-1]['date'], 'Y/m/d') }}</span></div>
            <details><summary>جدول روزانه</summary>
                <div class="analytics-scroll"><table><thead><tr><th>روز</th><th>بازدید</th></tr></thead><tbody>
                @foreach($daily as $day)<tr><td>{{ \App\Support\PersianFormat::dateTime($day['date'], 'Y/m/d') }}</td><td>{{ $num($day['views']) }}</td></tr>@endforeach
                </tbody></table></div>
            </details>
        </section>
        <section class="admin-card">
            <h2>قیف خرید</h2>
            <p class="analytics-note">نشست‌هایی که مراحل را به ترتیب طی کرده‌اند؛ خرید واقعی از سفارش پرداخت‌شده محاسبه می‌شود.</p>
            @foreach($funnel as $label => $value)
                <div class="analytics-bar-row"><span>{{ $label }}</span><b>{{ $num($value) }} · {{ $pct($value, $visitCount) }}</b></div>
                <div class="analytics-bar"><i style="width:{{ $visitCount ? 100 * $value / $visitCount : 0 }}%"></i></div>
            @endforeach
            <p class="analytics-note">نشست‌های دارای تلاش پرداخت بانکی: {{ $num($paymentVisits) }} (پرداخت دستی ممکن است بدون این مرحله باشد.)</p>
        </section>
    </div>
    <section class="admin-card">
        <h2>عملکرد دسته‌بندی‌ها</h2>
        <div class="analytics-scroll"><table><thead><tr><th>دسته</th><th>بازدید صفحه دسته</th><th>بازدید کالا</th><th>بازدیدکننده یکتا</th><th>قطعه فروخته‌شده</th></tr></thead><tbody>
            @foreach($categoryStats as $row)
                <tr><td>{{ $row['name'] }}</td><td>{{ $num($row['views']) }}</td><td>{{ $num($row['product_views']) }}</td><td>{{ $num($row['visitors']) }}</td><td>{{ $num($row['sold']) }}</td></tr>
            @endforeach
        </tbody></table></div>
    </section>
    <section class="admin-card">
        <div class="analytics-toolbar"><h2>عملکرد محصولات</h2>
            <form method="get" action="{{ route('admin.index', [], false) }}">
                <input type="hidden" name="tab" value="analytics"><input type="hidden" name="days" value="{{ $days }}">
                <label>مرتب‌سازی <select name="sort">
                    @foreach(['views'=>'بازدید','visitors'=>'بازدیدکننده','carts'=>'افزودن به سبد','sold'=>'فروش','amount'=>'مبلغ فروش','sizes'=>'راهنمای سایز'] as $key=>$label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select></label><button class="admin-button">اعمال</button>
            </form>
        </div>
        <p class="analytics-note">فروش و بازدید مستقل‌اند؛ نسبت فروش به بازدید، نرخ تبدیل منتسب به بازدیدکننده نیست. گزارش شامل کالاهای بدون بازدید نیز هست.</p>
        <div class="analytics-scroll"><table><thead><tr><th>محصول</th><th>بازدید</th><th>یکتا</th><th>سبد</th><th>حذف</th><th>سایز</th><th>قیمت</th><th>گالری</th><th>فروش</th><th>مبلغ فروش (تومان)</th><th>میانگین قیمت مشاهده‌شده</th></tr></thead><tbody>
            @forelse($products as $row)
                <tr><td>{{ $row['name'] }}<small>{{ $row['slug'] }}</small>@if($row['views'] >= 20 && !$row['sold'])<small class="analytics-warning">پربازدید بدون فروش</small>@endif</td>
                    @foreach(['views','visitors','carts','removals','sizes','prices','images','sold','amount','avg_price'] as $field)<td>{{ $num($row[$field]) }}</td>@endforeach
                </tr>
            @empty <tr><td colspan="11">هنوز محصولی وجود ندارد.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
    <div class="analytics-grid">
        @foreach(['منابع ورودی' => $sources, 'دستگاه‌ها' => $devices, 'کمپین‌ها (UTM)' => $campaigns] as $heading => $rows)
            <section class="admin-card"><h2>{{ $heading }}</h2>
                <div class="analytics-scroll"><table><thead><tr><th>عنوان</th><th>بازدید</th><th>نشست</th></tr></thead><tbody>
                @forelse($rows as $row)<tr><td><bdi>{{ ['direct'=>'مستقیم','mobile'=>'موبایل','desktop'=>'دسکتاپ','tablet'=>'تبلت'][$row->label] ?? $row->label }}</bdi></td><td>{{ $num($row->views) }}</td><td>{{ $num($row->visits) }}</td></tr>
                @empty<tr><td colspan="3">هنوز داده‌ای ثبت نشده است.</td></tr>@endforelse
                </tbody></table></div>
            </section>
        @endforeach
        <section class="admin-card"><h2>تقاضا بر اساس وزن طلا</h2>
            @foreach(['1'=>'کمتر از ۲ گرم','2'=>'۲ تا کمتر از ۵ گرم','3'=>'۵ تا کمتر از ۱۰ گرم','4'=>'۱۰ گرم و بیشتر'] as $key=>$label)
                <div class="analytics-bar-row"><span>{{ $label }}</span><b>{{ $num($weights[$key] ?? 0) }}</b></div>
                <div class="analytics-bar"><i style="width:{{ $weights->sum() ? 100 * ($weights[$key] ?? 0) / $weights->sum() : 0 }}%"></i></div>
            @endforeach
            <p>جست‌وجو: {{ $num(($counts['search'] ?? 0) + ($counts['search_no_result'] ?? 0)) }} · بدون نتیجه: {{ $num($counts['search_no_result'] ?? 0) }}</p>
        </section>
    </div>
    <section class="admin-card" id="analytics-live">
        <div class="analytics-toolbar"><h2><span class="analytics-live-dot"></span> نبض فروشگاه · {{ $num($active) }} نشست فعال در ۵ دقیقه اخیر</h2>
            <a class="admin-button" href="{{ route('admin.index', ['tab' => 'analytics', 'days' => $days, 'sort' => $sort]) }}#analytics-live">به‌روزرسانی</a>
            <label><input type="checkbox" id="analytics-auto-refresh"> تازه‌سازی خودکار (۳۰ ثانیه)</label>
        </div>
        <div class="analytics-scroll"><table><thead><tr><th>زمان</th><th>رویداد</th><th>محصول / دسته</th></tr></thead><tbody>
            @forelse($recent as $row)<tr><td>{{ \App\Support\PersianFormat::dateTime($row->created_at) }}</td><td>{{ $labels[$row->event] ?? $row->event }}</td><td>{{ $row->product ?? $categories[$row->category] ?? '—' }}</td></tr>
            @empty <tr><td colspan="3">در پنج دقیقه اخیر رویدادی ثبت نشده است.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</section>
<script defer src="{{ \App\Support\AssetUrl::versioned('assets/analytics-admin.js') }}"></script>
