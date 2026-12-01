<?php

namespace App\Services;

use App\Models\Entry;
use App\Support\StaffAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class CommerceAnalytics
{
    public function eligible(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return config('analytics.enabled')
            && !StaffAccess::allows($request->user(), 'dashboard')
            && $request->header('DNT') !== '1'
            && $request->header('Sec-GPC') !== '1'
            && $agent !== ''
            && !preg_match('/bot|crawl|spider|slurp|headless|preview|uptime|facebookexternalhit/i', $agent)
            && !str_contains(strtolower((string) $request->header('Purpose').' '.$request->header('Sec-Purpose')), 'prefetch');
    }

    private function identity(Request $request): array
    {
        $session = $request->session();
        $visitor = $request->cookie('barin_visitor') ?? $session->get('analytics.visitor');
        if (!is_string($visitor) || !Str::isUuid($visitor)) {
            $visitor = (string) Str::uuid();
        }
        if ($request->cookie('barin_visitor') !== $visitor) {
            Cookie::queue('barin_visitor', $visitor, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'lax');
        }
        $session->put('analytics.visitor', $visitor);
        $visit = $session->get('analytics.visit', []);
        if (($visit['last'] ?? 0) < now()->timestamp - 1800 || ($visit['visitor'] ?? null) !== $visitor) {
            $ref = parse_url((string) $request->header('referer'), PHP_URL_HOST);
            $ref = is_string($ref) && strcasecmp($ref, $request->getHost()) !== 0 && preg_match('/^[a-z0-9.-]{1,120}$/i', $ref) ? strtolower($ref) : 'direct';
            $source = $this->tag($request->query('utm_source')) ?: $ref;
            $visit = ['id' => (string) Str::uuid(), 'visitor' => $visitor, 'source' => $source,
                'campaign' => $this->tag($request->query('utm_campaign'))];
        }
        $visit['last'] = now()->timestamp;
        $session->put('analytics.visit', $visit);

        return ['visitor' => $visitor, 'visit' => $visit['id'], 'source' => $visit['source'], 'campaign' => $visit['campaign']];
    }

    private function tag(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $value) ? strtolower($value) : null;
    }

    public function record(Request $request, string $event, array $fields = []): void
    {
        try {
            if (!$this->eligible($request)) {
                return;
            }
            $agent = (string) $request->userAgent();
            $device = preg_match('/ipad|tablet|android(?!.*mobile)/i', $agent) ? 'tablet'
                : (preg_match('/mobile|iphone|android/i', $agent) ? 'mobile' : 'desktop');
            $row = $this->identity($request) + ['event' => $event, 'device' => $device, 'created_at' => now()] + $fields;
            if (isset($row['order_id'])) {
                DB::table('analytics_events')->insertOrIgnore($row);
            } else {
                DB::table('analytics_events')->insert($row);
            }
        } catch (Throwable $e) {
            // Analytics must not interrupt the storefront or checkout; do not log payloads.
            logger()->warning('Commerce analytics write failed', ['exception' => get_class($e)]);
        }
    }

    public function page(Request $request, string $mode, ?Entry $product, ?string $category, array $quotes, array $filters, ?int $results): void
    {
        if (!$request->isMethod('GET')) {
            return;
        }
        $event = match (true) {
            $mode === 'product' => 'product_view',
            $mode === 'catalog' && $category !== null => 'category_view',
            default => 'page_view',
        };
        $fields = ['page' => $mode, 'category' => $product?->data['category'] ?? $category];
        if ($product) {
            $quote = $quotes[$product->slug] ?? [];
            $fields += ['product' => $product->slug, 'price' => $quote['total'] ?? null,
                'gold_rate' => $quote['rate'] ?? null, 'milligrams' => $product->data['milligrams'] ?? null];
        }
        $this->record($request, $event, $fields);
        if ($mode === 'catalog' && filled($filters['q'] ?? null)) {
            // Never retain raw search text: it may contain customer personal information.
            $this->record($request, $results === 0 ? 'search_no_result' : 'search', ['page' => 'catalog', 'category' => $category]);
        }
    }
}
