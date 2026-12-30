<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\CreateAction;
use Duo\Panels\Resources\Concerns\RemembersRecords;
use Duo\Support\Symbol;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Illuminate\Support\Str;

/** The list of a resource. What is in it, is in table() of the resource. */
class ListRecords extends ResourcePage
{
    use RemembersRecords;
    use WithTables;

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', ''), '/');
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::List);
    }

    /** The table of the resource. To change it for this page: return parent::table($table)->... */
    protected function table(Table $table): Table
    {
        return $this->getResource()::prepareTable($table, $this->parent, $this->duoParentKeys);
    }

    protected function getActions(): array
    {
        return [$this->getResource()::hasPage('create') ? CreateAction::make() : null];
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', Str::ucfirst($this->getResource()::getPluralLabel()));
    }

    protected function getBreadcrumbs(): array
    {
        $before = $this->getBreadcrumbsBefore();

        // A single one says no more than the title.
        return $before === [] ? [] : [...$before, $this->getBreadcrumb() => null];
    }
}
