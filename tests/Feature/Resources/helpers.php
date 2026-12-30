<?php

declare(strict_types=1);

use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Resources\Resource;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Workbench\App\Models\Client;

require_once __DIR__.'/../Panels/helpers.php';
require_once __DIR__.'/../Tables/helpers.php';

/** The clients of the demo app, as a resource that a test describes. */
class PersonResource extends Resource
{
    protected static string $model = Client::class;

    protected static string $slug = 'people';

    /** @var array<string, mixed> */
    public static array $with = [];

    /** @return array<string, class-string<ResourcePage>> */
    public static function getPages(): array
    {
        return self::$with['pages'] ?? parent::getPages();
    }

    public static function form(Form $form): Form
    {
        return isset(self::$with['form']) ? (self::$with['form'])($form) : $form->schema([TextInput::make('name')->required()->maxLength(20), TextInput::make('phone')]);
    }

    public static function table(Table $table): Table
    {
        return isset(self::$with['table']) ? (self::$with['table'])($table) : $table->columns([TextColumn::make('name')->searchable()->sortable()])->defaultSort('name');
    }

    /** @return Builder<Model> */
    public static function query(): Builder
    {
        return isset(self::$with['query']) ? (self::$with['query'])(parent::query()) : parent::query();
    }

    public static function canAccess(): bool
    {
        return self::$with['canAccess'] ?? true;
    }

    public static function findsDeleted(): bool
    {
        return self::$with['findsDeleted'] ?? false;
    }

    public static function browsesRecords(): bool
    {
        return self::$with['browsesRecords'] ?? false;
    }

    public static function getRecordPages(): array
    {
        return self::$with['recordPages'] ?? [];
    }

    public static function needsPolicy(): bool
    {
        return self::$with['needsPolicy'] ?? true;
    }
}

/**
 * A panel with resources, and someone who has signed in to it.
 *
 * @param  array<string, mixed>  $with  How PersonResource is different
 * @param  list<class-string<Resource>>  $resources
 */
function resources(array $with = [], array $resources = [PersonResource::class], ?Closure $describe = null): Panel
{
    PersonResource::$with = $with;
    test()->actingAs(user());
    $panel = panel(fn (Panel $panel): Panel => ($describe ?? fn (Panel $panel): Panel => $panel)($panel->resources($resources)));
    $panel->use();

    return $panel;
}

/** @param  array<string, mixed>  $address */
function open(string $page, array $address = []): Testable
{
    return Livewire::test($page, $address);
}

/** @return list<string> The breadcrumbs, and the addresses they lead to */
function crumbs(string $html): array
{
    preg_match('/<ol class="duo-breadcrumbs".*?<\/ol>/s', $html, $nav);
    preg_match_all('/<(a|span)\b([^>]*)>([^<]+)</', $nav[0] ?? '', $found, PREG_SET_ORDER);

    return array_values(array_map(fn (array $crumb): string => trim(html_entity_decode($crumb[3], ENT_QUOTES)).(preg_match('/href="([^"]*)"/', $crumb[2], $url) ? ' -> '.parse_url($url[1], PHP_URL_PATH) : ''), array_filter($found, fn (array $crumb): bool => trim($crumb[3]) !== '')));
}
