<?php

declare(strict_types=1);

namespace Duo\Support;

use Duo\Support\Colors\Palette;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use RuntimeException;

final class Assets
{
    /** What a page needs in its <head>: the stylesheet, your colours and the script. */
    public static function head(?string $color = null): HtmlString
    {
        $color ??= (string) config('duo.color', Palette::DEFAULT);
        $nonce = Vite::cspNonce() === null ? '' : ' nonce="'.e(Vite::cspNonce()).'"';

        $html = '<link rel="stylesheet" href="'.e(self::url('duo.css')).'"'.$nonce.' data-navigate-track>';

        if (strtolower($color) !== Palette::DEFAULT) {
            $html .= "<style{$nonce}>".Palette::from($color)->css().'</style>';
        }

        // Runs before the page is drawn, so that a saved dark theme or collapsed menu doesn't flash.
        $html .= "<script{$nonce}>try{for(const k of['theme','nav']){const v=localStorage.getItem('duo-'+k);v&&(document.documentElement.dataset['duo'+k[0].toUpperCase()+k.slice(1)]=v)}}catch{}</script>";

        return new HtmlString($html.'<script type="module" src="'.e(self::url('duo.js')).'"'.$nonce.' data-navigate-track></script>');
    }

    public static function url(string $file): string
    {
        $path = public_path("vendor/duo/{$file}");

        if (! is_file($path)) {
            throw new RuntimeException('Duo\'s assets are not published yet. Run: php artisan vendor:publish --tag=duo-assets --force');
        }

        // Browsers fetch it again after an update.
        return asset("vendor/duo/{$file}").'?v='.filemtime($path);
    }
}
