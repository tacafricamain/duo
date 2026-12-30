<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Actions\Contracts\HoldsActions;
use Duo\Actions\Views\DialogView;
use Duo\Notifications\Notification;
use Duo\Schemas\Contracts\HoldsSchemas;
use Duo\Schemas\Defaults;
use Duo\Schemas\Schema;
use Duo\Schemas\Views\Drawing;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Symfony\Component\HttpFoundation\Response;

use function Livewire\store;

/**
 * The dialogs of one Livewire component, from the lowest to the one on top, and what happens when a button is pressed.
 *
 * Which dialogs are open is in Livewire's own snapshot, which the browser can't change. Every request goes through them
 * from the lowest up, finds each action again, and asks again whether this person may use it. What was typed is in
 * $duoDialogs of the component, apart for every dialog, so that one never touches the values of another.
 */
final class Dialogs implements HoldsSchemas
{
    private const string TOKEN = 'dialogs';

    /** Stands for all parts of a form together, if it has no live fields. */
    private const string WHOLE = '*';

    private const string FRAME = 'frame';

    /** @var list<OpenDialog> */
    private array $open = [];

    /** How many of them were found again in this request. */
    private int $found = 0;

    private bool $isFinding = false;

    /** Whether the browser has other dialogs than those that are open now. */
    private bool $isChanged = false;

    /** Whether what the browser gets already has the dialogs in it. */
    private bool $isDrawn = false;

    /** @var array<string, DialogView> By the id of the dialog */
    private array $views = [];

    public function __construct(private readonly Component $livewire) {}

    /** What the browser changes in a dialog is in its schema. */
    public function accepts(string $path): bool
    {
        return false;
    }

    /** @param  list<array{string, string, string|null, array<string, mixed>}>  $entries */
    public function restore(array $entries): void
    {
        $this->open = array_map(fn (array $entry): OpenDialog => new OpenDialog(...$entry), $entries);
    }

    /** @return list<array{string, string, string|null, array<string, mixed>}> */
    public function toArray(): array
    {
        return array_map(fn (OpenDialog $dialog): array => $dialog->toArray(), $this->open);
    }

    /** The action whose dialog this is: "dialog-0" for the lowest one. */
    public function getAction(string $name): ?Action
    {
        return ($this->open[self::levelOf($name) - 1] ?? null)?->action;
    }

    /** @return int 0 for the page itself, 1 for the lowest dialog, and so on */
    private static function levelOf(string $owner): int
    {
        return preg_match('/^dialog-(\d+)$/', $owner, $found) === 1 ? (int) $found[1] + 1 : 0;
    }

    /**
     * Those that are open, with their actions. A dialog that can't be there any more closes, together with those on top of
     * it: someone else deleted the record, for example, or this person may not do this any more.
     *
     * @return list<OpenDialog>
     */
    private function find(): array
    {
        // Definitions can ask for the schemas of the page, and get here while their own dialog is still being found.
        if ($this->isFinding) {
            return array_slice($this->open, 0, $this->found);
        }

        $this->isFinding = true;

        try {
            while ($this->found < count($this->open)) {
                $dialog = $this->open[$this->found];
                $action = $this->findAction($dialog->path)?->resume($dialog->key, $dialog->arguments);

                if ($action === null || ! $action->canRun()) {
                    $this->closeFrom($this->found);
                    $this->say(__('duo::actions.gone'));

                    break;
                }

                $this->define($dialog, $action, $this->found);
                $this->found++;
            }
        } finally {
            $this->isFinding = false;
        }

        return $this->open;
    }

    private function define(OpenDialog $dialog, Action $action, int $level): void
    {
        $dialog->action = $action;
        $dialog->schema = $action->openSchema($this->livewire, "dialog-{$level}", "duoDialogs.{$level}");
    }

    /** Finds an action by what its button says. See Place::pathOf(). */
    private function findAction(string $path): ?Action
    {
        [$owner, $token, $name] = [...explode(':', $path, 3), '', ''];

        if (! str_contains($path, ':')) {
            return $this->livewire->getAction($path);
        }

        if ($token === '') {
            return $this->getAction($owner)?->getDialogAction($owner, $name);
        }

        foreach ($this->getPlaces() as $place) {
            if ($place instanceof HoldsActions && ($action = $place->findAction($owner, $token, $name)) !== null) {
                return $action;
            }
        }

        $component = $this->livewire->getSchema($owner)?->getComponent($token);

        return $component === null ? null : Finder::find($component->getParts(), $name);
    }

    // --- What people do

    /** Someone pressed the button of an action. */
    public function press(string $path, ?string $signed): mixed
    {
        // A second click, or one on something that is below a dialog by now.
        if (self::levelOf(explode(':', $path)[0]) !== count($this->find())) {
            $this->onlyDialogs();

            return null;
        }

        [$key, $arguments] = $signed === null ? [null, []] : Signature::read($this->livewire, $path, $signed) ?? [null, null];
        $action = $arguments === null ? null : $this->findAction($path)?->resume($key, $arguments)?->start();

        if ($action === null || ! $action->canRun() || $action->getUrl() !== null) {
            // The page that this person has is older than what they may do now.
            $this->say(self::explain($action));

            return null;
        }

        if (! $action->hasDialog()) {
            return $this->run($action, null, null, null);
        }

        $this->open($action, $path, $key, $action->getArguments());
        $this->onlyDialogs();

        return null;
    }

