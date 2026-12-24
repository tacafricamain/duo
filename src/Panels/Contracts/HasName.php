<?php

declare(strict_types=1);

namespace Duo\Panels\Contracts;

/** For a user model whose name isn't in a column called "name". */
interface HasName
{
    public function panelName(): string;
}
