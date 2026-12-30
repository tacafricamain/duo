<?php

declare(strict_types=1);

use App\Duo\Forms\Shop\PetForm;
use Duo\Forms\Form;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\RecordPage;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Resources\Resource;
use Duo\Tests\Fixtures\Pets\PersonWithFactory;
use Duo\Tests\Fixtures\Pets\Pet;
use Duo\Tests\Fixtures\Pets\PetKind;
use Duo\Tests\Fixtures\Pets\Stranger;
use Duo\Tests\Fixtures\Pets\Toy;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->base = emptyApp();
    Schema::create('pets', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('doctor_id')->nullable()->constrained();
        $table->string('chip_number', 40)->unique();
        $table->string('name', 80);
        $table->string('kind')->default('cat');
        $table->string('email')->nullable();
        $table->decimal('weight', 5, 1);
        $table->integer('legs')->default(4);
        $table->boolean('is_wild')->default(false);
        $table->date('born_on')->nullable();
        $table->text('notes')->nullable();
        $table->json('settings')->nullable();
        $table->string('api_token')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
    Schema::create('toys', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('pet_id')->constrained();
        $table->string('name');
        $table->timestamps();
    });
    config(['auth.providers.users.model' => PersonWithFactory::class]);
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->base));

/** Writes a resource with a name of its own, because PHP can't forget a class, and uses it in a panel. */
function generated(string $name, array $options, string $namespace = 'App\Duo\Admin\Resources'): string
{
    appWithPanel(fn (Panel $panel) => $panel->login()->discoverResources());
    test()->said = output('make:duo-resource', ['name' => $name, ...$options]);
    $class = "{$namespace}\\".str_replace('/', '\\', $name).'Resource';
    $file = app_path(str_replace('\\', '/', substr($class, 4)).'.php');

    foreach ([...glob(substr($file, 0, -4).'/*.php') ?: [], $file] as $path) {
        require_once $path;
    }

    return $class;
}

function isValidPhp(string $file): bool
{
    return str_contains((string) shell_exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file)), 'No syntax errors');
}

/** Lets everyone do everything, in place of the policy that was written. */
function allowPets(): void
{
    Gate::before(fn () => true);
}

test('it writes what is in the database', function () {
    $class = generated('Beast', ['--model' => Pet::class, '--generate' => true]);
    $code = file_get_contents("{$this->base}/app/Duo/Admin/Resources/BeastResource.php");

    expect($code)->toContain('class BeastResource extends Resource')->toContain('protected static string $model = Pet::class;')
        // What it is called comes first.
        ->toMatch('/schema\(\[\s+TextInput::make\(\'name\'\)->maxLength\(80|schema\(\[\s+TextInput::make\(\'name\'\)->maxLength\(255/')
        ->toMatch('/TextInput::make\(\'chip_number\'\)->maxLength\(\d+\)->required\(\)->unique\(\),/')
        ->toContain("Select::make('doctor_id')->relationship('doctor', 'name')->searchable(),")
        ->toContain("Select::make('kind')->options(PetKind::class)->default('cat')->required(),")
        ->toContain("TextInput::make('email')->email()->maxLength(")
        ->toContain("TextInput::make('weight')->numeric()->required(),")
        ->toContain("TextInput::make('legs')->integer()->default(4)->required(),")
        ->toContain("Toggle::make('is_wild'),")
        ->toContain("DatePicker::make('born_on'),")
        ->toContain("Textarea::make('notes')->columnSpanFull(),")
        ->toContain("TextColumn::make('kind')->chip()->sortable(),")->toContain('TrashedFilter::make(),')->toContain('RestoreBulkAction::make(),')
        ->toContain('$findsDeleted = true;')->toContain('Symbol::')
        ->not->toContain('settings')->not->toContain('api_token')->not->toContain('getPages');

    allowPets();
    $this->actingAs(user());
    start(Panel::get())->use();
    $doctor = doctor('Dr Obi');

    open($class::page('create'))->assertFormSet(['kind' => 'cat', 'legs' => 4])
        ->fillForm([...Pet::factory()->make()->only(['name', 'kind', 'chip_number', 'weight', 'born_on']), 'doctor_id' => (string) $doctor->id])
        ->call('save')->assertHasNoFormErrors();
    expect(Pet::query()->sole())->name->toBe('Rex')->kind->toBe(PetKind::Dog)->legs->toBe(4)->doctor_id->toBe($doctor->id);
});

