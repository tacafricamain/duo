<?php

declare(strict_types=1);

namespace Duo\Panels;

use Closure;
use Duo\Panels\Panel\HasAccounts;
use Duo\Panels\Panel\HasAddress;
use Duo\Panels\Panel\HasContents;
use Duo\Panels\Panel\HasLook;
use Duo\Panels\Panel\HasNavigation;
use Duo\Panels\Panel\HasNotifications;
use Duo\Panels\Panel\HasResources;
use Duo\Schemas\Defaults;
use Duo\Support\Appearance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Traits\Conditionable;
use LogicException;

/**
 * One admin area: its address, who may enter, how it looks and what is in it.
 *
 * A panel is described once, when the app starts, and then shared by every request. It never remembers
 * anything about a visitor. Whatever depends on the visitor or the language can be given as a closure.
 */
final class Panel
{
    use Conditionable;
    use HasAccounts;
    use HasAddress;
    use HasContents;
    use HasLook;
    use HasNavigation;
    use HasNotifications;
    use HasResources;

    private bool $default = false;

    private function __construct(private string $id) {}

    public static function make(string $id = 'admin'): self
    {
        return (new self('admin'))->id($id);
    }

    /** The panel this request is for, or null outside of a panel. */
    public static function current(): ?self
    {
        return app(CurrentPanel::class)->panel;
    }

    /** A panel by its id, or without an id: the current one, or else the default. */
    public static function get(?string $id = null): self
    {
        return $id === null ? self::current() ?? app(PanelRegistry::class)->default() : app(PanelRegistry::class)->get($id);
    }

    /** @return array<string, self> */
    public static function all(): array
    {
        return app(PanelRegistry::class)->all();
    }

    /** Used in route names and folder names. Admin panels usually have the id "admin". */
    public function id(string $id): self
    {
        preg_match('/^[a-z][a-z0-9-]*$/', $id) || throw new LogicException("Duo: \"{$id}\" can't be a panel's id. Use small letters, digits and dashes, such as \"admin\".");
        $this->id = $id;

        return $this;
    }

    /** The panel that links and commands use when you don't name one. */
    public function default(bool $default = true): self
    {
        $this->default = $default;

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function isDefault(): bool
    {
        return $this->default;
    }

    /** Makes this the panel of the current request. */
    public function use(): void
    {
        app(CurrentPanel::class)->panel = $this;
        Auth::shouldUse($this->guard);

        $defaults = app(Defaults::class);
        $defaults->warnsAboutUnsavedChanges = $this->unsavedChangesAlerts;
        $defaults->revealsPasswords = $this->revealablePasswords;
        $defaults->navigates = $this->isSpa();
        $defaults->transactions = $this->databaseTransactions;

        $this->dress(Appearance::current());
    }

    /**
     * Texts and addresses can be closures, so that they can depend on the language or on the visitor.
     *
     * @template T
     *
     * @param  T|Closure(): T  $value
     * @return T
     */
    private function evaluate(mixed $value): mixed
    {
        return $value instanceof Closure ? $value() : $value;
    }
}
