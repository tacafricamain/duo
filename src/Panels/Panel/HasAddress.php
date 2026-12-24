<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use Closure;
use Duo\Panels\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Livewire\Livewire;

/** Where a panel lives, and what happens to a request before it gets there. */
trait HasAddress
{
    private const array PATHS = [
        'login' => 'login',
        'logout' => 'logout',
        'register' => 'register',
        'password-reset' => 'password-reset',
        'email-verification' => 'email-verification',
        'email-change' => 'email-change',
        'profile' => 'profile',
    ];

    private string $path = 'admin';

    /** @var list<string> */
    private array $domains = [];

    /** @var array<string, string> */
    private array $paths = self::PATHS;

    /** @var list<string> */
    private array $middleware = ['web'];

    /** @var list<string> */
    private array $authMiddleware = [];

    /** @var list<Closure(self): mixed> */
    private array $routes = [];

    /** @var list<Closure(self): mixed> */
    private array $authenticatedRoutes = [];

    /** @var string|Closure(): string|null */
    private string|Closure|null $homeUrl = null;

    /** 'admin' gives example.com/admin. An empty path puts the panel at the root of its domain. */
    public function path(string $path): self
    {
        $this->path = trim($path, '/');

        return $this;
    }

    public function domain(?string $domain): self
    {
        return $this->domains($domain === null ? [] : [$domain]);
    }

    /** @param  list<string>  $domains Links stay on the domain someone is visiting. */
    public function domains(array $domains): self
    {
        $this->domains = $domains;

        return $this;
    }

    /**
     * Other addresses for the account pages.
     *
     * @param  array<string, string>  $paths  Such as ['login' => 'sign-in']
     */
    public function paths(array $paths): self
    {
        if ($unknown = array_diff_key($paths, self::PATHS)) {
            throw new InvalidArgumentException('Duo: unknown path "'.array_key_first($unknown).'". There is: '.implode(', ', array_keys(self::PATHS)).'.');
        }

        $this->paths = array_map(fn (string $path): string => trim($path, '/'), [...$this->paths, ...$paths]);

        return $this;
    }

    /**
     * Runs for every page of the panel, after Laravel's "web" group.
     *
     * @param  list<string>  $middleware
     * @param  bool  $persistent  Whether it also runs for each later Livewire request of the page
     */
    public function middleware(array $middleware, bool $persistent = false): self
    {
        $this->middleware = [...$this->middleware, ...$middleware];

        return $this->persist($middleware, $persistent);
    }

    /**
     * Runs only for pages that need a signed-in user, once we know who that is.
     *
     * @param  list<string>  $middleware
     * @param  bool  $persistent  Whether it also runs for each later Livewire request of the page
     */
    public function authMiddleware(array $middleware, bool $persistent = false): self
    {
        $this->authMiddleware = [...$this->authMiddleware, ...$middleware];

        return $this->persist($middleware, $persistent);
    }

    /** @param  Closure(self): mixed  $routes Routes of your own, for everyone, with the panel's address and name in front */
    public function routes(Closure $routes): self
    {
        $this->routes[] = $routes;

        return $this;
    }

    /** @param  Closure(self): mixed  $routes The same, for signed-in users */
    public function authenticatedRoutes(Closure $routes): self
    {
        $this->authenticatedRoutes[] = $routes;

        return $this;
    }

    /** @param  string|Closure(): string|null  $url Where the logo leads, and where people land after signing in. Without it: the first page they may see */
    public function homeUrl(string|Closure|null $url): self
    {
        $this->homeUrl = $url;

        return $this;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /** The address of an account page, such as 'login'. */
    public function getPathFor(string $page): string
    {
        return $this->paths[$page];
    }

    /** @return list<string> */
    public function getDomains(): array
    {
        return $this->domains;
    }

    /** @return list<string> */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /** @return list<string> */
    public function getAuthMiddleware(): array
    {
        return $this->authMiddleware;
    }

    /** @return list<Closure(self): mixed> */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /** @return list<Closure(self): mixed> */
    public function getAuthenticatedRoutes(): array
    {
        return $this->authenticatedRoutes;
    }

    /** The full name of a route in this panel. With several domains, the one of the domain being visited. */
    public function routeName(string $name, ?string $domain = null): string
    {
        $domain ??= in_array(request()->getHost(), $this->domains, true) ? request()->getHost() : null;

        return "duo.{$this->id}.".($domain === null || $domain === ($this->domains[0] ?? null) ? '' : "{$domain}.").$name;
    }

    /** @param  array<string, mixed>  $parameters */
    public function route(string $name, array $parameters = [], bool $absolute = true): string
    {
        return route($this->routeName($name), $parameters, $absolute);
    }

    public function hasRoute(string $name): bool
    {
        return Route::has($this->routeName($name));
    }

    /** The panel's first page for whoever is visiting. */
    public function getUrl(): string
    {
        if ($this->homeUrl !== null) {
            return $this->evaluate($this->homeUrl);
        }

        foreach ($this->getPages() as $page) {
            if ($page::getPath() === '' && $page::isAllowed()) {
                return $page::getUrl(panel: $this);
            }
        }

        foreach ($this->getPagesInMenuOrder() as $page) {
            if ($page::isAllowed()) {
                return $page::getUrl(panel: $this);
            }
        }

        return $this->route('home');
    }

    /** Whether an address is inside this panel, also when no page exists there. */
    public function covers(Request $request): bool
    {
        return ($this->domains === [] || in_array($request->getHost(), $this->domains, true))
            && ($this->path === '' || $request->is($this->path, "{$this->path}/*"));
    }

    /** The panel's part of the address as the browser sees it, also when the app itself is in a folder. */
    public function getBasePath(): string
    {
        return rtrim(request()->getBaseUrl(), '/').'/'.$this->path;
    }

    /** @param  list<string>  $middleware */
    private function persist(array $middleware, bool $persistent): self
    {
        if ($persistent) {
            Livewire::addPersistentMiddleware($middleware);
        }

        return $this;
    }
}
