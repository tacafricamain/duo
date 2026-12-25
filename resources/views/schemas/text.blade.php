<p @class(['duo-text', "duo-tone-{$tone}" => $tone && $tone !== 'muted', 'duo-muted' => $tone === 'muted', 'is-strong' => $strong])>{{ \Duo\Support\Icon::svg($icon) }}<span>{{ $text }}</span></p>
