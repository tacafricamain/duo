<?php

declare(strict_types=1);

use Duo\Forms\Components\Checkbox;
use Duo\Forms\Components\CheckboxList;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Components\ViewField;
use Duo\Forms\Form;
use Duo\Schemas\Components\Callout;
use Duo\Schemas\Components\EmptyState;
use Duo\Schemas\Components\Fieldset;
use Duo\Schemas\Components\Flex;
use Duo\Schemas\Components\FusedGroup;
use Duo\Schemas\Components\Grid;
use Duo\Schemas\Components\Group;
use Duo\Schemas\Components\Html;
use Duo\Schemas\Components\Icon;
use Duo\Schemas\Components\Image;
use Duo\Schemas\Components\Livewire as LivewirePart;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Tab;
use Duo\Schemas\Components\Tabs;
use Duo\Schemas\Components\Text;
use Duo\Schemas\Components\UnorderedList;
use Duo\Schemas\Components\View;
use Duo\Schemas\Components\Wizard;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Workbench\App\ClientKind;

require_once __DIR__.'/helpers.php';

class PartOfTestForm extends Component
{
    public string $says = '';

    public function render(): string
    {
        return '<b>It says {{ $says }}</b>';
    }
}

it('draws every layout and everything that is only shown', function () {
    $form = form(fn (Form $form): Form => $form->columns(2)->schema([
        Grid::make(['md' => 2, 'xl' => 4])->schema([TextInput::make('a')->columnSpan(['md' => 2])->columnStart(1)]),
        Flex::make()->align('end')->schema([TextInput::make('b'), TextInput::make('c')]),
        Section::make('Outer')->description('About it')->icon('person')->collapsed()->end(new HtmlString('<i>end</i>'))->schema([Section::make('Inner')->schema([TextInput::make('d')])]),
        Fieldset::make('Address')->columns(2)->schema([TextInput::make('e')]),
        FusedGroup::make('Money')->hint('With cents')->columns(3)->schema([Select::make('f')->options(['ngn' => '₦']), TextInput::make('g')->columnSpan(2)]),
        Text::make('<b>plain</b>')->tone('muted')->strong()->icon('person'),
        Icon::make('person')->label('A person'),
        Image::make('/logo.svg', 'The logo')->size(96, 32),
        Html::make('<b>not trusted</b>'), Html::make(new HtmlString('<b>trusted</b>')),
        UnorderedList::make(['One', 'Two']),
        Callout::make('Careful')->title('Listen')->tone('warning')->schema([Text::make('More')]),
        EmptyState::make('Nothing yet')->description('Add one')->picture('done'),
        LivewirePart::make(PartOfTestForm::class, ['says' => 'hello']),
    ]));

    $form->assertSeeHtml('--duo-columns-md: 2')->assertSeeHtml('--duo-span-md: 2')->assertSeeHtml('has-start')
        ->assertSeeHtml('duo-flex is-end')->assertSeeHtml('<h2>Outer</h2>')->assertSeeHtml('<h3>Inner</h3>')->assertSeeHtml('<i>end</i>')->assertSee('About it')
        ->assertSeeHtml('class="duo-section is-collapsible"')->assertDontSeeHtml('<details open')
        ->assertSee('Address')->assertSee('With cents')->assertSeeHtml('&lt;b&gt;plain&lt;/b&gt;')->assertSeeHtml('aria-label="A person"')
        ->assertSeeHtml('alt="The logo"')->assertSeeHtml('width="96"')->assertSeeHtml('&lt;b&gt;not trusted')->assertSeeHtml('<b>trusted</b>')->assertSeeHtml('<li>Two</li>')
        ->assertSee('Listen')->assertSee('Nothing yet')->assertSee('It says hello');
});

it('has tabs that count mistakes and can be opened by the address', function () {
    $tabs = fn (Form $form): Form => $form->schema([Tabs::make('Client')->persistInUrl()->active(1)->schema([
        Tab::make('Person')->schema([TextInput::make('name')->required()]),
        Tab::make('Contact')->icon('mail')->badge(3)->schema([TextInput::make('email')->required(), TextInput::make('phone')->required()]),
        Tab::make('Hidden')->hidden()->schema([TextInput::make('secret')]),
    ])]);

    $form = form($tabs)->assertDontSee('Hidden')->assertSeeHtml('data-duo-query="tab"')->assertSeeHtml('data-duo-name="contact"')->assertDontSee('mistake')->call('check');
    expect(preg_match_all('/\((\d) mistakes?\)/', $form->html(), $counts))->toBe(2)->and($counts[1])->toBe(['1', '2']);

    $active = function (string $html): string {
        preg_match('/aria-selected="true".*?>\s*(?:<!--.*?-->|<svg.*?<\/svg>|\s)*(\w+)/s', $html, $found);

        return $found[1] ?? '';
    };
    expect($active($form->html()))->toBe('Person');
    TestForm::$describe = $tabs;
    expect($active(Livewire\Livewire::withQueryParams(['tab' => 'contact'])->test(TestForm::class)->html()))->toBe('Contact');
});

