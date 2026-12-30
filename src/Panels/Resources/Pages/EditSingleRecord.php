<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Panels\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The only page of a resource with one record, such as the details of the company. If there is none yet, saving makes it.
 *
 * @template TModel of Model = Model
 *
 * @extends EditRecord<TModel>
 */
class EditSingleRecord extends EditRecord
{
    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', ''), '/');
    }

    /** @param  class-string<Resource>  $resource */
    public static function isOpenTo(string $resource, ?Model $record): bool
    {
        $record ??= $resource::query()->first();

        return static::canAccess() && ($record?->exists ? $resource::can(static::getAbility(), $record) : $resource::can('create'));
    }

    /** @return TModel */
    protected function findRecord(): Model
    {
        $resource = $this->getResource();

        /** @var TModel */
        return $resource::queryFor($this->parent)->first() ?? $resource::newRecord($this->parent);
    }

    protected function getActions(): array
    {
        return [];
    }

    protected function getCancelUrl(): ?string
    {
        return null;
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', $this->getResource()::getNavigationLabel());
    }

    protected function getBreadcrumbs(): array
    {
        $before = array_slice($this->getBreadcrumbsBefore(), 0, -1);

        return $before === [] ? [] : [...$before, Str::ucfirst($this->getTitle()) => null];
    }
}