    /** @return array<string, HoldsSchemas> */
    private function getPlaces(): array
    {
        return (fn (): array => $this->duoPlaces)->call($this->livewire);
    }

    private static function explain(?Action $action): string
    {
        return ($action === null || $action->lacksRecord() ? null : $action->getRefusal()) ?? __('duo::actions.gone');
    }

    /** The dialog of an address such as /clients?action=edit&record=5. It only opens: nothing runs because of a link. */
    public function openFromLink(string $name, ?string $key): void
    {
        $action = $this->livewire->getAction($name);

        // Without a policy, nothing says who may see which record. Buttons carry a signature, and a link can't.
        if ($action === null || ($key !== null && ! $action->isGuarded())) {
            return;
        }

        $action = $action->resume($key, []);

        if ($action === null || ! $action->canRun()) {
            $this->say(self::explain($action));
        } elseif ($action->hasDialog()) {
            $this->open($action, $name, $key, []);
        }
    }

    /** @param  array<string, mixed>  $arguments */
    private function open(Action $action, string $path, ?string $key, array $arguments): void
    {
        $level = count($this->open);
        $this->open[] = $dialog = new OpenDialog(Str::random(8), $path, $key, $arguments);
        $this->found = $level + 1;
        $this->isChanged = true;
        $this->livewire->duoDialogs[$level] = [];

        try {
            $this->define($dialog, $action, $level);
            $action->fillSchema();
        } catch (Stop $stop) {
            $this->closeFrom($level);
            $this->say($stop->getMessage());
        }
    }

    public function close(string $id): void
    {
        foreach ($this->open as $level => $dialog) {
            if ($dialog->id === $id) {
                $this->closeFrom($level);
            }
        }

        $this->onlyDialogs();
    }

    private function closeFrom(int $level): void
    {
        $this->open = array_slice($this->open, 0, max(0, $level));
        $this->found = min($this->found, count($this->open));
        $this->isChanged = true;
        $this->livewire->duoDialogs = array_slice($this->livewire->duoDialogs, 0, count($this->open));

        $kept = Arr::where($this->livewire->getErrorBag()->messages(), fn (mixed $errors, string $path): bool => ! str_starts_with($path, 'duoDialogs.') || (int) explode('.', $path)[1] < count($this->open));
        $this->livewire->setErrorBag($kept);
    }

    /** Someone pressed the button of a dialog that does it. */
    public function submit(string $id, ?string $button): mixed
    {
        $this->find();
        $dialog = array_last($this->open);

        // Only the one on top. The second click of a double click finds it closed already.
        if ($dialog === null || $dialog->id !== $id || $dialog->action === null || ! $dialog->action->hasSubmit($button)) {
            $this->onlyDialogs();

            return null;
        }

        try {
            $data = $dialog->action->validateSchema();
        } catch (Stop $stop) {
            $this->stop($stop, $dialog);

            return null;
        } catch (ValidationException $failure) {
            $this->livewire->setErrorBag($failure->validator->errors());
            // For assertHasErrors() in tests, which reads which rule it was from an exception that nobody caught.
            app()->runningUnitTests() && store($this->livewire)->set('testing.validator', $failure->validator);
            $this->onlyDialogs();

            return null;
        }

        return $this->run($dialog->action, $dialog, $data, $button);
    }

    /** @param  array<string, mixed>|null  $data */
    private function run(Action $action, ?OpenDialog $dialog, ?array $data, ?string $button): mixed
    {
        $seconds = $action->countTime();

        if ($seconds !== null) {
            $this->say(trans_choice('duo::actions.too_many', $seconds));
            // The browser may have shown the result already. See optimistic().
            $dialog === null || $this->onlyDialogs();

            return null;
        }

        try {
            $result = $action->run($data, $button);
        } catch (Stop $stop) {
            $this->stop($stop, $dialog);

            return null;
        } catch (ValidationException $failure) {
            $dialog === null ? throw $failure : $this->showErrors($failure, $dialog);

            return null;
        }

        $level = array_search($dialog, $this->open, true);

        if (is_int($level)) {
            $again = $action->startsAgain($button);
            $kept = $again ? $action->getKeptValues() : [];
            $this->closeFrom($action->isClosingParents() ? 0 : $level);
            $dialog !== null && $again && $this->openAgain($dialog, $level, $kept);
        }

        $action->getSuccessMessage()?->send();
        $url = $action->getSuccessRedirect();
        $url === null || $this->livewire->redirect($url, navigate: app(Defaults::class)->navigates);

        // A file to download. Anything else is none of the browser's business.
        return $result instanceof Response ? $result : null;
    }

