<?php

declare(strict_types=1);

namespace Duo\Prototypes\Testing;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use RuntimeException;
use Throwable;

/**
 * Sends the same requests a browser would, islands included, and keeps the replies.
 * Livewire's own test helper always draws the whole component, which hides what we want to see.
 */
final class WireClient
{
    public int $status = 0;

    /** Size of the last response body. */
    public int $bytes = 0;

    public string $body = '';

    /** HTML in the last response: the page, or the parts that were drawn again. */
    public string $html = '';

    /** @var array<string, mixed> */
    public array $effects = [];

    public ?Throwable $exception = null;

    private string $snapshot = '';

    public function open(string $uri): self
    {
        $this->html = $this->request(Request::create($uri));

        // The first component on the page.
        if (! preg_match('/wire:snapshot="([^"]+)"/', $this->html, $match)) {
            throw new RuntimeException("No Livewire component at [{$uri}], status {$this->status}.", previous: $this->exception);
        }

        $this->snapshot = html_entity_decode($match[1], ENT_QUOTES);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $updates
     * @param  list<array{0: string, 1?: list<mixed>}>  $calls
     */
    public function send(array $updates = [], array $calls = [], ?string $island = null): self
    {
        $metadata = $island === null ? [] : ['island' => ['name' => $island, 'mode' => 'morph']];

        // What the browser sends when only a value changed.
        $calls = $calls === [] ? [['$commit']] : $calls;

        $body = $this->request(Request::create(
            app(HandleRequests::class)->getUpdateUri(),
            'POST',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_LIVEWIRE' => '1'],
            content: json_encode(['components' => [[
                'snapshot' => $this->snapshot,
                'updates' => (object) $updates,
                'calls' => array_map(fn (array $call): array => [
                    'method' => $call[0], 'params' => $call[1] ?? [], 'path' => '', 'metadata' => $metadata,
                ], $calls),
            ]]], JSON_THROW_ON_ERROR),
        ));

        $this->effects = [];
        $this->html = '';

        if ($this->status === 200) {
            $component = json_decode($body, true, flags: JSON_THROW_ON_ERROR)['components'][0];
            $this->snapshot = $component['snapshot'];
            $this->effects = $component['effects'];
            $this->html = ($this->effects['html'] ?? '').implode('', $this->effects['islandFragments'] ?? []);
        }

        return $this;
    }

    /** A public property as the server last reported it. */
    public function get(string $property): mixed
    {
        $plain = function (mixed $value) use (&$plain): mixed {
            // Livewire wraps arrays as [value, {s: 'arr'}].
            if (is_array($value) && count($value) === 2 && is_array($value[1] ?? null) && ($value[1]['s'] ?? null) === 'arr') {
                $value = $value[0];
            }

            return is_array($value) ? array_map($plain, $value) : $value;
        };

        return data_get($plain(json_decode($this->snapshot, true)['data']), $property);
    }

    /** @return list<string> keys of the records drawn, in order */
    public function rows(): array
    {
        preg_match_all('/wire:key="(?:row|card)-(\d+)"/', $this->html, $matches);

        return $matches[1];
    }

    /** @return list<string> every dialog a button on the screen could open, such as "edit:12" */
    public function actions(): array
    {
        preg_match_all("/openDialog\('([^']+)',(?:'(\w+)'|null),\d+\)/", $this->html, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): string => $match[1].':'.($match[2] ?? ''), $matches);
    }

    private function request(Request $request): string
    {
        $kernel = app(Kernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        $body = (string) $response->getContent();
        $this->status = $response->getStatusCode();
        $this->body = $body;
        $this->bytes = strlen($body);
        $this->exception = $response->exception ?? null;

        return $body;
    }
}
