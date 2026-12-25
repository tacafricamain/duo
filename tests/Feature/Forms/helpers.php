<?php

declare(strict_types=1);

use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** A Livewire component with one form, which a test describes. */
class TestForm extends Component
{
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    public string $title = '';

    public mixed $saved = null;

    /** @var Closure(Form, TestForm): Form */
    public static Closure $describe;

    /** The view, as Blade. */
    public static string $blade = '{{ $this->form }}';

    /** @param  array<string, mixed>|null  $given */
    public function mount(?array $given = null): void
    {
        $given === null || $this->form->fill($given);
    }

    protected function form(Form $form): Form
    {
        return (self::$describe)($form, $this);
    }

    public function check(): void
    {
        $this->saved = $this->form->validate();
    }

    public function save(): void
    {
        $this->saved = $this->form->save()->getKey();
    }

    public function rename(): void
    {
        $this->title = 'renamed';
    }

    public function render(): string
    {
        return '<div><h1>{{ $title }}</h1>'.self::$blade.'</div>';
    }
}

/**
 * @param  Closure(Form, TestForm): Form  $describe
 * @param  array<string, mixed>|null  $given  Values to fill it with
 */
function form(Closure $describe, ?array $given = null): Testable
{
    TestForm::$describe = $describe;

    return Livewire::test(TestForm::class, ['given' => $given]);
}

/** Changes values as the browser does after typing in a live field: Livewire sends them with a "$commit". */
function type(Testable $form, array $values): Testable
{
    return $form->update(calls: [['method' => '$commit', 'params' => [], 'path' => '', 'metadata' => []]], updates: $values);
}

/** @return list<string> The parts of the page that were sent, without the marks around them */
function sent(Testable $form): array
{
    return array_map(fn (string $html): string => trim((string) preg_replace('/<!--\[if .*?<!\[endif\]-->/s', '', $html)), $form->effects['islandFragments'] ?? []);
}
