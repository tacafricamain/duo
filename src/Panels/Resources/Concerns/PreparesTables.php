<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Concerns;

use Duo\Actions\Action;
use Duo\Actions\CreateAction;
use Duo\Actions\EditAction;
use Duo\Actions\ViewAction;
use Duo\Forms\Form;
use Duo\Panels\Panel;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Gives the table and the buttons of a resource what they need, so that EditAction::make() is enough. */
trait PreparesTables
{
    /**
     * @internal
     *
     * @param  array<string, mixed>  $parents  What is in the address before the slug: the records it belongs to
     */
    final public static function prepareTable(Table $table, ?Model $parent, array $parents): Table
    {
        $table->label(static::getLabel(), static::getPluralLabel())
            ->recordTitle(fn (Model $record): string => static::getRecordTitle($record));

        static::needsPolicy() || $table->withoutPolicy();
        $table = static::table($table);
        // After table(), because nothing in there may show a record that query() leaves out. To add to it: modifyQuery().
        $table->hasRows() || $table->query(fn () => static::queryFor($parent));

        foreach ($table->getAllActions() as $action) {
            static::prepareAction($action, $parent, $parents);
        }

        if (! $table->hasRowClick()) {
            self::openRowsOf($table, $parents);
        }

        $view = static::getOwnView('table');
        $view === null || $table->hasCustomView() || $table->customView($view);

        return $table;
    }

    /**
     * Where a click on a row goes: to the page of the record, or else to the dialog that shows the most of it.
     *
     * @param  array<string, mixed>  $parents
     */
    private static function openRowsOf(Table $table, array $parents): void
    {
        $pages = array_values(array_filter(['view', 'edit'], static::hasPage(...)));

        if ($pages !== []) {
            $table->rowUrl(function (Model $record) use ($pages, $parents): ?string {
                $page = self::canReach($record) ? array_find($pages, fn (string $page): bool => self::getPageClass($page)::isOpenTo(static::class, $record)) : null;

                return $page === null ? null : static::getUrl($page, [...$parents, 'record' => $record]);
            });

            return;
        }

        foreach ([ViewAction::class, EditAction::class] as $class) {
            $action = array_find($table->getAllActions('row'), fn (Action $action): bool => $action instanceof $class);

            if ($action !== null) {
                $table->rowAction($action->getName());

                return;
            }
        }
    }

    /** Whether the pages about one record find this one. */
    private static function canReach(?Model $record): bool
    {
        return static::findsDeleted() || $record === null || ! method_exists($record, 'trashed') || ! $record->trashed();
    }

    /**
     * An action that doesn't say what it does leads to the page for it. If there is none, it opens a dialog with the form.
     *
     * @internal
     *
     * @param  array<string, mixed>  $parents
     */
    final public static function prepareAction(Action $action, ?Model $parent, array $parents): void
    {
        $action->about(static::getModel(), static::getLabel());
        static::needsPolicy() || $action->withoutPolicy();

        $page = match (true) {
            $action->getModel() !== static::getModel(), ! $action->isBlank() => null,
            $action instanceof CreateAction => 'create',
            $action instanceof EditAction => 'edit',
            $action instanceof ViewAction => 'view',
            default => null,
        };

        if ($page === null) {
            return;
        }

        if (static::hasPage($page)) {
            $action->onlyIf(fn (?Model $record): bool => $page === 'create' || self::canReach($record))
                ->url(fn (?Model $record): string => static::getUrl($page, [...$parents, ...($page === 'create' ? [] : ['record' => $record])]));

            return;
        }

        $action->schemaFrom(Form::class, fn (Form $form): Form => static::form($form));

        if ($action instanceof CreateAction && $parent !== null) {
            $action->newRecordUsing(fn (): Model => static::newRecord($parent))->after(fn (Model $record) => static::connect($record, $parent));
        }
    }

    /**
     * A view that duo:eject wrote for this resource. As long as the file is there, it is used.
     *
     * @internal
     *
     * @param  'table'|'form'|'view'  $part
     * @return view-string|null
     */
    final public static function getOwnView(string $part): ?string
    {
        $view = static::getOwnViewName(Panel::get(), $part);

        /** @var view-string|null */
        return view()->exists($view) ? $view : null;
    }

    /** @internal "duo.admin.client.table" */
    final public static function getOwnViewName(Panel $panel, string $part): string
    {
        $name = str_contains(static::class, '\\Resources\\') ? Str::afterLast(static::class, '\\Resources\\') : class_basename(static::class);

        return "duo.{$panel->getId()}.".implode('.', array_map(Str::kebab(...), explode('\\', (string) preg_replace('/(?<=.)Resource$/', '', $name)))).".{$part}";
    }
}
