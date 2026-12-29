@if ($group->isJoined)
    <x-duo::button-group :label="$group->label">@foreach ($group->actions as $action){{ $action }}@endforeach</x-duo::button-group>
@else
    <x-duo::menu :label="$group->label" :icon="$group->icon ?? 'more_vert'">
        @if ($group->variant !== null)
            <x-slot:trigger><x-duo::button :variant="$group->variant" :icon="$group->icon" icon-end="arrow_drop_down">{{ $group->label }}</x-duo::button></x-slot:trigger>
        @endif
        @foreach ($group->actions as $action){{ new Illuminate\Support\HtmlString($action->toMenuItem()) }}@endforeach
    </x-duo::menu>
@endif
