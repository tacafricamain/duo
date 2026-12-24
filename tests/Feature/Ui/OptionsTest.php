<?php

declare(strict_types=1);

use Duo\Support\Options;
use Duo\Tests\Fixtures\Risk;
use Illuminate\Support\Collection;

enum Plan: string
{
    case Basic = 'basic';
    case PlusYearly = 'plus';
}

it('reads arrays, collections and enums', function (mixed $options, array $expected) {
    expect(Options::from($options))->toBe($expected);
})->with([
    'array' => [['a' => 'A'], ['a' => 'A']],
    'collection' => [new Collection([3 => 'Three']), [3 => 'Three']],
    'enum' => [Plan::class, ['basic' => 'Basic', 'plus' => 'Plus Yearly']],
    'enum with labels' => [Risk::class, [1 => 'low risk', 2 => 'high risk']],
]);

it('refuses other classes', fn () => Options::from(stdClass::class))->throws(InvalidArgumentException::class);
