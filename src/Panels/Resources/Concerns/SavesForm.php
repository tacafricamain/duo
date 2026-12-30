<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Concerns;

use Duo\Actions\Stop;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Notifications\Notification;
use Duo\Schemas\Defaults;
use Illuminate\Database\Eloquent\Model;

/**
 * For the pages that save a record. What happens, in this order, with a method to override for each:
 *
 *     getFirstValues()                      instead of what is in the record, or of the defaults
 *     beforeFill() afterFill()              the page opens
 *     beforeValidate() afterValidate()      someone presses the button
 *     changeData()                          what is saved, if that isn't what was filled in
 *     beforeSave() saveRecord() afterSave() together in one transaction
 *     getSavedMessage() getRedirectUrl()
 *
 * Any of them can stop it with $this->halt() or $this->fail('Why').
 */
trait SavesForm
{
    use WithForms;

    /** @var array<string, mixed> What is filled in */
    public array $data = [];

    /** The form of the resource. To change it for this page: return parent::form($form)->... */
    protected function form(Form $form): Form
    {
        $form = $this->getResource()::form($form->model($this->record)->operation($this->record->exists ? 'edit' : 'create')->startWith($this->getFirstValues()));

        return $form
            ->beforeFill(function (): void {
                $this->beforeFill();
            })
            ->afterFill(function (): void {
                $this->afterFill();
            })
            ->beforeValidate(function (): void {
                $this->beforeValidate();
            })
            ->afterValidate(function (): void {
                $this->afterValidate();
            })
            ->submits($this->getSaveLabel(), $this->getExtraButtons());
    }

    /** @return array<string, mixed> First values by the name of the field, that go before those of the record and the defaults */
    protected function getFirstValues(): array
    {
        return [];
    }

    protected function beforeFill(): void {}

    protected function afterFill(): void {}

    protected function beforeValidate(): void {}

    protected function afterValidate(): void {}

    /**
     * What is saved, if that isn't what was filled in. It also decides about values that no field has: whoever opens the
     * page can't change those.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function changeData(array $data): array
    {
        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function beforeSave(array $data): void {}

    /**
     * Saves it. Override this to save it in another way, such as with a class of your app that also does other things.
     *
     * @template TRecord of Model
     *
     * @param  TRecord  $record
     * @param  array<string, mixed>  $data
     * @return TRecord
     */
    protected function saveRecord(Model $record, array $data): Model
    {
        return $this->getSchema('form')?->saveTo($record, $data) ?? $record;
    }

    /** @param  array<string, mixed>  $data */
    protected function afterSave(array $data): void {}

    /** What the snackbar says afterwards. Null says nothing. */
    abstract protected function getSavedMessage(): string|Notification|null;

    /** Where to go afterwards. Null stays here. */
    abstract protected function getRedirectUrl(): ?string;

    abstract protected function getSaveLabel(): string;

    /** @return array<string, string> More buttons beside the one that saves: labels, by the method they call */
    protected function getExtraButtons(): array
    {
        return [];
    }

    /** Where the button "Cancel" leads. Null leaves it out. */
    protected function getCancelUrl(): ?string
    {
        return $this->getListUrl();
    }

    /** Checks and saves everything. Null if something stopped it, and then the person knows why. */
    private function store(): ?Model
    {
        try {
            $data = $this->changeData($this->getSchema('form')?->validate() ?? []);
            $work = function () use ($data): Model {
                $this->beforeSave($data);
                $this->record = $this->saveRecord($this->record, $data);
                $this->getResource()::connect($this->record, $this->parent);
                $this->afterSave($data);

                return $this->record;
            };

            $record = app(Defaults::class)->transactions ? $this->record->getConnection()->transaction($work) : $work();
        } catch (Stop $stop) {
            $stop->getMessage() === '' || Notification::make($stop->getMessage())->error()->send();

            return null;
        }

        $message = $this->getSavedMessage();
        $message = is_string($message) && $message !== '' ? Notification::make($message)->success() : $message;
        $message instanceof Notification && $message->send();

        return $record;
    }

    private function leaveTo(?string $url): void
    {
        $url === null || $this->redirect($url, navigate: app(Defaults::class)->navigates);
    }

    protected function getView(): string
    {
        return static::setting('view') ?? $this->getResource()::getOwnView('form') ?? 'duo::panels.resources.form';
    }

    protected function getViewData(): array
    {
        return ['form' => $this->getSchema('form')?->view(), 'saveLabel' => $this->getSaveLabel(), 'extraButtons' => $this->getExtraButtons(), 'cancelUrl' => $this->getCancelUrl()];
    }
}
