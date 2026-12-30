<?php

declare(strict_types=1);

// Each module in src/, and the modules it may use. Dependencies point one way only.
// Why, and what to do when you need an exception: docs/decisions/0001-modules.md

$base = ['Support', 'Ui', 'Schemas', 'Notifications', 'Actions'];

return [
    'Support' => [],
    'Ui' => ['Support'],
    'Schemas' => ['Support', 'Ui'],
    'Notifications' => ['Support', 'Ui', 'Schemas'],
    'Actions' => ['Support', 'Ui', 'Schemas', 'Notifications'],

    'Forms' => $base,
    'Infolists' => $base,
    'Tables' => [...$base, 'Forms'], // Filters and editable columns are fields.
    'Widgets' => [...$base, 'Forms', 'Tables'], // Dashboard filters, and tables on dashboards.

    'Panels' => [...$base, 'Forms', 'Infolists', 'Tables', 'Widgets'],
    // For the tests of an app, so it is about everything that a page can have.
    'Testing' => [...$base, 'Forms', 'Tables'],
    'Extras' => [...$base, 'Forms', 'Infolists', 'Tables', 'Widgets', 'Panels'],
];
