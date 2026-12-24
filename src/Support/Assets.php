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
        $look = Appearance::current();
        $color ??= $look->color();
        $nonce = Vite::cspNonce() === null ? '' : ' nonce="'.e(Vite::cspNonce()).'"';

        $html = '<link rel="stylesheet" href="'.e(self::url('duo.css')).'"'.$nonce.' data-navigate-track>';

        if (strtolower($color) !== Palette::DEFAULT) {
            $html .= "<style{$nonce}>".Palette::from($color)->css().'</style>';
        }

        if ($look->css() !== '') {
            $html .= "<style{$nonce}>".$look->css().'</style>';
        }

        // Runs before the page is drawn, so that a saved dark theme or collapsed menu doesn't flash.
        $html .= "<script{$nonce}>try{const d=document.documentElement.dataset;for(const k of['theme','nav']){const v=localStorage.getItem('duo-'+k);v&&!(k==='theme'&&'duoForced'in d)&&(d['duo'+k[0].toUpperCase()+k.slice(1)]=v)}}catch{}"
            // Remembers a tap that comes before duo.js, which then repeats it.
            ."addEventListener('click',window.duoTap=e=>{duoTap.on=e.target},true)</script>";

        $html .= '<script type="module" src="'.e(self::url('duo.js')).'"'.$nonce.' data-navigate-track></script>';

        foreach ($look->head as $extra) {
            $html .= $extra->toHtml();
        }

        return new HtmlString($html);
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
