<?php

declare(strict_types=1);

return [

    /*
    | Your brand colour, as a six-digit hex value. Every other colour is worked out from it, for light and dark.
    | If white text can't be read on it, buttons use a darker version.
    */
    'color' => env('DUO_COLOR', '#0b57d0'),

    /*
    | 'light', 'dark' or 'system' (follows the device). People can still pick their own with <x-duo::theme-switch>.
    */
    'theme' => env('DUO_THEME', 'system'),

    /*
    | Duo is flat, with thin outlines around raised surfaces. Set this to true for soft shadows.
    */
    'shadows' => false,

];
