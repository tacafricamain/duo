<?php

declare(strict_types=1);

namespace Duo\Panels;

use Closure;
use InvalidArgumentException;
use LogicException;

/** Every panel of the app. They are only built when something asks for them. */
final class PanelRegistry
{
    /** @var list<Closure(): Panel> */
    private array $waiting = [];

    /** @var array<string, Panel> */
    private array $panels = [];

    /** @param  Closure(): Panel  $build */
    public function add(Closure $build): void
    {
        $this->waiting[] = $build;
    }

    /** @return array<string, Panel> */
    public function all(): array
    {
        while ($build = array_shift($this->waiting)) {
            $panel = $build();
            $id = $panel->getId();
            isset($this->panels[$id]) && throw new LogicException("Duo: two panels have the id \"{$id}\". Give one of them another with ->id().");
            $this->panels[$id] = $panel;
        }

        return $this->panels;
    }

    public function get(string $id): Panel
    {
        return $this->all()[$id] ?? throw new InvalidArgumentException("Duo: there is no panel called \"{$id}\". There ".($this->panels === [] ? 'are none' : 'is: '.implode(', ', array_keys($this->panels))).'.');
    }

    public function default(): Panel
    {
        $panels = $this->all();

        foreach ($panels as $panel) {
            if ($panel->isDefault()) {
                return $panel;
            }
        }

        return reset($panels) ?: throw new LogicException('Duo: this app has no panel yet. Make one with: php artisan duo:install');
    }
}