    /**
     * An empty dialog of the same action, such as for the next new record.
     *
     * @param  array<string, mixed>  $kept  Values to start with
     */
    private function openAgain(OpenDialog $dialog, int $level, array $kept): void
    {
        $action = count($this->open) === $level ? $this->findAction($dialog->path)?->resume($dialog->key, $dialog->arguments) : null;

        if ($action === null || ! $action->canRun()) {
            return;
        }

        $this->open($action, $dialog->path, $dialog->key, $dialog->arguments);

        foreach ($kept as $name => $value) {
            $action->getSchema()?->setRawValue("duoDialogs.{$level}.{$name}", $value);
        }
    }

    private function stop(Stop $stop, ?OpenDialog $dialog): void
    {
        $level = array_search($dialog, $this->open, true);

        if ($stop->closes && is_int($level)) {
            $this->closeFrom($level);
        }

        $this->say($stop->getMessage());
    }

    /** Errors that the action itself found: throw ValidationException::withMessages(['email' => '...']). */
    private function showErrors(ValidationException $failure, OpenDialog $dialog): void
    {
        $schema = $dialog->schema;
        $errors = $this->livewire->getErrorBag();
        $isShown = false;

        if ($schema === null) {
            return;
        }

        foreach ($failure->errors() as $name => $messages) {
            $path = str_starts_with($name, 'duoDialogs.') ? $name : $schema->getStatePath().".{$name}";

            foreach ($messages as $message) {
                if ($schema->getFieldAt($path)?->isShown()) {
                    $isShown = true;
                    $errors->add($path, $message);
                } else {
                    $this->say($message);
                }
            }
        }

        $this->livewire->setErrorBag($errors);
        $isShown && $this->livewire->dispatch('duo-invalid', form: $schema->getId());
    }

    private function say(string $error): void
    {
        $error === '' || Notification::make($error)->error()->send();
    }

    // --- Drawing

    /** @return array<string, Schema> */
    public function getSchemas(): array
    {
        $schemas = [];

        foreach ($this->find() as $level => $dialog) {
            if ($dialog->schema !== null) {
                $schemas["dialog-{$level}"] = $dialog->schema;
            }
        }

        return $schemas;
    }

    /** Nothing else on the page changed, so the browser only gets the dialogs. */
    private function onlyDialogs(): void
    {
        (fn () => $this->drawOnlyChanges())->call($this->livewire);
    }

    /** Draws all of them, with marks around them so that they can be replaced without the rest of the page. */
    public function draw(): string
    {
        $this->isDrawn = true;
        $this->views = [];
        $html = '';

        foreach ($this->find() as $level => $dialog) {
            if ($dialog->action !== null) {
                $this->views[$dialog->id] = $view = $dialog->action->toDialog($dialog->id, "dialog-{$level}");
                $html .= $view->toHtml();
            }
        }

        return (new Drawing(true))->wrap(self::TOKEN, $html);
    }

    /** @return list<string> */
    public function drawChanges(array $known): array
    {
        $changes = [];

        foreach ($this->find() as $level => $dialog) {
            $was = $known["dialog-{$level}"] ?? null;
            $action = $dialog->action;

            if ($this->isChanged || $was === null || $action === null) {
                return [$this->draw()];
            }

            $view = $this->views[$dialog->id] = $action->toDialog($dialog->id, "dialog-{$level}");
            $found = match (true) {
                ($was[self::FRAME] ?? null) !== $view->fingerprint() => null,
                $view->form === null => [],
                isset($was[self::WHOLE]) => $was[self::WHOLE] === $view->form->fingerprint() ? [] : null,
                default => $dialog->schema?->getDrawing()->changes($view->form->getRoot(), $was),
            };

            if ($found === null) {
                return [$this->draw()];
            }

            $changes = [...$changes, ...$found];
        }

        return $this->isChanged ? [$this->draw()] : $changes;
    }

    public function finish(bool $isPageDrawn): array
    {
        // Something else left out the page, such as an island or a redirect.
        $html = $this->isChanged && ! $this->isDrawn && ! $isPageDrawn
            ? [(fn (Closure $draw): string => $this->duringDrawing($draw))->call($this->livewire, $this->draw(...))]
            : [];

        // Typed in a dialog that was closing.
        $this->livewire->duoDialogs = array_slice(array_filter($this->livewire->duoDialogs, is_array(...)), 0, count($this->open));
        $known = [];

        foreach ($this->open as $level => $dialog) {
            $view = $this->views[$dialog->id] ?? null;
            $known["dialog-{$level}"] = $view === null ? $this->getKnown($level) : [self::FRAME => $view->fingerprint(), ...match (true) {
                $view->form === null => [],
                $dialog->schema?->isLive() => $dialog->schema->getDrawing()->fingerprints($view->form->getRoot()),
                default => [self::WHOLE => $view->form->fingerprint()],
            }];
        }

        return [$html, array_filter($known)];
    }

    /** @return array<string, string> What the browser still has, if nothing was drawn in this request */
    private function getKnown(int $level): array
    {
        return (fn (): array => $this->duoDrawn["dialog-{$level}"] ?? [])->call($this->livewire);
    }
}
