@use(Duo\Support\Icon)

@props(['href' => null, 'avatar' => null, 'name' => null, 'icon' => null])
<li {{ $attributes->class('duo-list-row') }}>
    @isset($start){{ $start }}@elseif ($avatar || $name)<x-duo::avatar :name="$name ?? ''" :src="$avatar" />@else{{ Icon::svg($icon, 'duo-muted') }}@endisset
    <div class="duo-list-text">
        <span class="duo-list-main">@if ($href)<a href="{{ $href }}" class="duo-row-link">{{ $slot }}</a>@else{{ $slot }}@endif</span>
        @isset($secondary)<span class="duo-list-second">{{ $secondary }}</span>@endisset
    </div>
    @isset($status)<div class="duo-list-status">{{ $status }}</div>@endisset
    @isset($end)<div class="duo-list-end">{{ $end }}</div>@endisset
</li>
