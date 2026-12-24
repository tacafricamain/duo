<?php

declare(strict_types=1);

namespace Duo\Prototypes\Actions;

use Duo\Prototypes\Fields\Field;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Prototype 0.11: a stack of dialogs.
 *
 * The stack (which action, on which record) is locked: the browser can't edit it. What the
 * user types lives apart from it, one array per depth, so opening a dialog on top never
 * touches the form underneath.
 */
trait HasDialogs
{
    /** @var list<array{id: string, action: string, record: string|null}> */
    #[Locked]
    public array $dialogs = [];

    /** @var array<int, array<string, mixed>> */
    public array $dialogData = [];

    /** @var array<string, Model> found once per request: opening a dialog needs its record twice */
    private array $dialogRecords = [];

    abstract protected function findRootAction(string $name): ?Action;

    abstract protected function findDialogRecord(string $key): Model;

    abstract protected function dialogsFinished(): void;

    public function openDialog(string $action, ?string $record = null, int $depth = 0): void
    {
        // A double click, or a click that was overtaken by another one.
        if ($depth !== count($this->dialogs)) {
            return;
        }

        $this->dialogs[] = ['id' => Str::random(8), 'action' => $action, 'record' => $record];
        [$definition, $model] = $this->resolveDialog($depth);

        $this->dialogData[$depth] = $definition->initialData($model);
    }

    /** Closes this dialog and any on top of it. */
    public function closeDialog(int $depth): void
    {
        $this->dialogs = array_slice($this->dialogs, 0, max(0, $depth));
        $this->dialogData = array_slice($this->dialogData, 0, count($this->dialogs));
        $this->resetErrorBag();
    }

    public function submitDialog(int $depth): void
    {
        // Only the top dialog can be submitted. A second submit of the same dialog finds it gone.
        if ($depth !== count($this->dialogs) - 1) {
            return;
        }

        [$action, $record] = $this->resolveDialog($depth);

        $data = $this->validateDialog($action, $depth);
        $opener = $this->dialogs[$depth]['action'];
        $result = DB::transaction(fn (): mixed => $action->run($data, $record));

        $this->closeDialog($depth);

        if ($depth > 0) {
            $this->dialogData[$depth - 1][$opener] = is_scalar($result) ? (string) $result : '';
        } else {
            $this->dialogsFinished();
        }

        if ($action->getSuccess() !== null) {
            $this->dispatch('duo-toast', message: $action->getSuccess());
        }
    }

    /** @return list<DialogView> */
    protected function dialogViews(): array
    {
        $views = [];

        foreach (array_keys($this->dialogs) as $depth) {
            [$action] = $this->resolveDialog($depth);

            $views[] = $action->dialog(
                id: $this->dialogs[$depth]['id'],
                depth: $depth,
                fields: array_map(fn (Field $field) => $field->view(
                    path: "dialogData.{$depth}.{$field->name}",
                    error: $this->getErrorBag()->first("dialogData.{$depth}.{$field->name}") ?: null,
                    depth: $depth,
                ), $action->getFields()),
                isTop: $depth === count($this->dialogs) - 1,
            );
        }

        return $views;
    }

    /**
     * Walks the stack from the bottom, so every dialog on the way is found and authorized
     * again on every request.
     *
     * @return array{Action, ?Model}
     */
    private function resolveDialog(int $depth): array
    {
        $action = null;
        $record = null;

        for ($level = 0; $level <= $depth; $level++) {
            $entry = $this->dialogs[$level];

            $action = $level === 0
                ? $this->findRootAction($entry['action'])
                : $action->findField($entry['action'])?->getCreateAction();

            abort_if($action === null, 404);

            $record = $action->needsRecord() && $entry['record'] !== null
                ? $this->dialogRecords[$entry['record']] ??= $this->findDialogRecord($entry['record'])
                : null;

            if (! $action->isAllowed($record)) {
                throw new AuthorizationException;
            }
        }

        assert($action instanceof Action);

        return [$action, $record];
    }

    /**
     * @return array<string, mixed> only the fields the action declares
     */
    private function validateDialog(Action $action, int $depth): array
    {
        $rules = $labels = $values = [];

        foreach ($action->getFields() as $field) {
            $path = "dialogData.{$depth}.{$field->name}";
            $rules[$path] = $field->getRules();
            $labels[$path] = Str::lower($field->label);
            $values[$field->name] = $this->dialogData[$depth][$field->name] ?? null;
        }

        if ($rules === []) {
            return [];
        }

        $this->resetErrorBag();

        try {
            Validator::make(['dialogData' => [$depth => $values]], $rules, attributes: $labels)->validate();
        } catch (ValidationException $exception) {
            $this->dispatch('duo-invalid', depth: $depth);

            throw $exception;
        }

        return $values;
    }
}