it('goes through a wizard one step at a time', function () {
    $form = form(fn (Form $form): Form => $form->schema([Wizard::make('New client')->submitLabel('Add client')->schema([
        Step::make('Person')->description('Who is it?')->schema([TextInput::make('name')->required()]),
        Step::make('Work')->visibleWhen('name', 'Boss')->schema([TextInput::make('company')->required()]),
        Step::make('Contact')->icon('mail')->schema([TextInput::make('email')->required(), Select::make('kind')->options(ClientKind::class), Toggle::make('mail'), TextInput::make('password')->password()]),
        Step::make('Check')->summary(),
    ])]));
    $wizard = $form->instance()->getSchema('form')->getChildren()[0];
    $steps = array_map(fn ($step) => $step->getToken(), $wizard->getChildren());

    $form->assertSee('Who is it?')->assertSee('Add client')->assertSee('Not filled in');
    // A step with a mistake doesn't open the next, and says nothing about the steps after it.
    $form->call('checkDuoStep', 'form', $wizard->getToken(), $steps[0])->assertHasErrors(['data.name'])->assertHasNoErrors(['data.email']);
    $form->set('data.name', 'Ada')->call('checkDuoStep', 'form', $wizard->getToken(), $steps[0])->assertReturned(true)->assertHasNoErrors()->assertSee('Ada');
    $form->call('checkDuoStep', 'form', $wizard->getToken(), 'nonsense')->assertReturned(false);
    // At the end everything is checked, without the step that isn't shown.
    $form->call('check')->assertHasErrors(['data.email'])->assertHasNoErrors(['data.company'])
        ->set(['data.email' => 'ada@example.com', 'data.kind' => 'company', 'data.password' => 'hidden words'])->call('check')->assertHasNoErrors()
        ->assertHasNoErrors();
    preg_match_all('/<dt>(.*?)<\/dt><dd>(.*?)<\/dd>/', (string) preg_replace('/<!--.*?-->/', '', $form->html()), $summary);
    expect(array_combine($summary[1], array_map(strip_tags(...), $summary[2])))->toBe(['Name' => 'Ada', 'Email' => 'ada@example.com', 'Kind' => 'A company', 'Mail' => 'No'])->and(substr_count(preg_replace('/wire:snapshot="[^"]*"/', '', $form->html()), 'hidden words'))->toBe(0);
});

it('gives the settings of a field to its HTML', function () {
    form(fn (Form $form): Form => $form->schema([
        TextInput::make('amount')->numeric()->prefix('₦')->suffix('a month')->placeholder('0.00')->hint('Without tax')->required()->autofocus()->extraInputAttributes(['data-x' => '"quoted"']),
        TextInput::make('code')->copyable()->readOnly()->maxLength(10)->characterCount()->mask('99-99')->datalist(['10-20'])->autocomplete(false),
        TextInput::make('password')->password(revealable: false),
        Textarea::make('about')->rows(6)->maxLength(200)->characterCount(),
        CheckboxList::make('days')->options(['mon' => 'Monday'])->descriptions(['mon' => 'Until 5'])->optionColumns(3)->searchable()->selectAll(),
        ToggleButtons::make('kind')->options(ClientKind::class)->grouped(),
        DatePicker::make('day')->locale('fr')->minDate('2026-01-02')->disabledDates(['2026-01-05']),
        Checkbox::make('terms')->label('I agree'),
        TextInput::make('gone')->disabled()->extraAttributes(['class' => 'mine']),
    ]))
        ->assertSeeHtml('inputmode="decimal"')->assertSeeHtml('placeholder="0.00"')->assertSee('a month')->assertSeeHtml('aria-required="true"')->assertSeeHtml('data-x="&quot;quoted&quot;"')->assertSeeHtml('autofocus')
        ->assertSeeHtml('data-duo-copy="Copied"')->assertSeeHtml('x-mask="99-99"')->assertSeeHtml('<option value="10-20">')->assertSeeHtml('autocomplete="off"')->assertSeeHtml('data-duo-max="10"')->assertSeeHtml('readonly')
        ->assertDontSeeHtml('data-duo-reveal')->assertSeeHtml('rows="6"')->assertSeeHtml('--duo-list-columns: 3')->assertSee('Until 5')->assertSee('Select all')
        ->assertSeeHtml('duo-segmented')->assertSeeHtml('min="2026-01-02"')->assertSeeHtml('2026-01-05')->assertSee('I agree')->assertSeeHtml('class="duo-place mine"');
});

it('draws a view of your own, for a component and for a field', function () {
    app('view')->addNamespace('own', __DIR__.'/../../Fixtures/views');

    form(fn (Form $form): Form => $form->schema([
        View::make('own::card', ['title' => 'Mine'])->schema([TextInput::make('name')]),
        ViewField::make('stars')->view('own::stars')->viewData(['most' => 3])->default(2)->integer(),
    ]))->assertSee('Mine')->assertSee('Name')->assertSee('2 of 3')->set('data.stars', 3)->assertSee('3 of 3')->call('check')->assertSet('saved', ['name' => null, 'stars' => 3]);
});

it('can be drawn field by field', function () {
    TestForm::$describe = fn (Form $form): Form => $form->schema([TextInput::make('name')->required(), Group::make()->schema([TextInput::make('email')]), TextInput::make('secret')->hidden()]);
    $view = Livewire\Livewire::test(TestForm::class)->instance()->getSchema('form')->view();

    expect(array_keys($view->fields()))->toBe(['name', 'email'])->and($view->has('secret'))->toBeFalse()->and($view->field('name')->required)->toBeTrue()
        ->and($view->field('name')->rules)->toContain('required')->and((string) $view->field('name')->attributes)->toContain('wire:model="data.name"')
        ->and($view->except('name')->toHtml())->toContain('Email')->not->toContain('data.name')
        ->and(fn () => $view->field('secret'))->toThrow(OutOfBoundsException::class);
});
