<?php

declare(strict_types=1);

namespace Duo\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Vite as ViteTags;
use Illuminate\Support\Facades\Vite;
use LogicException;

/** A stylesheet or script of your own, for the pages of a panel. */
final class Asset implements Htmlable
{
    private ?string $selector = null;

    private bool $module = true;

    /** @param  string|list<string>  $source */
    private function __construct(private readonly string $type, private readonly string|array $source, private readonly ?string $build = null) {}

    public static function css(string $url): self
    {
        return new self('css', $url);
    }

    public static function js(string $url): self
    {
        return new self('js', $url);
    }

    /** @param  string|list<string>  $entries Files that your app builds with Vite, such as resources/css/app.css */
    public static function vite(string|array $entries, ?string $buildDirectory = null): self
    {
        return new self('vite', $entries, $buildDirectory);
    }

    /** For an older script that can't be a module. */
    public function classic(): self
    {
        $this->module = false;

        return $this;
    }

    /** Downloads the script only once a page has something that matches this CSS selector. */
    public function when(string $selector): self
    {
        $this->type === 'js' || throw new LogicException('Duo: only a script can wait for a selector.');
        $this->selector = $selector;

        return $this;
    }

    public function toHtml(): string
    {
        if ($this->type === 'vite') {
            return (string) app(ViteTags::class)($this->source, $this->build)->toHtml();
        }

        $url = e((string) (is_array($this->source) ? $this->source[0] : $this->source));
        $nonce = Vite::cspNonce() === null ? '' : ' nonce="'.e(Vite::cspNonce()).'"';

        return match (true) {
            $this->type === 'css' => "<link rel=\"stylesheet\" href=\"{$url}\"{$nonce} data-navigate-track>",
            $this->selector !== null => "<meta name=\"duo-script\" content=\"{$url}\" data-when=\"".e($this->selector).'">',
            default => '<script '.($this->module ? 'type="module"' : 'defer')." src=\"{$url}\"{$nonce} data-navigate-track></script>",
        };
    }
}