test('a small one, one with a page to look at a record, and one for a single record', function () {
    $code = fn (string $name): string => file_get_contents("{$this->base}/app/Duo/Admin/Resources/{$name}Resource.php");

    generated('Small', ['--model' => Pet::class, '--simple' => true]);
    generated('Seen', ['--model' => Pet::class, '--view' => true]);
    $only = generated('Only', ['--model' => Pet::class, '--singular' => true]);

    expect($code('Small'))->toContain("'list' => ManageRecords::class,")->not->toContain('CreateRecord')->not->toContain('findsDeleted')
        ->and($code('Seen'))->toContain("'view' => ViewRecord::class,")->toContain('ViewAction::make(),')
        ->and($code('Only'))->toContain("'edit' => EditSingleRecord::class,")->not->toContain('Table')
        // There is only one, so it is "Pet", at /pet.
        ->and($only::getNavigationLabel())->toBe('Pet')->and($only::getSlug())->toBe('pet')
        ->and(output('make:duo-resource', ['name' => 'Both', '--model' => Pet::class, '--simple' => true, '--view' => true]))->toContain('Use only one');
});

test('the form and the table can have files of their own', function () {
    $class = generated('Apart', ['--model' => Pet::class, '--separate' => true, '--generate' => true]);

    expect(file_get_contents("{$this->base}/app/Duo/Admin/Resources/ApartResource.php"))->toContain('return ApartForm::configure($form);')->toContain('return ApartTable::configure($table);')->not->toContain('TextInput')
        ->and(file_get_contents("{$this->base}/app/Duo/Admin/Resources/ApartResource/ApartTable.php"))->toContain("TextColumn::make('name')")->not->toContain('->query(')
        ->and(is_subclass_of($class, Resource::class))->toBeTrue()
        ->and(Panel::get()->getResources())->toBe([$class]);
});

test('a resource that is a part of another', function () {
    generated('Owner', ['--model' => Pet::class]);
    $class = 'App\Duo\Admin\Resources\OwnerResource';
    expect(output('make:duo-resource', ['name' => 'Thing', '--model' => Toy::class, '--parent' => 'Nobody']))->toContain('no resource called "Nobody"');

    Panel::get()->resources([$class]);
    appWithPanel(fn (Panel $panel) => $panel->resources([$class])->discoverResources());
    $said = output('make:duo-resource', ['name' => 'Thing', '--model' => Toy::class, '--parent' => 'Owner', '--generate' => true]);
    $code = file_get_contents("{$this->base}/app/Duo/Admin/Resources/ThingResource.php");

    expect($code)->toContain('protected static string $parent = OwnerResource::class;')->toContain("protected static string \$relationship = 'toys';")
        // The page knows which one it is.
        ->not->toContain("'pet_id'")->not->toContain("'pet.name'")
        ->and($said)->toContain('getRecordPages')->toContain('ThingResource::class');

    $test = "{$this->base}/tests/Feature/Duo/ThingResourceTest.php";
    expect(file_get_contents($test))->toContain('->assertDontSeeRecords($other);')->toContain("['pet' => \$pet]")->and(isValidPhp($test))->toBeTrue();
});

