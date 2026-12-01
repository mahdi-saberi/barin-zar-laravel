<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\CommerceAnalytics;
use Illuminate\Http\Request;

final class AnalyticsEvent extends Controller
{
    public function __invoke(Request $request, CommerceAnalytics $analytics)
    {
        if (!$analytics->eligible($request)) {
            return response()->noContent();
        }
        $data = $request->validate([
            'event' => 'required|in:size_guide_open,price_details_open,product_image_view,contact_click',
            'product' => 'nullable|string|max:120',
        ]);
        $fields = [];
        if ($data['event'] !== 'contact_click') {
            $product = Entry::products()->published()->where('slug', $data['product'] ?? '')->firstOrFail();
            $fields = ['page' => 'product', 'product' => $product->slug, 'category' => $product->data['category'] ?? null];
        }
        $analytics->record($request, $data['event'], $fields);

        return response()->noContent();
    }
}
