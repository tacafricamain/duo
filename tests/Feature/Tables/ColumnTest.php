<?php

declare(strict_types=1);

use Duo\Tables\Columns\ColorColumn;
use Duo\Tables\Columns\Column;
use Duo\Tables\Columns\ColumnGroup;
use Duo\Tables\Columns\IconColumn;
use Duo\Tables\Columns\ImageColumn;
use Duo\Tables\Columns\Stack;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\ViewColumn;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** The HTML of one cell, for one client. */
function cell(Column $column, array $client = []): string
{
    Client::query()->forceDelete();
    client('Ada <b>Obi</b>', $client);
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('id')->primary(), $column]));
    preg_match('/<\/th>(.*?)<\/td>/s', (string) preg_replace('/^.*<tbody/s', '', html($page)), $found);

    return html_entity_decode((string) preg_replace('/^<td[^>]*>/', '', trim($found[1])), ENT_QUOTES);
}

/** The same without tags. */
function words(Column $column, array $client = []): string
{
    return Str::squish(html_entity_decode(strip_tags(cell($column, $client))));
}

it('never shows what is in a record as HTML, unless you say so', function (): void {
    client('Ada <b>Obi</b>', ['notes' => '<script>alert(1)</script>**Bold**']);
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([
        TextColumn::make('name')->description(fn (Client $record) => $record->name)->tooltip(fn (Client $record) => $record->name)->copyable()->prefix('<i>')->suffix('</i>'),
        TextColumn::make('notes')->label('<u>Notes</u>')->markdown(),
        TextColumn::make('email')->state(fn (Client $record) => $record->name)->chip(),
        TextColumn::make('phone')->state(fn (Client $record) => $record->name)->format(fn (string $state) => $state),
    ]));

    expect(html($page))->not->toContain('<b>Obi', '<i>', '<u>', '<script>')
        ->toContain('<strong>Bold</strong>');
});

it('shows HTML that you made yourself', function (): void {
    expect(cell(TextColumn::make('name')->format(fn (string $state) => new HtmlString('<em>Yes</em>'))))->toContain('<em>Yes</em>')
        ->and(cell(TextColumn::make('name')->html()))->toContain('<b>Obi</b>');
});

it('writes values in their own way', function (Column $column, array $client, string $expected): void {
    expect(words($column, $client))->toBe($expected);
})->with([
    'a date' => [fn () => TextColumn::make('born_on')->date(), ['born_on' => '1990-05-01'], '1 May 1990'],
    'a moment' => [fn () => TextColumn::make('visits_at')->dateTime(), ['visits_at' => '2026-03-02 14:05'], '2 Mar 2026, 14:05'],
    'a moment elsewhere' => [fn () => TextColumn::make('visits_at')->dateTime(timezone: 'Africa/Lagos'), ['visits_at' => '2026-03-02 14:05'], '2 Mar 2026, 15:05'],
    'a time' => [fn () => TextColumn::make('visits_at')->time(), ['visits_at' => '2026-03-02 14:05'], '14:05'],
    'how long ago' => [fn () => TextColumn::make('visits_at')->since(), ['visits_at' => now()->subDays(2)->toDateTimeString()], '2 days ago'],
    'a number' => [fn () => TextColumn::make('balance')->number(), ['balance' => 12345.5], '12,345.5'],
    'money' => [fn () => TextColumn::make('balance')->money('USD'), ['balance' => 12345.5], '$12,345.50'],
    'money in cents' => [fn () => TextColumn::make('balance')->money('USD', divideBy: 100), ['balance' => 12345], '$123.45'],
    'text around it' => [fn () => TextColumn::make('phone')->prefix('+')->suffix(' (home)'), ['phone' => '234'], '+234 (home)'],
    'letters' => [fn () => TextColumn::make('notes')->limit(10), ['notes' => 'One two three four'], 'One two…'],
    'words' => [fn () => TextColumn::make('notes')->words(2), ['notes' => 'One two three four'], 'One two…'],
    'an enum' => [fn () => TextColumn::make('kind'), ['kind' => 'company'], 'A company'],
    'yes or no' => [fn () => TextColumn::make('is_active'), ['is_active' => false], 'No'],
    'a list' => [fn () => TextColumn::make('languages'), ['languages' => ['Igbo', 'Hausa']], 'Igbo, Hausa'],
    'a short list' => [fn () => TextColumn::make('languages')->limitList(1), ['languages' => ['Igbo', 'Hausa', 'Tiv']], 'Igbo, +2'],
    'a list in a text' => [fn () => TextColumn::make('notes')->splitAt(',')->chip(), ['notes' => 'a,b'], 'ab'],
    'nothing' => [fn () => TextColumn::make('phone'), [], '–'],
    'a word for nothing' => [fn () => TextColumn::make('phone')->placeholder('No phone'), [], 'No phone'],
    'a value for nothing' => [fn () => TextColumn::make('phone')->default('0'), [], '0'],
    'zero' => [fn () => TextColumn::make('balance')->number(), ['balance' => 0], '0'],
    'your own' => [fn () => TextColumn::make('phone')->state(fn (Client $record): string => "Client of {$record->created_at->year}"), ['created_at' => '2026-01-02'], 'Client of 2026'],
    'with a description' => [fn () => TextColumn::make('phone')->description('At home'), ['phone' => '234'], '234At home'],
]);

it('shows a chip in the colour and with the icon of an enum', function (): void {
    $html = cell(TextColumn::make('kind')->chip()->tone(['company' => 'warning'])->icon(['company' => 'home']), ['kind' => 'company']);

    expect($html)->toContain('duo-chip', 'duo-tone-warning', '<svg');
});

