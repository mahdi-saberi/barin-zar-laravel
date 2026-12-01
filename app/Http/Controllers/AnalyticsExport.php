<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsReport;
use App\Support\StaffAccess;
use Illuminate\Http\Request;

final class AnalyticsExport extends Controller
{
    public function __invoke(Request $request, AnalyticsReport $report)
    {
        abort_unless(StaffAccess::allows($request->user(), 'analytics'), 403);
        $rows = $report->build($request)['products'];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['شناسه', 'نام', 'دسته', 'بازدید', 'یکتا', 'سبد', 'حذف', 'راهنمای اندازه', 'جزئیات قیمت', 'گالری', 'فروش', 'مبلغ فروش (تومان)', 'میانگین قیمت مشاهده‌شده'], ',', '"', '');
            foreach ($rows as $row) {
                $safe = fn ($value) => is_string($value) && preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
                fputcsv($out, array_map($safe, [$row['slug'], $row['name'], $row['category'], $row['views'], $row['visitors'],
                    $row['carts'], $row['removals'], $row['sizes'], $row['prices'], $row['images'], $row['sold'], $row['amount'], $row['avg_price']]), ',', '"', '');
            }
            fclose($out);
        }, 'barin-analytics.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
