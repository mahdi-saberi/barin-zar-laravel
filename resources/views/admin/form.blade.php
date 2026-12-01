@php
    $groups = match ($kind) {
        'product' => [
            'مشخصات محصول' => ['name', 'category', 'description', 'published'],
            'موجودی و قیمت‌گذاری' => ['stock', 'milligrams', 'labor', 'profit_bps', 'discount_bps'],
            'عکس و ویدئو' => ['media'],
        ],
        'page' => [
            'محتوای صفحه' => ['name', 'description', 'hero'],
            'چیدمان صفحه اصلی' => ['badge', 'button', 'products_heading', 'budget_heading', 'budget_low', 'budget_high', 'guide_heading', 'guide_text', 'guide_image', 'sections'],
        ],
        'campaign' => [
            'محتوا و جایگاه' => ['name', 'description', 'image', 'link', 'placement', 'product', 'theme'],
            'زمان‌بندی و تخفیف' => ['start', 'end', 'discount_bps'],
        ],
        'settings' => [
            'مشخصات فروشگاه' => ['brand', 'footer', 'tax_bps'],
            'اتصال نرخ طلا' => ['rate_url', 'rate_path', 'rate_unit', 'rate_token'],
            'اتصال استودیوی تصویر' => ['ai_url', 'ai_model', 'ai_token'],
        ],
        default => ['اطلاعات سئو' => array_keys($fields)],
    };
    $entry = $entry ?? null;
    if ($kind === 'page' && $entry?->slug !== 'home') {
        unset($groups['چیدمان صفحه اصلی']);
    }
@endphp

@if($kind === 'seo')
    <section class="admin-card admin-seo-preview" aria-label="پیش‌نمایش نتیجه جست‌وجو">
        <h2>پیش‌نمایش نتیجه جست‌وجو</h2>
        <strong id="snippet-title"></strong>
        <p id="snippet-description"></p>
        <small id="seo-checks"></small>
    </section>
@endif

