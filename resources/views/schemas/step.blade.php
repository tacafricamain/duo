<div class="duo-step-panel" role="group" id="{{ $part->id }}" aria-labelledby="{{ $part->id }}-title" tabindex="-1" data-duo-step-panel="{{ $part->token }}" @if (! $first) hidden @endif>
    @if ($description)<p class="duo-step-text">{{ $description }}</p>@endif
    <x-duo::fields :$columns>{{ $inside() }}</x-duo::fields>
</div>
