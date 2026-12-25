<?php

declare(strict_types=1);

namespace Duo\Forms;

use Duo\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

/** A schema that fills in one record. */
final class Form extends Schema
{
    /**
     * Checks everything and saves the record: a new one, or the one the form has. Returns it.
     *
     * To save something else, or in another way, use the values that validate() returns.
     *
     * @throws ValidationException
     */
    public function save(): Model
    {
        $data = $this->validate();
        $class = $this->getModel() ?? throw new LogicException("Duo: {$this->getName()}() can't save, because it doesn't know what. Add ->model(Client::class), or use the values that validate() returns.");

        return $this->saveTo($this->getRecord() ?? new $class, $data);
    }
}
