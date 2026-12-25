<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;
use Workbench\App\Models\Doctor;

/** A form on a page of a panel. */
class NewDoctor extends Page
{
    use WithForms;

    protected static string $view = 'workbench::admin.new-doctor';

    protected static Symbol $icon = Symbol::Stethoscope;

    protected static string $navigationGroup = 'Shop';

    /** @var array<string, mixed> */
    public array $data = [];

    protected function form(Form $form): Form
    {
        return $form->model(Doctor::class)->columns(2)->schema([
            TextInput::make('name')->required()->autofocus(), TextInput::make('field')->label('What they treat'), Toggle::make('is_working')->label('Works here now')->default(true),
        ]);
    }

    public function save(): void
    {
        $this->form->save();
        $this->redirect(Orders::getUrl(), navigate: true);
    }
}
