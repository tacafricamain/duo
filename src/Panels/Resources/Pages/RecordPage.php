<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\DeleteAction;
use Duo\Actions\Finder;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\RestoreAction;
use Duo\Actions\Views\ActionList;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\Page;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * A page about one record. It is found through query() of the resource, and the policy is asked, for every request.
 *
 *     class ClientHistory extends RecordPage
 *     {
 *         protected static string $view = 'duo.admin.client-history';
 *
 *         protected function getViewData(): array { return ['visits' => $this->record->visits]; }
 *     }
 *
 * @template TModel of Model = Model
 */
abstract class RecordPage extends ResourcePage
{
    #[Locked]
    public ?string $duoRecordKey = null;

    /** @var TModel The record. It isn't public, so nothing of it is in the page unless you put it there */
    protected Model $record;

    /** What is in the address, until the record is found. */
    private ?string $address = null;

    public static function getSlug(): string
    {
        return trim((string) static::setting('slug', '{record}/'.Str::kebab(class_basename(static::class))), '/');
    }

    public static function getAbility(): string
    {
        return (string) static::setting('ability', 'view');
    }

    /** @param  class-string<Resource>  $resource */
    public static function isOpenTo(string $resource, ?Model $record): bool
    {
        // Without a record there is nothing to open.
        return $record !== null && parent::isOpenTo($resource, $record);
    }

    protected function takeAddress(array $given): array
    {
        $taken = parent::takeAddress($given);
        $this->address = self::toKey($given['record'] ?? null);

        return [...$taken, 'record'];
    }

    protected function isOpenNow(): bool
    {
        $this->record = $this->findRecord();
        $this->duoRecordKey = $this->record->exists ? (string) $this->record->getKey() : null;

        return static::isOpenTo($this->getResource(), $this->record);
    }

    /** @return TModel */
    protected function findRecord(): Model
    {
        $resource = $this->getResource();
        $record = $this->duoRecordKey === null ? $resource::findRecord($this->address ?? '', $this->parent) : $resource::findRecord($this->duoRecordKey, $this->parent, isAddress: false);

        /** @var TModel */
        return $record ?? abort(404);
    }

    protected function getUrlTo(string $page, array $parameters = []): string
    {
        $needsRecord = str_contains($this->getResource()::getPathOf($page), '{record}');

        return parent::getUrlTo($page, [...($needsRecord ? ['record' => $this->record] : []), ...$parameters]);
    }

    protected function getListUrl(): ?string
    {
        return $this->getResource()::canOpen('list') ? parent::getUrlTo('list') : null;
    }

    // --- Actions

    protected function prepareAction(Action|ActionGroup $action): void
    {
        $resource = $this->getResource();

        foreach (Finder::flatten([$action]) as $one) {
            $one->aboutRecord(fn (): Model => $this->record, $resource::getModel(), $resource::getLabel());

            if (($one instanceof DeleteAction || $one instanceof ForceDeleteAction) && $one->getModel() === $resource::getModel() && ($list = $this->getListUrl()) !== null) {
                $one->fallbackRedirect($list);
            }
        }

        parent::prepareAction($action);
    }

    /** @return list<Action> Delete, and for a resource that also finds deleted records: restore, and delete for good */
    protected function getDeleteActions(): array
    {
        return [DeleteAction::make(), ...($this->getResource()::findsDeleted() ? [RestoreAction::make(), ForceDeleteAction::make()] : [])];
    }

    protected function drawPageActions(): ActionList
    {
        return new ActionList([...$this->getNeighbours(), ...$this->getPlacedActions()]);
    }

    /** @return list<Action> Links to the previous and the next record of the list that this user came from */
    private function getNeighbours(): array
    {
        $resource = $this->getResource();

        if (! $resource::browsesRecords() || ! $resource::hasPage('list')) {
            return [];
        }

        [$previous, $next] = Neighbours::of($resource, $this->duoParentKeys, (string) $this->record->getKey());
        $link = fn (string $name, Symbol $icon, ?string $key): Action => Action::make($name)->label(__("duo::resources.{$name}", ['label' => $resource::getLabel()]))->icon($icon)->iconButton()
            ->disabled($key === null)->url($key === null ? null : $this->getUrlOfNeighbour($key));

        return $previous === null && $next === null ? [] : [$link('previous', Symbol::ChevronLeft, $previous), $link('next', Symbol::ChevronRight, $next)];
    }

    private function getUrlOfNeighbour(string $key): ?string
    {
        $resource = $this->getResource();
        $record = $resource::findRecord($key, $this->parent, isAddress: false);
        // The same page, or else the first that they may open.
        $page = $record === null ? null : array_find([$this->getPageName(), 'view', 'edit'], fn (string $page): bool => $resource::canOpen($page, $record));

        return $page === null ? null : $this->getUrlTo($page, ['record' => $record]);
    }

    // --- What is on it

    protected function getRecordTitle(): string
    {
        return $this->getResource()::getRecordTitle($this->record);
    }

    protected function getBreadcrumb(): string
    {
        return static::getNavigationLabel();
    }

    /** @return array<string, string|null> */
    protected function getBreadcrumbsBefore(): array
    {
        $resource = $this->getResource();
        $page = array_find(['view', 'edit'], fn (string $page): bool => $page !== $this->getPageName() && $resource::canOpen($page, $this->record));

        return [...parent::getBreadcrumbsBefore(), $this->getRecordTitle() => $page === null ? null : $this->getUrlTo($page)];
    }

    /** @return list<NavigationItem|class-string<Page>|class-string<Resource>> */
    protected function getSubNavigation(): array
    {
        $items = self::linkRecordPages($this->getResource(), $this->record, $this->duoParentKeys);

        return $items === [] ? parent::getSubNavigation() : $items;
    }
}
