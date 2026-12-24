<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Panel;

use function Laravel\Prompts\select;

/** For commands with a --panel option. */
trait ChoosesPanel
{
    /** The panel from --panel, the only one, or the one that is chosen. */
    private function panel(): ?Panel
    {
        $panels = Panel::all();
        $id = $this->option('panel');

        if ($panels === []) {
            $this->components->error('There is no panel yet. Make one with: php artisan duo:install');

            return null;
        }

        if ($id === null && count($panels) > 1 && $this->input->isInteractive()) {
            $id = (string) select('Which panel is it for?', array_keys($panels), Panel::get()->getId());
        }

        if ($id !== null && ! isset($panels[$id])) {
            $this->components->error("There is no panel called \"{$id}\". There is: ".implode(', ', array_keys($panels)).'.');

            return null;
        }

        return Panel::get($id);
    }
}
