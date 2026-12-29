<?php

declare(strict_types=1);

$pages = ['/', ...array_map(fn (string $page) => "/gallery/{$page}", ['buttons', 'status', 'fields', 'choices', 'pickers', 'containers', 'overlays', 'icons', 'live']), '/actions/every', '/examples/clients', '/examples/client', '/examples/focus', '/examples/sign-in'];

it('shows every gallery page', function (string $page) {
    $this->withoutExceptionHandling()->get($page)->assertOk();
})->with($pages);

it('has a gallery entry for every component', function () {
    $gallery = implode('', array_map(file_get_contents(...), glob(dirname(__DIR__, 3).'/workbench/resources/views/*/*.blade.php')));
    $missing = [];

    foreach (glob(dirname(__DIR__, 3).'/resources/views/components/*.blade.php') as $file) {
        $name = basename($file, '.blade.php');

        // Used by the other components. <x-duo::shell> prints the document, its head and the messages.
        if (! in_array($name, ['document', 'head', 'snackbars', 'field', 'fieldset'], true) && ! preg_match("/<x-duo::{$name}[\\s>\\/]/", $gallery)) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
});
