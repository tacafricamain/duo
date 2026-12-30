<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Notifications\Notification;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Concerns\SavesForm;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;

/**
 * A page for a new record. What people fill in, is in form() of the resource.
 *
 * @template TModel of Model = Model
 */
class CreateRecord extends ResourcePage
{
    use SavesForm;

    /** @var TModel The new record. After saving, the one that was made */
    protected Model $record;

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', 'create'), '/');
    }

    public static function getAbility(): string
    {
        return (string) static::setting('ability', 'create');
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::Add);
    }

    protected function isOpenNow(): bool
    {
        /** @var TModel $record */
        $record = $this->getResource()::newRecord($this->parent);
        $this->record = $record;

        return parent::isOpenNow();
    }

    public function save(): void
    {
        if ($this->store() !== null) {
            $this->leaveTo($this->getRedirectUrl());
        }
    }

    /** Saves it, and empties the page for the next one. */
    public function saveAndStartAnother(): void
    {
        if (! $this->startsAnother()) {
            return;
        }

        if ($this->store() === null) {
            return;
        }

        $form = $this->getSchema('form');
        $kept = array_intersect_key($this->data, array_flip($this->getKeptFields()));
        /** @var TModel $record */
        $record = $this->getResource()::newRecord($this->parent);
        $this->record = $record;
        $form?->model($record)->startWith($kept)->fill();
    }

    /** Whether there is a second button that saves and starts the next one. */
    protected function startsAnother(): bool
    {
        return (bool) static::setting('startsAnother', true);
    }

    /** @return list<string> Fields that keep their value for the next one, such as the doctor of several clients */
    protected function getKeptFields(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function getExtraButtons(): array
    {
        return $this->startsAnother() ? ['saveAndStartAnother' => __('duo::actions.create_another')] : [];
    }

    protected function getSaveLabel(): string
    {
        return __('duo::actions.create_submit');
    }

    protected function getSavedMessage(): string|Notification|null
    {
        return __('duo::actions.created', ['label' => $this->getResource()::getLabel()]);
    }

    /** The page that shows the new record, or else the list. The panel can say otherwise: resourceCreatePageRedirect(). */
    protected function getRedirectUrl(): ?string
    {
        $resource = $this->getResource();

        foreach ([Panel::get()->getResourceCreatePageRedirect(), 'view', 'list', 'edit'] as $page) {
            if ($page !== null && $resource::canOpen($page, $page === 'list' ? null : $this->record)) {
                return $this->getUrlTo($page, $page === 'list' ? [] : ['record' => $this->record]);
            }
        }

        return null;
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', __('duo::actions.create', ['label' => $this->getResource()::getLabel()]));
    }
}
