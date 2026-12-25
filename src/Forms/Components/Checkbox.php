<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Duo\Forms\Concerns\IsYesOrNo;
use Duo\Schemas\Components\Field;

/** Something to agree to. */
final class Checkbox extends Field
{
    use IsYesOrNo;

    protected string $view = 'duo::forms.checkbox';
}
