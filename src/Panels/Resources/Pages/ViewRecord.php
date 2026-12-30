<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\EditAction;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Support\Symbol;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

/**
 * A page that shows a record. It has the fields of form(), and nothing in them can be changed.
 *
 * @template TModel of Model = Model
 *
 * @extends RecordPage<TModel>
 */
class ViewRecord extends RecordPage
{
    use WithForms;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', '{record}'), '/');
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::Visibility);
    }

    public static function getNavigationLabel(): string
    {
        return (string) static::setting('navigationLabel', __('duo::resources.overview'));
    }

    /** The form of the resource. To change it for this page: return parent::form($form)->... */
    protected function form(Form $form): Form
    {
        return $this->getResource()::form($form->model($this->record)->operation('view'))->disabled();
    }

    protected function getActions(): array
    {
        return [EditAction::make(), ...$this->getDeleteActions()];
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', $this->getRecordTitle());
    }

    protected function getBreadcrumbs(): array
    {
        return [...array_slice($this->getBreadcrumbsBefore(), 0, -1), $this->getRecordTitle() => null];
    }

    protected function getView(): string
    {
        return static::setting('view') ?? $this->getResource()::getOwnView('view') ?? 'duo::panels.resources.view';
    }

    protected function getViewData(): array
    {
        return ['form' => $this->getSchema('form')?->view()];
    }

    public function render(): View
    {
        // A dialog may have changed the record.
        $this->getSchema('form')?->fill();

        return parent::render();
    }
}
