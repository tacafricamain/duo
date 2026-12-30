<?php

declare(strict_types=1);

namespace Duo\Testing;

use Duo\Actions\Action;
use Duo\Actions\Finder;
use Duo\Actions\Signature;
use Duo\Notifications\Outbox;
use Duo\Schemas\Components\Field;
use Duo\Schemas\Schema;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use LogicException;
use PHPUnit\Framework\Assert;
use ReflectionClass;
use ReflectionMethod;

/**
 * What a test can do with a page. Each public method is one of Livewire's test object as well, so they can be chained:
 *
 *     Livewire::test(ClientResource::page('create'))
 *         ->fillForm(['name' => 'Ngozi Okafor'])
 *         ->call('save')
 *         ->assertHasNoFormErrors()
 *         ->assertNotified('Client created');
 */
final class PageTester
{
    /** @param  Testable<Component>  $page */
    public function __construct(private readonly Testable $page) {}

    /** @internal */
    public static function register(): void
    {
        foreach ((new ReflectionClass(self::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! $method->isStatic() && ! $method->isConstructor()) {
                $name = $method->getName();
                Testable::macro($name, function (mixed ...$arguments) use ($name): Testable {
                    /** @var Testable<Component> $this */
                    (new PageTester($this))->{$name}(...$arguments);

                    return $this;
                });
            }
        }
    }

    // --- Forms

    /**
     * Fills in fields. The others keep what they have.
     *
     * @param  array<string, mixed>  $values  By the name of the field: 'name', or 'address.city' for one inside another
     */
    public function fillForm(array $values, string $form = 'form'): void
    {
        foreach ($values as $name => $value) {
            $field = $this->field($name, $form);
            $field->isShown() || Assert::fail("The field \"{$name}\" can't be filled in, because it isn't shown.");
            $field->isEditable() || Assert::fail("The field \"{$name}\" can't be filled in, because it is disabled or only to read.");
            // Of a model come enums and dates, and a page has them as text.
            $this->page->set($field->getPath(), is_object($value) ? $field->show($value) : $value);
        }
    }

    /** @param  array<string, mixed>  $values */
    public function assertFormSet(array $values, string $form = 'form'): void
    {
        foreach ($values as $name => $value) {
            Assert::assertEquals($value, $this->page->get($this->field($name, $form)->getPath()), "The field \"{$name}\" has another value.");
        }
    }

    /** @param  array<array-key, string>  $fields  ['name'], or also which rule: ['name' => 'required']. Without any: something is wrong */
    public function assertHasFormErrors(array $fields = [], string $form = 'form'): void
    {
        $this->page->assertHasErrors($this->pathsOf($fields, $form));
    }

    /** @param  array<array-key, string>  $fields  Without any: nothing is wrong */
    public function assertHasNoFormErrors(array $fields = [], string $form = 'form'): void
    {
        $this->page->assertHasNoErrors($this->pathsOf($fields, $form));
    }

    /**
     * @param  array<array-key, string>  $fields
     * @return array<array-key, string>
     */
    private function pathsOf(array $fields, string $form): array
    {
        $paths = [];

        foreach ($fields as $name => $rule) {
            is_int($name) ? $paths[] = $this->field($rule, $form)->getPath() : $paths[$this->field($name, $form)->getPath()] = $rule;
        }

        return $paths;
    }

    public function assertFieldShown(string $field, string $form = 'form'): void
    {
        Assert::assertTrue($this->field($field, $form)->isShown(), "The field \"{$field}\" isn't shown.");
    }

    public function assertFieldHidden(string $field, string $form = 'form'): void
    {
        Assert::assertFalse($this->schema($form)->getField($field)?->isShown() ?? false, "The field \"{$field}\" is shown.");
    }

    public function assertFieldDisabled(string $field, string $form = 'form'): void
    {
        Assert::assertFalse($this->field($field, $form)->isEditable(), "The field \"{$field}\" can be changed.");
    }

    private function schema(string $name): Schema
    {
        $component = $this->page->instance();
        $schema = method_exists($component, 'getSchema') ? $component->getSchema($name) : null;

        return $schema instanceof Schema ? $schema : throw new LogicException($component::class." has no form {$name}().");
    }

    private function field(string $name, string $form): Field
    {
        return $this->schema($form)->getField($name) ?? throw new LogicException("The form has no field \"{$name}\".");
    }

    // --- Tables

    public function searchTable(string $words, string $table = 'table'): void
    {
        $this->choose($table, 'search', $words);
    }

    /** @param  mixed  $value  What someone chooses in it. For a filter with one checkbox: true. Null takes it away */
    public function filterTable(string $filter, mixed $value = true, string $table = 'table'): void
    {
        array_key_exists($filter, $this->table($table)->getFilterValues()) || throw new LogicException("The table has no filter \"{$filter}\". It has: ".(implode(', ', array_keys($this->table($table)->getFilterValues())) ?: 'none').'.');
        $this->choose($table, "filters.{$filter}", $value);
    }

    public function clearTableFilters(string $table = 'table'): void
    {
        $this->page->call('clearDuoFilters', $table);
    }

    public function sortTable(string $column, bool $descending = false, string $table = 'table'): void
    {
        $this->choose($table, 'sort', ($descending ? '-' : '').$column);
    }

    public function openTableTab(string $tab, string $table = 'table'): void
    {
        $this->table($table)->getTab($tab)?->name === $tab || throw new LogicException("The table has no tab \"{$tab}\".");
        $this->choose($table, 'tab', $tab);
    }

    public function openTablePage(int $page, string $table = 'table'): void
    {
        $this->choose($table, 'page', $page);
    }

    private function choose(string $table, string $what, mixed $value): void
    {
        $this->table($table);
        $this->page->set("duoTables.{$table}.{$what}", $value);
    }

    /**
     * That these are on the page of the table that someone sees now.
     *
     * @param  Model|iterable<array-key, Model>  $records
     * @param  bool  $inOrder  And that there are no others, in this order
     */
    public function assertSeeRecords(Model|iterable $records, bool $inOrder = false, string $table = 'table'): void
    {
        $keys = $this->keysOf($records);
        $seen = $this->keysOf($this->table($table)->getRecordsOnPage());

        $inOrder ? Assert::assertSame($keys, $seen, 'The table has other records, or another order.') : Assert::assertSame([], array_values(array_diff($keys, $seen)), 'The table doesn\'t show the records with these keys.');
    }

    /** @param  Model|iterable<array-key, Model>  $records */
    public function assertDontSeeRecords(Model|iterable $records, string $table = 'table'): void
    {
        Assert::assertSame([], array_values(array_intersect($this->keysOf($records), $this->keysOf($this->table($table)->getRecordsOnPage()))), 'The table shows the records with these keys.');
    }

    /** How many are on the page of the table that someone sees now. */
    public function assertCountRecords(int $count, string $table = 'table'): void
    {
        Assert::assertCount($count, $this->table($table)->getRecordsOnPage());
    }

    private function table(string $name): Table
    {
        $component = $this->page->instance();
        $table = method_exists($component, 'getTable') ? $component->getTable($name) : null;

        return $table instanceof Table ? $table : throw new LogicException($component::class." has no table {$name}().");
    }

    /**
     * @param  Model|iterable<array-key, Model>  $records
     * @return list<string>
     */
    private function keysOf(Model|iterable $records): array
    {
        $keys = [];

        foreach ($records instanceof Model ? [$records] : $records as $record) {
            $keys[] = (string) $record->getKey();
        }

        return $keys;
    }

    // --- Actions

    /**
     * Presses a button. If it opens a dialog, that is filled in and its button is pressed too.
     *
     * @param  array<string, mixed>  $data  What to fill in in the dialog
     * @param  Model|null  $record  The row of a table, or the record of a button that you made with ->for($record)
     * @param  array<string, mixed>  $arguments  For a button that you made with ->with([...])
     */
    public function callAction(string $action, array $data = [], ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        $before = count($this->dialogs());
        $this->openAction($action, $record, $arguments, $table);

        if (count($this->dialogs()) > $before) {
            $this->fillDialog($data);
            $this->submitDialog();
        } elseif ($data !== []) {
            Assert::fail("The button \"{$action}\" opens no dialog, so there is nothing to fill in.");
        }
    }

    /**
     * Presses a button, and leaves the dialog open if it opens one.
     *
     * @param  array<string, mixed>  $arguments
     */
    public function openAction(string $action, ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        [$found, $path] = $this->findAction($action, $record, $arguments, $table);

        if (! $found->isVisible()) {
            Assert::fail("Nobody can press \"{$action}\", because this user doesn't see it here.");
        }

        $found->canRun() || Assert::fail("The button \"{$action}\" is disabled.");
        ($url = $found->getUrl()) === null || Assert::fail("The button \"{$action}\" is a link to {$url}. Test that page instead.");
        $this->press($path, $record, $arguments);
    }

    /**
     * Selects records in a table, and presses a button for all of them.
     *
     * @param  iterable<array-key, Model>|'all'  $records  "all" is everything that matches, on every page
     * @param  array<string, mixed>  $data  What to fill in in the dialog
     */
    public function callBulkAction(string $action, iterable|string $records, array $data = [], string $table = 'table'): void
    {
        $found = Finder::find($this->table($table)->getAllActions('bulk'), $action) ?? throw new LogicException("The table has no bulk action \"{$action}\".");
        $found->isVisible() || Assert::fail("Nobody can press \"{$action}\", because this user doesn't see it here.");
        $before = count($this->dialogs());
        $selected = is_string($records) ? ['all' => true, 'keys' => []] : ['all' => false, 'keys' => $this->keysOf($records)];
        $this->page->update(
            calls: [['method' => 'callDuoAction', 'params' => ["{$table}:bulk:{$action}", null], 'path' => '']],
            updates: ["duoTables.{$table}.selected" => $selected],
        );

        if (count($this->dialogs()) > $before) {
            $this->fillDialog($data);
            $this->submitDialog();
        }
    }

    /** @param  array<string, mixed>  $values  For the dialog on top */
    public function fillDialog(array $values): void
    {
        $this->fillForm($values, $this->topDialog());
    }

    /** @param  string|null  $button  Another one than the main button, such as "another" */
    public function submitDialog(?string $button = null): void
    {
        $this->topDialog();
        $this->page->call('submitDuoDialog', array_last($this->dialogs())[0] ?? '', $button);
    }

    public function closeDialog(): void
    {
        $this->topDialog();
        $this->page->call('closeDuoDialog', array_last($this->dialogs())[0] ?? '');
    }

    /** @param  array<array-key, string>  $fields  As for assertHasFormErrors() */
    public function assertHasDialogErrors(array $fields = []): void
    {
        $this->assertHasFormErrors($fields, $this->topDialog());
    }

    public function assertDialogOpen(): void
    {
        Assert::assertNotSame([], $this->dialogs(), 'No dialog is open.');
    }

    public function assertNoDialogOpen(): void
    {
        Assert::assertSame([], $this->dialogs(), 'A dialog is open.');
    }

    /** @param  array<string, mixed>  $arguments */
    public function assertActionVisible(string $action, ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        Assert::assertTrue($this->findAction($action, $record, $arguments, $table)[0]->isVisible(), "This user doesn't see the button \"{$action}\".");
    }

    /** @param  array<string, mixed>  $arguments */
    public function assertActionHidden(string $action, ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        Assert::assertFalse($this->findAction($action, $record, $arguments, $table)[0]->isVisible(), "This user sees the button \"{$action}\".");
    }

    /** @param  array<string, mixed>  $arguments */
    public function assertActionDisabled(string $action, ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        $found = $this->findAction($action, $record, $arguments, $table)[0];
        Assert::assertTrue($found->isVisible() && ! $found->canRun(), "The button \"{$action}\" can be pressed, or isn't there at all.");
    }

    /** @param  array<string, mixed>  $arguments */
    public function assertActionHasUrl(string $action, string $url, ?Model $record = null, array $arguments = [], string $table = 'table'): void
    {
        Assert::assertSame($url, $this->findAction($action, $record, $arguments, $table)[0]->getUrl());
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{Action, string} The action, and how the browser says which one it means
     */
    private function findAction(string $name, ?Model $record, array $arguments, string $table): array
    {
        $component = $this->page->instance();
        $places = [];

        // In the table first if it is about a record, because a row is what people mean by that.
        if (method_exists($component, 'getTable') && $component->getTable($table) !== null) {
            foreach ($record === null ? ['top', 'empty'] : ['row'] as $kind) {
                $places["{$table}:{$kind}:{$name}"] = fn (): ?Action => Finder::find($this->table($table)->getAllActions($kind), $name);
            }
        }

        if (method_exists($component, 'getAction')) {
            $places = $record === null ? [$name => fn (): ?Action => $component->getAction($name), ...$places] : [...$places, $name => fn (): ?Action => $component->getAction($name)];
        }

        foreach ($places as $path => $find) {
            if (($action = $find()) !== null) {
                $action = $arguments === [] ? $action : $action->with($arguments);

                return [$record === null ? $action : $action->for($record), $path];
            }
        }

        throw new LogicException($component::class." has no action \"{$name}\"".($record === null ? '. For a button in a row of a table, also say which record.' : ' for a record.'));
    }

    /** @param  array<string, mixed>  $arguments */
    private function press(string $path, ?Model $record, array $arguments): void
    {
        $signed = $record === null && $arguments === [] ? null : Signature::signPath($this->page->instance(), $path, $record === null ? null : (string) $record->getKey(), $arguments);
        $this->page->call('callDuoAction', $path, $signed);
    }

    /** @return list<array{string}> */
    private function dialogs(): array
    {
        return $this->page->snapshot['memo']['duoDialogs'] ?? [];
    }

    private function topDialog(): string
    {
        $count = count($this->dialogs());
        $count > 0 || Assert::fail('No dialog is open.');

        return 'dialog-'.($count - 1);
    }

    // --- Notifications

    /** That a message was shown now, or waits for the next page after a redirect. Without a text: any message. */
    public function assertNotified(?string $message = null): void
    {
        $said = $this->messages();
        $message === null ? Assert::assertNotSame([], $said, 'No message was shown.') : Assert::assertContains($message, $said, 'Shown were: '.(implode(', ', $said) ?: 'no messages').'.');
    }

    public function assertNotNotified(?string $message = null): void
    {
        $message === null ? Assert::assertSame([], $this->messages(), 'A message was shown.') : Assert::assertNotContains($message, $this->messages());
    }

    /** @return list<string> */
    private function messages(): array
    {
        $shown = array_filter($this->page->effects['dispatches'] ?? [], fn (array $event): bool => $event['name'] === 'duo-snackbar');
        $waiting = (array) session(Outbox::SESSION, []);

        return array_values(array_map(fn (mixed $message): string => is_array($message) ? (string) ($message['message'] ?? '') : (string) $message, [...array_column($shown, 'params'), ...$waiting]));
    }
}
