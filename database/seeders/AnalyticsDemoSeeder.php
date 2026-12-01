<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnalyticsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Analytics demo data is allowed only in local/testing.');
        }
        $products = Entry::products()->published()->limit(30)->get();
        if ($products->isEmpty()) {
            return;
        }
        if (DB::table('analytics_events')->exists()) {
            $this->command?->warn('Analytics table already contains events; no demo data added.');
            return;
        }
        $rate = Entry::getData('rate', 'latest');
        $pricing = app(\App\Services\Pricing::class);
        $campaigns = $pricing->activeCampaigns();
        $quotes = $products->mapWithKeys(fn ($product) => [$product->slug => $pricing->forProduct($product, $rate, $campaigns)]);
        $rows = [];
        for ($day = 29; $day >= 0; $day--) {
            for ($n = 0; $n < 12 + $day % 10; $n++) {
                $product = $products[($day + $n) % $products->count()];
                $quote = $quotes[$product->slug];
                $time = now()->subDays($day)->subMinutes($n * 5 + 2);
                $identity = ['visitor' => (string) Str::uuid(), 'visit' => (string) Str::uuid(),
                    'source' => ['direct', 'google', 'instagram'][$n % 3],
                    'device' => $n % 4 === 0 ? 'desktop' : 'mobile', 'created_at' => $time,
                    'campaign' => null, 'order_id' => null, 'page' => null, 'product' => null,
                    'category' => null, 'price' => null, 'gold_rate' => null, 'milligrams' => null];
                $rows[] = array_replace($identity, ['event' => 'page_view', 'page' => 'home']);
                $rows[] = array_replace($identity, ['event' => 'category_view', 'page' => 'catalog', 'category' => $product->data['category']]);
                $rows[] = array_replace($identity, ['event' => 'product_view', 'page' => 'product', 'category' => $product->data['category'],
                    'product' => $product->slug, 'price' => $quote['total'], 'gold_rate' => $quote['rate'], 'milligrams' => $product->data['milligrams']]);
                if ($n % 3 === 0) {
                    $rows[] = array_replace($identity, ['event' => 'add_to_cart', 'product' => $product->slug, 'category' => $product->data['category']]);
                }
                if ($n % 4 === 0) {
                    $rows[] = array_replace($identity, ['event' => 'size_guide_open', 'product' => $product->slug, 'category' => $product->data['category']]);
                }
            }
        }
        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('analytics_events')->insert($chunk);
        }
    }
}