test('it writes a policy that lets everyone in, and says so', function () {
    generated('Guarded', ['--model' => Pet::class]);
    $code = file_get_contents($file = "{$this->base}/app/Policies/PetPolicy.php");

    expect($code)->toContain('public function viewAny(PersonWithFactory $user): bool')->toContain('public function forceDelete(PersonWithFactory $user, Pet $pet): bool')
        ->and($this->said)->toContain('Everyone who can sign in')->and(isValidPhp($file))->toBeTrue();
});

test('it says what a policy lacks, and leaves it alone', function () {
    Gate::policy(Pet::class, HalfPolicy::class);
    generated('Half', ['--model' => Pet::class]);

    expect($this->said)->toContain('has no viewAny(), view(), delete(), restore(), forceDelete()')->and("{$this->base}/app/Policies")->not->toBeDirectory();
});

class HalfPolicy
{
    public function create(): bool
    {
        return true;
    }

    public function update(): bool
    {
        return true;
    }
}

test('it writes a test for Pest or PHPUnit', function (bool $isPest) {
    if ($isPest) {
        mkdir("{$this->base}/tests");
        file_put_contents("{$this->base}/tests/Pest.php", '<?php');
    }

    generated($isPest ? 'Tested' : 'Checked', ['--model' => Pet::class, '--generate' => true]);
    $code = file_get_contents($file = "{$this->base}/tests/Feature/Duo/".($isPest ? 'Tested' : 'Checked').'ResourceTest.php');

    expect(isValidPhp($file))->toBeTrue()
        ->and($code)->toContain($isPest ? "it('lists pets', function () {" : 'public function test_it_lists_pets(): void')
        ->toContain('->fillForm($new->only([\'name\', ')->toContain('->assertSeeRecords($pets);')->toContain('$this->actingAs(PersonWithFactory::factory()->create());')->toContain('::getUrl())->assertOk();');
})->with(['Pest' => true, 'PHPUnit' => false]);

test('as long as nobody may enter, the test doesn\'t try to', function () {
    config(['auth.providers.users.model' => Stranger::class]);
    generated('Closed', ['--model' => Pet::class]);

    expect(file_get_contents("{$this->base}/tests/Feature/Duo/ClosedResourceTest.php"))->toContain('->assertSeeRecords($pets);')->not->toContain('assertOk');
});

test('without a factory there is no test', function () {
    config(['auth.providers.users.model' => User::class]);
    generated('Untested', ['--model' => Pet::class]);

    expect($this->said)->toContain('User has no factory')->and("{$this->base}/tests")->not->toBeDirectory();
});

