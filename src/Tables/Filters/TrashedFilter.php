<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use Duo\Forms\Components\Select;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LogicException;

/** For models with SoftDeletes: without what was deleted, together with it, or only that. */
final class TrashedFilter extends Filter
{
    public static function make(string $name = 'deleted'): static
    {
        return new self($name);
    }

    public function getLabel(): string
    {
        return $this->getName() === 'deleted' ? __('duo::tables.deleted') : parent::getLabel();
    }

    /** @return array<string, string> */
    private function getOptions(): array
    {
        return ['with' => __('duo::tables.with_deleted'), 'only' => __('duo::tables.only_deleted')];
    }

    protected function makeField(): Field
    {
        return Select::make($this->getName())->options($this->getOptions())->placeholder(__('duo::tables.without_deleted'));
    }

    /** @param  Builder<Model>  $query */
    protected function change(Builder $query, mixed $state): void
    {
        $model = $query->getModel();

        if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            throw new LogicException('Duo: '.$this->describe().' needs a model with SoftDeletes, and '.$model::class.' has none.');
        }

        $query->withoutGlobalScope(SoftDeletingScope::class);

        if ($state === 'only') {
            $query->whereNotNull($model->qualifyColumn(method_exists($model, 'getDeletedAtColumn') ? $model->getDeletedAtColumn() : 'deleted_at'));
        }
    }

    protected function describeState(mixed $state): ?string
    {
        return is_string($state) ? $this->getOptions()[$state] ?? null : null;
    }
}
