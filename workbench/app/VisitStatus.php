<?php

declare(strict_types=1);

namespace Workbench\App;

enum VisitStatus: string
{
    case Planned = 'planned';
    case Arrived = 'arrived';
    case Done = 'done';
    case Missed = 'missed';

    public function label(): string
    {
        return ['planned' => 'Planned', 'arrived' => 'In the waiting room', 'done' => 'Done', 'missed' => 'Didn\'t come'][$this->value];
    }

    public function tone(): string
    {
        return ['planned' => 'primary', 'arrived' => 'warning', 'done' => 'success', 'missed' => 'error'][$this->value];
    }
}
