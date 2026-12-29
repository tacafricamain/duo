@php
    $explains = $action->isDisabled && $action->tooltip !== null;
    $href = $action->isDisabled ? null : $action->url;
    $attributes = $action->attributes->merge(array_filter([
        'data-duo-tip' => $action->tooltip,
        'aria-disabled' => $explains ? 'true' : null,
        'role' => $action->isPressed === null ? null : 'menuitemcheckbox',
        'aria-checked' => $action->isPressed === null ? null : ($action->isPressed ? 'true' : 'false'),
        'target' => $href !== null && $action->opensNewTab ? '_blank' : null,
        'rel' => $href !== null && $action->opensNewTab ? 'noopener' : null,
    ]));
@endphp
<x-duo::menu-item :icon="$action->isPressed && $action->pressedIcon !== null ? $action->pressedIcon : $action->icon" :danger="$action->isDanger" :badge="$action->badge" :badge-tone="$action->badgeTone" :$href :disabled="$action->isDisabled && ! $explains" :$attributes>{{ $action->label }}</x-duo::menu-item>
