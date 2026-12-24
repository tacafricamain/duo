<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;

class Orders extends Page
{
    protected static string $view = 'workbench::admin.orders';

    protected static Symbol $icon = Symbol::ShoppingCart;

    protected static string $navigationGroup = 'Shop';

    /** The same name as a setting of the page. That must be possible. */
    public string $title = '';

    /** @var list<string> */
    public array $orders = ['Order 1001', 'Order 1002'];

    public static function getNavigationBadge(): int
    {
        return 2;
    }

    public function add(): void
    {
        $this->validate(['title' => 'required']);
        $this->orders[] = $this->title;
        $this->reset('title');
        $this->dispatch('duo-snackbar', message: 'Order added', tone: 'success');
    }

    /** Fails, so that the browser tests can see what happens then. */
    public function fail(int $status): void
    {
        abort($status);
    }
}