it('knows the colours of Duo only', function (): void {
    cell(TextColumn::make('name')->tone('purple'));
})->throws(Exception::class, 'purple');

it('has links, but never to a script', function (): void {
    expect(cell(TextColumn::make('phone')->url(fn (Client $record) => "tel:{$record->phone}"), ['phone' => '234']))->toContain('href="tel:234"')
        ->and(cell(TextColumn::make('phone')->url('https://example.com', newTab: true), ['phone' => '234']))->toContain('target="_blank"', 'rel="noopener')
        ->and(cell(TextColumn::make('phone')->url(" java\nscript:alert(1)"), ['phone' => '234']))->not->toContain('script:');
});

it('shows icons with words for people who can\'t see them', function (): void {
    expect(cell(IconColumn::make('is_active')->boolean()))->toContain('<svg', 'Yes', 'duo-text-success')
        ->and(cell(IconColumn::make('kind')->icon(['person' => 'person', 'company' => 'home'])->labels(['person' => 'A person'])))->toContain('A person');
});

it('shows pictures, colours and views of your own', function (): void {
    Storage::fake('public');
    View::addNamespace('own', __DIR__.'/views');

    expect(cell(ImageColumn::make('languages')->round()->stacked()->limit(1), ['languages' => ['a.jpg', 'b.jpg']]))->toContain('storage/a.jpg', 'is-stacked', '+1')->not->toContain('b.jpg')
        ->and(cell(ImageColumn::make('phone')->fallback('/nobody.svg')))->toContain('/nobody.svg')
        ->and(cell(ColorColumn::make('phone')->code(), ['phone' => '#c2410c']))->toContain('--duo-swatch', '#c2410c')
        ->and(cell(ColorColumn::make('phone'), ['phone' => 'red; background: url(x)']))->not->toContain('--duo-swatch')
        ->and(cell(ViewColumn::make('name')->view('own::cell', ['more' => '!'])))->toContain('<mark>Ada <b>Obi</b>!</mark>');
});

it('puts columns on top of each other, and under one heading', function (): void {
    client('Ada', ['phone' => '234', 'email' => 'ada@example.com']);
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([
        Stack::make([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('email')->muted()])->label('Client'),
        ColumnGroup::make('Contact', [TextColumn::make('phone'), TextColumn::make('kind')]),
    ]));

    expect(column($page))->toBe(['Adaada@example.com'])
        ->and(html($page))->toContain('colspan="2" class="duo-column-group">Contact')
        ->and(column(choose($page, 'search', 'ada')))->toHaveCount(1)
        ->and(column(choose($page, 'search', 'nobody')))->toBe([]);
});

it('shows a photo or the first letters at the start of a row', function (): void {
    client('Ada Ngozi Obi');
    $draw = fn (Column $column): string => html(table(fn (Table $table) => $table->query(Client::class)->columns([$column])));

    expect($draw(TextColumn::make('name')->avatar()))->toContain('data-initials="AN"')
        ->and($draw(TextColumn::make('name')->avatar(fn (): string => '/ada.jpg')))->toContain('src="/ada.jpg"');
});

it('decides what is on a phone, or lets you', function (): void {
    client('Ada', ['phone' => '234']);
    $draw = fn (array $columns): string => html(table(fn (Table $table) => $table->query(Client::class)->columns($columns)));

    expect($draw([TextColumn::make('name'), TextColumn::make('phone'), TextColumn::make('kind')->chip(), TextColumn::make('email')]))
        ->toContain('class="is-primary">Ada', 'class="is-secondary">234', 'class="is-status"><span class="duo-chip', 'class="is-wide-only" data-label="Email"><span class="duo-none"')
        ->and($draw([TextColumn::make('phone'), TextColumn::make('name')->primary(), TextColumn::make('email')->onPhone()]))
        ->toContain('class="is-secondary">234', 'class="is-primary">Ada', 'class="is-extra" data-label="Email"');
});

it('has more about a record behind an arrow', function (): void {
    client('Ada', ['notes' => 'Afraid of needles']);
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')])->details([TextColumn::make('notes')]));

    expect(html($page))->toContain('data-duo-details aria-expanded="false"', 'Afraid of needles', 'data-duo-details-of="'.keyOf(1).'" hidden');
});

// --- A view of your own

it('gives a view of your own the cells, and not the record', function (): void {
    client('Ada', ['phone' => '0803 555 0134']);
    $blade = fn (string $row): string => "<div>@php(\$table = \$this->table->view()) @foreach (\$table->rows() as \$row) <p>{$row}</p> @endforeach</div>";
    $table = fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make('phone')->hidden()]);

    expect(html(table($table, blade: $blade("{{ \$row->cell('name') }}{{ \$row->cell('phone') }}"))))->toContain('<p>Ada</p>')->not->toContain('0803 555 0134')
        ->and(fn (): Testable => table($table, blade: $blade("{{ \$row->cell('email') }}")))->toThrow(Exception::class, 'has no column "email"')
        ->and(fn (): Testable => table($table, blade: $blade('{{ $row->record->phone }}')))->toThrow(Exception::class, 'exposeRecords')
        ->and(html(table(fn (Table $one) => $table($one)->exposeRecords(), blade: $blade('{{ $row->record->phone }}'))))->toContain('<p>0803 555 0134</p>');
});

it('draws the page again when a view of your own changes', function (): void {
    client('Ada');
    client('Bola');
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')->searchable()]), blade: '<div>@foreach ($this->table->view()->rows() as $row) <p>{{ $row->cell(\'name\') }}</p> @endforeach</div>');
    choose($page, 'search', 'bola');

    expect($page->effects['html'])->toContain('<p>Bola</p>')->not->toContain('Ada');
});
