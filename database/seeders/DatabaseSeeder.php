<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['leaf', 'آویز برگ', 'necklace', 4000, 1],
            ['wave', 'دستبند موج', 'bracelet', 5500, 2],
            ['hoop', 'گوشواره بیضی', 'earrings', 2500, 3],
            ['ring', 'انگشتر گنبد', 'ring', 3000, null],
            ['petal-set', 'نیم‌ست گلبرگ', 'set', 7000, null],
            ['anklet', 'پابند سه‌آویز', 'anklet', 2000, null],
        ];
        $dimensions = [
            'necklace' => ['length' => 45, 'height' => 18],
            'bracelet' => ['length' => 18, 'width' => 8],
            'bangle' => ['diameter' => 61.5, 'width' => 11],
            'earrings' => ['height' => 24, 'width' => 12],
            'ring' => ['diameter' => 17.2, 'width' => 4],
            'anklet' => ['length' => 24, 'extension' => 3],
        ];
        // Keep the original six products and reuse their bundled photos for demo variants.
        $styles = [
            'مهتاب', 'باران', 'آفتاب', 'رویا', 'ترمه', 'نسیم', 'آوا', 'یلدا',
            'نگار', 'دریا', 'بهار', 'مانا', 'رها', 'مهر', 'نوا', 'پرنیان',
        ];
        for ($index = 0; $index < 100; $index++) {
            [$slug, $name, $category, $milligrams, $id] = $products[$index % count($products)];
            $imageSlug = $slug;
            $isVariant = $index >= count($products);
            $variant = intdiv($index, count($products));
            if ($isVariant) {
                $slug = sprintf('demo-%s-%02d', $category, $variant);
                $name .= ' طرح '.$styles[$variant - 1];
                $milligrams += $variant * 125;
            }
            $isBangle = $category === 'bracelet' && $variant === 2;
            if ($isBangle) {
                $name = 'النگوی گرد طرح '.$styles[$variant - 1];
            }
            if ($isBangle) { $category = 'bangle'; }
            $type = $category;
            $measurements = $type === 'set'
                ? ['necklace' => $dimensions['necklace'], 'earrings' => $dimensions['earrings']]
                : [$type => $dimensions[$type]];
            $alts = $id ? ['نمای محصول', 'روی مدل'] : ['نمای کامل', 'برش جزئیات'];
            $images = $id ? ["/assets/p{$id}.webp", "/assets/m{$id}.webp"] : ["/assets/{$imageSlug}.webp", "/assets/{$imageSlug}-detail.webp"];

            Entry::firstOrCreate(['kind' => 'product', 'slug' => $slug], [
                'product_dimensions' => $measurements,
                'data' => compact('name', 'category', 'milligrams') + [
                    'labor' => $isVariant ? 800000 + ($index % 12) * 150000 : 1600000,
                    'profit_bps' => 500, 'discount_bps' => $isVariant && $index % 5 === 0 ? 500 : 0,
                    'stock' => $isVariant ? 1 + ($index % 8) : 3, 'description' => 'طلای زرد ۱۸ عیار. نمونه نمایشی گالری برین‌زر.',
                    'images' => $isBangle ? ['/assets/bangle-demo.webp'] : $images,
                    'image_alts' => $isBangle ? ['تصویر نمونهٔ النگوی گرد'] : $alts,
                ],
            ]);
        }
        Entry::firstOrCreate(['kind' => 'page', 'slug' => 'home'], ['data' => [
            'name' => 'طلایی که با شما می‌ماند', 'description' => 'قطعه‌ی دلخواهتان را با دیدن جزئیات، عکس روی مدل و ریز قیمت انتخاب کنید.',
            'hero' => '/assets/barinzar-hero.webp', 'badge' => 'گالری طلای ۱۸ عیار · بازار تهران',
            'sections' => 'categories, products, campaigns, budget, guide',
        ]]);
        Entry::firstOrCreate(['kind' => 'page', 'slug' => 'guide'], ['data' => [
            'name' => 'راهنمای خرید', 'description' => 'وزن، اجرت و ریز قیمت را در صفحه هر قطعه ببینید. برای انتخاب سایز، مشخصات محصول و عکس روی مدل را کنار هم بررسی کنید.',
        ]]);
        Entry::firstOrCreate(['kind' => 'rate', 'slug' => 'latest'], ['data' => [
            'value' => 10500000, 'source' => 'sample', 'timestamp' => now()->toIso8601String(),
        ]]);
    }
}
