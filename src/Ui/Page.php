<?php

declare(strict_types=1);

namespace Duo\Ui;

use Illuminate\Support\Number;
use Livewire\Component;
use Livewire\Livewire;

final class Page
{
    private const array RIGHT_TO_LEFT = ['ar', 'ckb', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi'];

    public static function direction(): string
    {
        return in_array(strtok(app()->getLocale(), '_-'), self::RIGHT_TO_LEFT, true) ? 'rtl' : 'ltr';
    }

    /** Whether a navigation link points to this page or to the section it is in. */
    public static function isCurrent(?string $href): bool
    {
        if ($href === null || (parse_url($href, PHP_URL_HOST) ?? request()->getHost()) !== request()->getHost()) {
            return false;
        }

        $path = trim((string) parse_url($href, PHP_URL_PATH), '/');
        $home = trim((string) parse_url(url('/'), PHP_URL_PATH), '/');

        return request()->is($path === '' ? '/' : $path) || ($path !== $home && request()->is("{$path}/*"));
    }

    /** 1,250 or 1.250, depending on the language. Laravel's helper needs the intl extension, which some hosts lack. */
    public static function number(int $number): string
    {
        return extension_loaded('intl') ? (string) Number::format($number, locale: app()->getLocale()) : number_format($number);
    }

    /** The Livewire component being drawn, if it can turn its own pages. */
    public static function paginates(): bool
    {
        $component = Livewire::current();

        return $component instanceof Component && method_exists($component, 'previousPage');
    }
}
