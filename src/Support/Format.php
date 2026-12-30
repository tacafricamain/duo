<?php

declare(strict_types=1);

namespace Duo\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/** Numbers, money and dates as people write them. Laravel's helpers need the intl extension, which some hosts lack. */
final class Format
{
    /** @param  int|null  $decimals  Without it, as many as there are, up to two */
    public static function number(int|float|string $number, ?int $decimals = null, ?string $locale = null): string
    {
        $number = is_string($number) ? (float) $number : $number;

        if (extension_loaded('intl')) {
            return (string) Number::format($number, $decimals, $decimals === null ? 2 : null, $locale ?? app()->getLocale());
        }

        $text = number_format((float) $number, $decimals ?? 2);

        return $decimals === null ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    /**
     * As PHP's date(), with the names of days and months in the language of the app. PHP knows the English ones itself,
     * many times faster than looking them up.
     */
    public static function date(CarbonInterface $date, string $format): string
    {
        return Str::startsWith($date->locale(), 'en') ? $date->format($format) : $date->translatedFormat($format);
    }

    /** @param  string  $currency  Three letters, such as "NGN" */
    public static function money(int|float|string $amount, string $currency, ?string $locale = null, ?int $decimals = null): string
    {
        $amount = (float) $amount;

        if (extension_loaded('intl')) {
            return (string) Number::currency($amount, $currency, $locale ?? app()->getLocale(), $decimals);
        }

        return ($amount < 0 ? '-' : '')."{$currency} ".number_format(abs($amount), $decimals ?? 2);
    }
}
