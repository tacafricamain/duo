@props(['actions', 'align' => 'start'])
@php($actions = $actions instanceof Duo\Actions\Views\ActionList ? $actions : new Duo\Actions\Views\ActionList($actions))
@unless ($actions->isEmpty())
    <div {{ $attributes->class(['duo-actions', "is-{$align}" => $align !== 'start']) }}>{{ $actions }}</div>
@endunless