<form class="admin-edit-form" method="post" action="{{ route('admin.save', $kind, false) }}" @if($kind === 'seo') data-seo-form @endif @if($kind === 'product' && !$entry) data-new-product @endif>
    @csrf
    @if($kind === 'settings')
        <input type="hidden" name="slug" value="store">
    @elseif($entry)
        <input type="hidden" name="edit" value="{{ $entry->slug }}">
        @if($kind === 'product')
            <input type="hidden" name="original_stock" value="{{ is_scalar(old('original_stock')) ? old('original_stock') : $record['stock'] }}">
        @endif
    @endif

    @foreach($groups as $legend => $names)
        <fieldset class="admin-card admin-fieldset">
            <legend>{{ $legend }}</legend>
            <div class="admin-fields">
                @if($loop->first && $kind === 'product')
                    @if($entry)
                        <label>شناسهٔ یکتای محصول
                            <input dir="ltr" value="{{ $entry->slug }}" readonly>
                        </label>
                    @else
                        <div class="admin-product-id"><span>شناسهٔ یکتای محصول</span><small>با اولین ذخیره به‌صورت خودکار ثبت می‌شود.</small></div>
                    @endif
                @elseif($loop->first && $kind !== 'settings')
                    @php($slugValue = $entry?->slug ?? old('slug', $newSlug))
                    <label>شناسه یکتا
                        <input dir="ltr" name="slug" value="{{ is_string($slugValue) ? $slugValue : '' }}" @readonly($entry !== null) required maxlength="{{ $kind === 'seo' ? 98 : 90 }}" pattern="[A-Za-z0-9_\-]+">
                        @if($kind === 'seo')
                            <small>صفحه اصلی <bdi>home</bdi>، ویترین <bdi>catalog</bdi>، دسته <bdi>category-ring</bdi>، محصول <bdi>product-leaf</bdi></small>
                        @elseif(!$entry)
                            <small>حروف لاتین، عدد، خط تیره و زیرخط. این شناسه در نشانی صفحه استفاده می‌شود.</small>
                        @endif
                    </label>
                @endif
                @if($kind === 'product' && in_array('labor', $names) && \App\Support\StaffAccess::allows(auth()->user(), 'settings'))
                    @php
                        $currentRate = \App\Models\Entry::getData('rate', 'latest')['value'] ?? 0;
                        $pricing = app(\App\Services\Pricing::class);
                        $taxBps = $pricing->taxBps();
                        $promoBps = $pricing->activeCampaigns()->filter(fn ($campaign) => empty($campaign->data['product']) || ($entry && $campaign->data['product'] === $entry->slug))->max(fn ($campaign) => $campaign->data['discount_bps']) ?? 0;
                    @endphp
                    <section class="admin-field-wide admin-card" data-live-price data-rate="{{ $currentRate }}" data-tax="{{ $taxBps }}" data-promo="{{ $promoBps }}">
                        <h3>پیش‌نمایش زنده قیمت (تومان)</h3>
                        <p>نرخ هر گرم: <bdi>{{ \App\Support\PersianFormat::number((int) $currentRate) }}</bdi> · مالیات: {{ \App\Support\PersianFormat::measurement($taxBps / 100) }}٪</p>
                        <dl>
                            @foreach(['gold' => 'ارزش طلای خام', 'labor' => 'اجرت ساخت', 'cost' => '🔒 بهای تمام‌شده', 'profit' => 'سود فروشنده', 'discount' => 'تخفیف از سود', 'tax' => 'مالیات', 'total' => 'قیمت نهایی فروش'] as $key => $label)
                                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0">
                                    <dt>{{ $label }}</dt><dd style="margin:0"><bdi data-live-part="{{ $key }}">—</bdi></dd>
                                </div>
                            @endforeach
                        </dl>
                        <small>تخفیف فقط از سود کسر می‌شود؛ مالیات بر اجرت ساخت و سود پس از تخفیف محاسبه می‌شود. مبلغ پیش‌نمایش ذخیره نمی‌شود.</small>
                    </section>
                    <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const panel = document.querySelector('[data-live-price]');
                        if (!panel) return;
                        const form = panel.closest('form');
                        const format = new Intl.NumberFormat('fa-IR');
                        const read = name => {
                            const field = form.elements.namedItem(name);
                            const value = Number(field?.value);
                            return Number.isSafeInteger(value) && value >= 0 ? value : null;
                        };
                        const update = () => {
                            const rate = Number(panel.dataset.rate);
                            const weight = read('milligrams'), labor = read('labor');
                            const profitBps = read('profit_bps'), discountBps = read('discount_bps');
                            const outputs = panel.querySelectorAll('[data-live-part]');
                            if (!rate || [weight, labor, profitBps, discountBps].includes(null) || profitBps > 10000 || discountBps > 10000) {
                                outputs.forEach(el => el.textContent = '—');
                                return;
                            }
                            const gold = Math.floor((rate * weight + 500) / 1000);
                            const cost = gold + labor;
                            const profit = Math.floor((cost * profitBps + 5000) / 10000);
                            const discount = Math.floor(profit * Math.max(discountBps, Number(panel.dataset.promo)) / 10000);
                            const tax = Math.floor(((labor + profit - discount) * Number(panel.dataset.tax) + 5000) / 10000);
                            const total = cost + profit - discount + tax;
                            const parts = {gold, labor, cost, profit, discount: -discount, tax, total};
                            outputs.forEach(el => el.textContent = format.format(parts[el.dataset.livePart]));
                        };
                        form.addEventListener('input', update);
                        form.addEventListener('change', update);
                        update();
                    });
                    </script>
                @endif
                @foreach($names as $name)
                    @include('admin.field', ['field' => $fields[$name]])
                    @if($kind === 'product' && $name === 'category')
                        @include('admin.product-dimensions')
                    @endif
                @endforeach
            </div>
        </fieldset>
    @endforeach
    <div class="admin-actions admin-form-actions">
        <button class="admin-button admin-primary" type="submit" data-save-entry>ذخیره تغییرات</button>
        @if($entry && in_array($kind, ['product', 'page'], true))
            @php($seoSlug = $kind === 'product' ? 'product-'.$entry->slug : $entry->slug)
            <a class="admin-button" href="{{ route('admin.index', ['tab' => 'seo', 'create' => 1, 'slug' => $seoSlug]) }}">تنظیم سئو</a>
        @endif
        @if($kind !== 'settings')
            <a class="admin-text-link" href="{{ route('admin.index', ['tab' => $kind]) }}">بازگشت به فهرست</a>
        @endif
    </div>
</form>

@if($entry && ($kind === 'seo' || $kind === 'campaign' || ($kind === 'page' && !in_array($entry->slug, $corePages, true))))
    <details class="admin-card admin-delete">
        <summary>حذف این مورد</summary>
        <form method="post" action="{{ route('admin.entries.destroy', ['kind' => $kind, 'slug' => $entry->slug], false) }}">
            @csrf
            @method('DELETE')
            <p>«{{ $record['name'] ?? $record['title'] ?? $entry->slug }}» حذف شود؟</p>
            <button class="admin-button admin-danger" type="submit">تأیید حذف</button>
        </form>
    </details>
@endif
