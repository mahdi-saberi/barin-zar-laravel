<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AnalyticsReport
{
    private const VIEWS = ['page_view', 'product_view', 'category_view'];

    public function build(Request $request): array
    {
        $days = $request->integer('days', 7);
        $days = in_array($days, [7, 30, 90], true) ? $days : 7;
        $today = CarbonImmutable::today('Asia/Tehran');
        $zone = config('app.timezone', 'UTC');
        $start = $today->subDays($days - 1);
        $end = $today->addDay();
        $from = $start->setTimezone($zone);
        $to = $end->setTimezone($zone);
        $base = DB::table('analytics_events')->where('created_at', '>=', $from)->where('created_at', '<', $to);
        $views = (clone $base)->whereIn('event', self::VIEWS);
        $counts = (clone $base)->selectRaw('event, count(*) as total')->groupBy('event')->pluck('total', 'event');
        $visitCount = (clone $views)->distinct()->count('visit');
        $visitors = (clone $views)->distinct()->count('visitor');
        $previousViews = DB::table('analytics_events')->where('created_at', '>=', $start->subDays($days)->setTimezone($zone))
            ->where('created_at', '<', $from)->whereIn('event', self::VIEWS)->count();

        $daily = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $daily[] = [
                'date' => $day->toDateString(),
                'views' => (clone $views)->where('created_at', '>=', $day->setTimezone($zone))
                    ->where('created_at', '<', $day->addDay()->setTimezone($zone))->count(),
            ];
        }

        // Real purchases are read from orders, never accepted from the browser.
        $sold = [];
        $sales = 0;
        $paidOrders = 0;
        foreach (Order::query()->whereIn('status', ['paid', 'fulfilled'])->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $to)->select(['id', 'lines', 'total'])->lazyById(500) as $order) {
            $sales += $order->total;
            $paidOrders++;
            foreach ($order->lines ?? [] as $line) {
                if (!isset($line['slug'])) {
                    continue;
                }
                $slug = $line['slug'];
                $sold[$slug] ??= ['units' => 0, 'amount' => 0, 'name' => $line['name'] ?? $slug];
                $sold[$slug]['units']++;
                $sold[$slug]['amount'] += (int) ($line['total'] ?? 0);
            }
        }

        $productRows = (clone $base)->whereNotNull('product')
            ->selectRaw("product, sum(case when event = 'product_view' then 1 else 0 end) as views,
                count(distinct case when event = 'product_view' then visitor end) as visitors,
                sum(case when event = 'add_to_cart' then 1 else 0 end) as carts,
                sum(case when event = 'remove_from_cart' then 1 else 0 end) as removals,
                sum(case when event = 'size_guide_open' then 1 else 0 end) as sizes,
                sum(case when event = 'price_details_open' then 1 else 0 end) as prices,
                sum(case when event = 'product_image_view' then 1 else 0 end) as images,
                avg(case when event = 'product_view' then price end) as avg_price")
            ->groupBy('product')->get()->keyBy('product');
        $catalog = Entry::products()->get()->keyBy('slug');
        $slugs = $catalog->keys()->merge($productRows->keys())->merge(array_keys($sold))->unique();
        $products = $slugs->map(function ($slug) use ($catalog, $productRows, $sold) {
            $data = $catalog->get($slug)?->data ?? [];
            $row = $productRows->get($slug);
            $sale = $sold[$slug] ?? [];
            return [
                'slug' => $slug, 'name' => $data['name'] ?? $sale['name'] ?? $slug,
                'category' => $data['category'] ?? null, 'stock' => $data['stock'] ?? null,
                'views' => (int) ($row->views ?? 0), 'visitors' => (int) ($row->visitors ?? 0),
                'carts' => (int) ($row->carts ?? 0), 'removals' => (int) ($row->removals ?? 0),
                'sizes' => (int) ($row->sizes ?? 0), 'prices' => (int) ($row->prices ?? 0),
                'images' => (int) ($row->images ?? 0), 'avg_price' => (int) ($row->avg_price ?? 0),
                'sold' => $sale['units'] ?? 0, 'amount' => $sale['amount'] ?? 0,
            ];
        });
        $sort = $request->query('sort', 'views');
        $sort = in_array($sort, ['views', 'visitors', 'carts', 'sold', 'amount', 'sizes'], true) ? $sort : 'views';
        $products = $products->sortByDesc($sort)->values();
        $categoryRows = (clone $base)->whereNotNull('category')
            ->selectRaw("category, sum(case when event = 'category_view' then 1 else 0 end) as category_views,
                sum(case when event = 'product_view' then 1 else 0 end) as product_views,
                count(distinct case when event in ('category_view','product_view') then visitor end) as visitors")
            ->groupBy('category')->get()->keyBy('category');
        $categories = collect(config('barin.categories'))->map(function ($name, $key) use ($categoryRows, $products) {
            $row = $categoryRows->get($key);
            return ['name' => $name, 'views' => (int) ($row->category_views ?? 0),
                'product_views' => (int) ($row->product_views ?? 0), 'visitors' => (int) ($row->visitors ?? 0),
                'sold' => $products->where('category', $key)->sum('sold')];
        })->sortByDesc('product_views');

        $group = fn ($field) => (clone $views)->whereNotNull($field)
            ->selectRaw("$field as label, count(*) as views, count(distinct visit) as visits")
            ->groupBy($field)->orderByDesc('views')->limit(30)->get();

        // Cohort: sessions with a page view in this period, and recorded ordered steps.
        $cohort = (clone $views)->selectRaw('visit, min(id) as first_view')->groupBy('visit');
        $step = function ($event, $prior, $column) use ($base) {
            return (clone $base)->joinSub($prior, 'prior', fn ($join) => $join->on('analytics_events.visit', '=', 'prior.visit'))
                ->where('analytics_events.event', $event)->whereColumn('analytics_events.id', '>', 'prior.'.$column)
                ->selectRaw('analytics_events.visit, min(analytics_events.id) as first_step')->groupBy('analytics_events.visit');
        };
        $productStep = (clone $base)->joinSub($cohort, 'prior', fn ($join) => $join->on('analytics_events.visit', '=', 'prior.visit'))
            ->where('analytics_events.event', 'product_view')->whereColumn('analytics_events.id', '>=', 'prior.first_view')
            ->selectRaw('analytics_events.visit, min(analytics_events.id) as first_step')->groupBy('analytics_events.visit');
        $cartStep = $step('add_to_cart', $productStep, 'first_step');
        $checkoutStep = $step('checkout_started', $cartStep, 'first_step');
        $checkoutOrders = (clone $base)->joinSub($cartStep, 'prior', fn ($join) => $join->on('analytics_events.visit', '=', 'prior.visit'))
            ->where('analytics_events.event', 'checkout_started')->whereColumn('analytics_events.id', '>', 'prior.first_step')
            ->select(['analytics_events.visit', 'analytics_events.order_id']);
        $paidVisits = DB::query()->fromSub($checkoutOrders, 'tracked')->join('orders', 'orders.id', '=', 'tracked.order_id')
            ->whereIn('orders.status', ['paid', 'fulfilled'])->where('orders.paid_at', '>=', $from)->where('orders.paid_at', '<', $to)
            ->distinct()->count('tracked.visit');
        $paymentVisits = DB::query()->fromSub($checkoutOrders, 'tracked')->join('payments', 'payments.order_id', '=', 'tracked.order_id')
            ->where('payments.created_at', '>=', $from)->where('payments.created_at', '<', $to)->distinct()->count('tracked.visit');
        $funnel = [
            'بازدید فروشگاه' => $visitCount,
            'مشاهده محصول' => DB::query()->fromSub($productStep, 'steps')->count(),
            'افزودن به سبد' => DB::query()->fromSub($cartStep, 'steps')->count(),
            'ثبت سفارش' => DB::query()->fromSub($checkoutStep, 'steps')->count(),
            'خرید موفق' => $paidVisits,
        ];

        $live = DB::table('analytics_events')->where('created_at', '>=', now()->subMinutes(5));
        $active = (clone $live)->distinct()->count('visit');
        $recent = (clone $live)->latest('id')->limit(15)->get(['event', 'product', 'category', 'created_at']);
        $weights = (clone $base)->where('event', 'product_view')->whereNotNull('milligrams')
            ->selectRaw("case when milligrams < 2000 then '1' when milligrams < 5000 then '2' when milligrams < 10000 then '3' else '4' end as bucket, count(*) as views")
            ->groupBy('bucket')->orderBy('bucket')->pluck('views', 'bucket');

        return [
            'days' => $days, 'sort' => $sort, 'daily' => $daily, 'counts' => $counts, 'totalViews' => $views->count(),
            'previousViews' => $previousViews, 'visitors' => $visitors, 'visitCount' => $visitCount, 'sales' => $sales,
            'paidOrders' => $paidOrders, 'products' => $products, 'categoryStats' => $categories,
            'sources' => $group('source'), 'devices' => $group('device'), 'campaigns' => $group('campaign'),
            'funnel' => $funnel, 'paymentVisits' => $paymentVisits, 'active' => $active, 'recent' => $recent,
            'weights' => $weights, 'paidVisits' => $paidVisits,
        ];
    }
}
