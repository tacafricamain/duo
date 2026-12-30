<?php

declare(strict_types=1);

namespace Duo\Panels\Resources;

use Duo\Forms\Form;
use Duo\Panels\Navigation\Concerns\IsInMenu;
use Duo\Panels\Resources\Concerns\FindsRecords;
use Duo\Panels\Resources\Concerns\HasPages;
use Duo\Panels\Resources\Concerns\PreparesTables;
use Duo\Support\ReadsSettings;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/**
 * Everything about one kind of record in a panel: a list, and pages to add, see and change one.
 *
 *     class ClientResource extends Resource
 *     {
 *         public static function form(Form $form): Form { return $form->schema([TextInput::make('name')->required()]); }
 *
 *         public static function table(Table $table): Table { return $table->columns([TextColumn::make('name')]); }
 *     }
 *
 * The rest has a default, and can be said in static properties:
 *
 *     protected static string $model = Client::class;             // or taken from the class name
 *     protected static string $label = 'client';                  // or taken from the model
 *     protected static string $pluralLabel = 'clients';
 *     protected static string $recordTitle = 'name';              // the attribute that says which record it is
 *     protected static string $slug = 'clients';                  // in the address
 *     protected static bool $findsDeleted = true;                 // opens deleted records too
 *     protected static bool $needsPolicy = false;                 // everyone in the panel may do everything
 *     protected static bool $browsesRecords = true;               // buttons for the previous and the next record
 *     protected static string $parent = DoctorResource::class;    // these are the clients of one doctor
 *     protected static string $relationship = 'clients';          // of the parent
 *     protected static Symbol $icon = Symbol::Group;              // and the rest of the menu, as for a page
 *
 * For anything that isn't fixed, override the method of the same name.
 *
 * @phpstan-consistent-constructor
 */
abstract class Resource
{
    use FindsRecords;
    use HasPages;
    use IsInMenu;
    use PreparesTables;
    use ReadsSettings;

    /** What people fill in: on the pages for a new and an existing record, and in dialogs. */
    public static function form(Form $form): Form
    {
        return $form;
    }

    /** The list. */
    public static function table(Table $table): Table
    {
        return $table;
    }

    // --- What it is about

    /** @return class-string<Model> */
    public static function getModel(): string
    {
        $model = static::setting('model');

        if ($model === null) {
            $name = (string) preg_replace('/Resource$/', '', class_basename(static::class));
            $model = app()->getNamespace()."Models\\{$name}";
            is_subclass_of($model, Model::class) || throw new LogicException('Duo: '.static::class." doesn't say which model it is about, and there is no {$model}. Add: protected static string \$model = Client::class;");
        }

        /** @var class-string<Model> */
        return $model;
    }

    /** One of them: "client". In small letters, because it is also used within sentences. */
    public static function getLabel(): string
    {
        return (string) static::setting('label', Str::lower(Str::headline(class_basename(static::getModel()))));
    }

    /** All of them: "clients". */
    public static function getPluralLabel(): string
    {
        return (string) static::setting('pluralLabel', Str::plural(static::getLabel()));
    }

    /** Which one it is, for the title of a page and for messages: "Ngozi Okafor". */
    public static function getRecordTitle(Model $record): string
    {
        $name = static::setting('recordTitle') ?? array_find(['name', 'full_name', 'title', 'label'], fn (string $name): bool => $record->hasAttribute($name));
        $title = $name === null ? null : data_get($record, $name);

        return is_scalar($title) || $title instanceof \Stringable ? (string) $title : Str::ucfirst(static::getLabel())." {$record->getKey()}";
    }

    // --- Who may do what

    /** Whether the signed-in user may see any page of it. On top of the policy, which decides about each record. */
    public static function canAccess(): bool
    {
        return true;
    }

    /** Whether it is in the menu for this user: they may open its first page. */
    final public static function isAllowed(): bool
    {
        $pages = static::getPages();
        $first = reset($pages);

        return static::isOpen() && static::getParent() === null && $first !== false && $first::isOpenTo(static::class, null);
    }

    /** canAccess() of this resource, of the cluster it is in, and of the one it is a part of. */
    final public static function isOpen(): bool
    {
        $cluster = static::getCluster();
        $parent = static::getParent();

        return static::canAccess() && ($cluster === null || $cluster::canAccess()) && ($parent === null || $parent::isOpen());
    }

    /** What the policy says. Without a method for it, that is a mistake to hear about while developing, and a no on the live site. */
    public static function can(string $ability, ?Model $record = null): bool
    {
        if (! static::needsPolicy()) {
            return true;
        }

        $guard = Guard::of(static::class, $ability);

        return ($record === null ? $guard : $guard->for($record))->isAllowed();
    }

    public static function needsPolicy(): bool
    {
        return (bool) static::setting('needsPolicy', true);
    }

    // --- Menu

    public static function getNavigationLabel(): string
    {
        return (string) static::setting('navigationLabel', Str::ucfirst(static::isSingle() ? static::getLabel() : static::getPluralLabel()));
    }

    /** One that belongs to a record of another resource is reached from there. */
    public static function isInNavigation(): bool
    {
        return (bool) static::setting('inNavigation', true) && static::getParent() === null && ! str_contains(static::getPathOf((string) array_key_first(static::getPages())), '{');
    }
}
