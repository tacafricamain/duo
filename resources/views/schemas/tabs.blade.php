<div class="duo-tab-group">
    <x-duo::tabs panels :$label :id="$part->id" :data-duo-query="$query">
        @foreach ($tabs as $tab)
            <x-duo::tab :panel="$tab['id']" :active="$tab['id'] === $active" :icon="$tab['icon']" :data-duo-name="$tab['name']" :hidden="$tab['hidden']" :data-duo-when="$tab['conditions'] === [] ? null : json_encode($tab['conditions'])">
                {{ $tab['label'] }}
                @if ($tab['badge'] !== null)<x-duo::badge :tone="$tab['tone']">{{ $tab['badge'] }}</x-duo::badge>@endif
                @if ($tab['errors'])<span class="duo-mistakes"><span class="duo-sr">({{ trans_choice('duo::forms.errors', $tab['errors']) }})</span></span>@endif
            </x-duo::tab>
        @endforeach
    </x-duo::tabs>
    {{ $inside() }}
</div>
