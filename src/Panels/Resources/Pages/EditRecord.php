<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\ViewAction;
use Duo\Notifications\Notification;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Concerns\SavesForm;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;

/**
 * A page to change a record. What people fill in, is in form() of the resource.
 *
 * @template TModel of Model = Model
 *
 * @extends RecordPage<TModel>
 */
class EditRecord extends RecordPage
{
    use SavesForm;

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', '{record}/edit'), '/');
    }

    public static function getAbility(): string
    {
        return (string) static::setting('ability', 'update');
    }

    public static function getNavigationIcon(): Symbol|string
    {
        return static::setting('icon', Symbol::Edit);
    }

    public static function getNavigationLabel(): string
    {
        return (string) static::setting('navigationLabel', __('duo::actions.edit'));
    }

    protected function getActions(): array
    {
        $resource = $this->getResource();

        return [$resource::hasPage('view') ? ViewAction::make() : null, ...$this->getDeleteActions()];
    }

    public function save(): void
    {
        $before = $this->record->getRouteKey();

        if ($this->store() === null) {
            return;
        }

        $url = $this->getRedirectUrl();

        // Somebody changed the part of the record that is in the address.
        if ($url === null && $before !== $this->record->getRouteKey() && str_contains(static::getSlug(), '{record}')) {
            $url = $this->getUrlTo($this->getPageName());
        }

        // So that the page shows what is in the record now. A password, for example, is empty again.
        $url === null ? $this->getSchema('form')?->fill() : $this->leaveTo($url);
    }

    protected function getSaveLabel(): string
    {
        return __('duo::actions.save');
    }

    protected function getSavedMessage(): string|Notification|null
    {
        return __('duo::actions.saved');
    }

    /** Null, so people stay on the page. The panel can say otherwise: resourceEditPageRedirect(). */
    protected function getRedirectUrl(): ?string
    {
        $page = Panel::get()->getResourceEditPageRedirect();

        return $page !== null && $this->getResource()::canOpen($page, $page === 'list' ? null : $this->record) ? ($page === 'list' ? $this->getListUrl() : $this->getUrlTo($page)) : null;
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', __('duo::resources.edit_record', ['record' => $this->getRecordTitle()]));
    }
}