test('a password is filled in for a new user, and stays if it is left empty', function () {
    config(['auth.providers.users.model' => User::class]);
    $class = generated('Colleague', ['--model' => User::class, '--generate' => true]);
    allowPets();
    $this->actingAs(user());
    start(Panel::get())->use();

    open($class::page('create'))->fillForm(['name' => 'Bola', 'email' => 'bola@example.com'])->call('save')->assertHasFormErrors(['password' => 'required']);
    $user = user(['email' => 'chi@example.com', 'password' => 'old-password']);
    $hash = $user->refresh()->password;
    $page = open($class::page('edit'), ['record' => $user])->assertFormSet(['password' => null]);
    expect($page->html())->not->toContain(substr($hash, 0, 12));

    $page->fillForm(['name' => 'Chi'])->call('save')->assertHasNoFormErrors();
    expect($user->refresh()->name)->toBe('Chi')->and($user->password)->toBe($hash);

    $page->fillForm(['password' => 'new-password'])->call('save')->assertHasNoFormErrors();
    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('mistakes are explained', function () {
    appWithPanel();

    expect(output('make:duo-resource', ['name' => 'Horse']))->toContain('no model called "Horse"')
        ->and(output('make:duo-resource', ['name' => 'Pet', '--model' => Pet::class]))->toContain('PetResource.php created.')
        ->and(output('make:duo-resource', ['name' => 'Pet', '--model' => Pet::class]))->toContain('exists already');

    Schema::drop('toys');
    expect(output('make:duo-resource', ['name' => 'Toy', '--model' => Toy::class]))->toContain('Run php artisan migrate first');

    // A panel from before there were resources.
    appWithPanel(fn (Panel $panel) => $panel->login()->discoverPages());
    expect(output('make:duo-resource', ['name' => 'Late', '--model' => Pet::class]))->toContain('Add ->discoverResources()');
});

test('it makes a form that works on any page', function () {
    output('make:duo-form', ['name' => 'Shop/pet', '--model' => Pet::class, '--generate' => true]);
    require $file = "{$this->base}/app/Duo/Forms/Shop/PetForm.php";

    expect(file_get_contents($file))->toContain("Select::make('kind')->options(PetKind::class)")
        ->and(PetForm::configure(new Form('form')))->toBeInstanceOf(Form::class)
        ->and(output('make:duo-form', ['name' => 'Pet', '--model' => 'Nothing', '--generate' => true]))->toContain('no model called');
});

test('it makes a page of a resource', function () {
    $resource = generated('Paged', ['--model' => Pet::class]);
    $said = output('make:duo-page', ['name' => 'EditPaged', '--resource' => 'Paged']);
    $folder = "{$this->base}/app/Duo/Admin/Resources/PagedResource/Pages";
    expect($said)->toContain('add this to PagedResource')->toContain("    {\n        return [...parent::getPages(), 'edit' => PagedResource\Pages\EditPaged::class];\n    }\n");

    output('make:duo-page', ['name' => 'ChipHistory', '--resource' => 'PagedResource']);
    $view = 'duo.admin.resources.paged-resource.pages.chip-history';
    expect("{$this->base}/resources/views/".str_replace('.', '/', $view).'.blade.php')->toBeFile();
    output('make:duo-page', ['name' => 'Numbers', '--resource' => $resource, '--type' => 'other']);

    foreach (['EditPaged' => EditRecord::class, 'ChipHistory' => RecordPage::class, 'Numbers' => ResourcePage::class] as $name => $parent) {
        require "{$folder}/{$name}.php";
        expect(is_subclass_of("{$resource}\\Pages\\{$name}", $parent))->toBeTrue();
    }

    // They are in the folder of the resources, and they aren't resources.
    expect(Panel::get()->getResources())->toBe([$resource]);
});

test('a page of a resource with pages of its own', function () {
    generated('Dialogs', ['--model' => Pet::class, '--simple' => true]);

    expect(output('make:duo-page', ['name' => 'ListDialogs', '--resource' => 'Dialogs']))->toContain('add this to getPages() of DialogsResource')->toContain("\n        'list' => DialogsResource\Pages\ListDialogs::class,\n")
        // It stays a list with dialogs.
        ->and(file_get_contents("{$this->base}/app/Duo/Admin/Resources/DialogsResource/Pages/ListDialogs.php"))->toContain('extends ManageRecords')
        ->and(output('make:duo-page', ['name' => 'More', '--resource' => 'Nobody']))->toContain('no resource called "Nobody"')
        ->and(output('make:duo-page', ['name' => 'More', '--resource' => 'Dialogs', '--type' => 'chart']))->toContain('no kind of page called "chart"');
});

test('duo:doctor says which resource nobody may open', function () {
    generated('Ill', ['--model' => Pet::class]);
    Gate::policy(Pet::class, HalfPolicy::class);
    generated('Toy', ['--model' => Toy::class]);

    expect(output('duo:doctor'))->toContain('HalfPolicy has no viewAny().')->toContain('Make one with: php artisan make:policy');
    Gate::policy(Toy::class, FullPolicy::class);
    Schema::drop('toys');
    Schema::drop('pets');
    expect(output('duo:doctor'))->toContain('Run: php artisan migrate')->not->toContain('make:policy');
});

final class FullPolicy extends HalfPolicy
{
    public function viewAny(): bool
    {
        return true;
    }
}
