<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

final class PersianFormat
{
    public static function number(int $value): string
    {
        return CalendarUtils::convertNumbers(number_format($value, 0, '.', '٬'));
    }

    public static function amount(int $value): string
    {
        return self::number((int) (round($value / 10_000) * 10_000));
    }

    public static function decimal(float $value, int $precision = 3): string
    {
        return CalendarUtils::convertNumbers(number_format($value, $precision, '٫', '٬'));
    }

    public static function measurement(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 1, '.', '٬'), '0'), '.');

        return CalendarUtils::convertNumbers(str_replace('.', '٫', $formatted));
    }

    public static function dateTime(?string $timestamp, string $format = 'Y/m/d H:i'): ?string
    {
        if (! $timestamp) {
            return null;
        }

        $timezone = 'Asia/Tehran';
        try {
            $local = CarbonImmutable::parse($timestamp, $timezone)->setTimezone($timezone);
        } catch (InvalidFormatException) {
            return null;
        }

        return CalendarUtils::convertNumbers(Jalalian::fromDateTime($local)->format($format));
    }
}
