<?php

declare(strict_types=1);

namespace Duo\Panels\Discovery;

use Duo\Panels\Panel;
use Illuminate\Filesystem\Filesystem;

/** The saved list of what is in each panel, so that a live site doesn't search folders on every request. */
final class Manifest
{
    /** @var array<string, array<string, list<class-string>>>|null */
    private ?array $saved = null;

    public function __construct(private readonly Filesystem $files, private readonly string $path) {}

    /** @return array<string, list<class-string>>|null Null when nothing is saved for this panel */
    public function contents(string $panel): ?array
    {
        $this->saved ??= $this->exists() ? require $this->path : [];

        return $this->saved[$panel] ?? null;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /** @param  array<string, Panel>  $panels */
    public function save(array $panels): void
    {
        $this->saved = array_map(fn (Panel $panel): array => $panel->findContents(), $panels);
        $this->files->ensureDirectoryExists(dirname($this->path));
        $this->files->replace($this->path, '<?php return '.var_export($this->saved, true).';'.PHP_EOL);

        // Otherwise a server that never checks files for changes would keep the old list.
        function_exists('opcache_invalidate') && opcache_invalidate($this->path, true);
    }

    public function clear(): void
    {
        $this->files->delete($this->path);
        $this->saved = null;
    }

    /**
     * Whether the saved list still matches the files.
     *
     * @param  array<string, Panel>  $panels
     */
    public function isCurrent(array $panels): bool
    {
        foreach ($panels as $id => $panel) {
            if ($this->contents($id) !== $panel->findContents()) {
                return false;
            }
        }

        return true;
    }
}
