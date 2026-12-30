<?php

declare(strict_types=1);

namespace Duo\Schemas\Views;

/**
 * Keeps track of what is on the page, so that a change to one field sends only what looks different because of it.
 *
 * Every component gets marks around it, in the form that Livewire uses for its islands. A fingerprint of each goes along
 * in Livewire's own snapshot. After a change the fingerprints are compared, and only the components that differ are
 * drawn and sent. Nobody has to say which field depends on which.
 */
final class Drawing
{
    private const string HIDDEN = '0';

    /** @var array<string, true> */
    private array $drawn = [];

    /** @param  bool  $isLive  Without live fields nothing changes on its own, and the marks aren't needed */
    public function __construct(private readonly bool $isLive) {}

    public function wrap(string $token, string $html): string
    {
        $this->drawn[$token] = true;

        return $this->isLive ? "<!--[if FRAGMENT:type=duo|token={$token}|mode=morph]><![endif]-->{$html}<!--[if ENDFRAGMENT:type=duo|token={$token}|mode=morph]><![endif]-->" : $html;
    }

    /**
     * What to remember about the page.
     *
     * @return array<string, string> By token. With a dash in front if someone drew it by hand
     */
    public function fingerprints(ComponentView $root): array
    {
        $all = [$root->token => $root->fingerprint()];

        foreach ($root->getSlots() as $token => $child) {
            $all += $child === null ? [$token => self::HIDDEN] : $this->fingerprints($child);
        }

        foreach ($all as $token => $fingerprint) {
            if (! isset($this->drawn[$token]) && ! str_starts_with($fingerprint, '-')) {
                $all[$token] = "-{$fingerprint}";
            }
        }

        return $all;
    }

    /**
     * What looks different now, drawn. Null if that can't be told, and the whole page has to be drawn again.
     *
     * @param  array<string, string>  $known
     * @return list<string>|null
     */
    public function changes(ComponentView $component, array $known): ?array
    {
        $was = $known[$component->token] ?? '-';

        if (ltrim($was, '-') !== $component->fingerprint()) {
            return str_starts_with($was, '-') ? null : [$component->toHtml()];
        }

        $changes = [];
        $by = str_starts_with($was, '-');

        if (! $by) {
            $this->drawn[$component->token] = true;
        }

        foreach ($component->getSlots() as $token => $child) {
            if ($child !== null) {
                $found = $this->changes($child, $known);
            } else {
                $was = $known[$token] ?? '-';
                $found = ltrim($was, '-') === self::HIDDEN ? [] : (str_starts_with($was, '-') ? null : [$this->wrap((string) $token, '')]);

                if (! str_starts_with($was, '-')) {
                    $this->drawn[$token] = true;
                }
            }

            if ($found === null) {
                return null;
            }

            $changes = [...$changes, ...$found];
        }

        return $changes;
    }
}
