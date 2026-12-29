@php
    // If there is a reason why it can't be used, people have to be able to get to it.
    $explains = $action->isDisabled && $action->tooltip !== null;
    $disabled = $action->isDisabled && ! $explains;
    $href = $action->isDisabled ? null : $action->url;
    $attributes = $action->attributes->merge(array_filter([
        'data-duo-tip' => $action->tooltip,
        'aria-disabled' => $explains ? 'true' : null,
        'aria-pressed' => $action->isPressed === null ? null : ($action->isPressed ? 'true' : 'false'),
        'target' => $href !== null && $action->opensNewTab ? '_blank' : null,
        'rel' => $href !== null && $action->opensNewTab ? 'noopener' : null,
    ]))->class(['has-danger' => $action->isDanger]);
@endphp
@switch ($action->shape)
    @case ('icon-button')
        <x-duo::icon-button :icon="$action->icon" :label="$action->label" :pressed-icon="$action->pressedIcon" :badge="$action->badge" :badge-tone="$action->badgeTone" :size="$action->size" :$href :$disabled :$attributes />
        @break
    @case ('link')
        <x-duo::link :icon="$action->icon" :$href :$disabled :$attributes>{{ $action->label }}</x-duo::link>
        @break
    @case ('chip')
        <x-duo::chip button :icon="$action->isPressed && $action->pressedIcon !== null ? $action->pressedIcon : $action->icon" :size="$action->size" :$href :$disabled :$attributes>{{ $action->label }}</x-duo::chip>
        @break
    @default
        <x-duo::button :variant="$action->isDanger && $action->variant === 'filled' ? 'danger' : $action->variant" :icon="$action->icon" :icon-end="$action->iconEnd" :pressed-icon="$action->pressedIcon" :badge="$action->badge" :badge-tone="$action->badgeTone" :size="$action->size" :$href :$disabled :$attributes>{{ $action->label }}</x-duo::button>
@endswitch
