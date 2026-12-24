<x-workbench::gallery title="Start">
    <x-duo::page title="Duo workbench" description="Every component, in every state. Used for development and by the browser tests.">
        <x-slot:actions><x-duo::theme-switch /></x-slot:actions>
        <p class="duo-sr" data-testid="hidden">Hidden, but read aloud.</p>
        <p class="duo-sr app-override" data-testid="override">Changed by the app.</p>
        <div class="duo-grid" style="--duo-min: 14rem">
            <x-duo::stat label="Components" value="66" icon="dashboard" />
            <x-duo::stat label="Icons" value="200" icon="star" tone="success" note="Add more with duo:icon" />
            <x-duo::stat label="Brand colours to choose" value="1" icon="palette" tone="warning" />
        </div>
        <x-duo::card title="Colours" description="All worked out from one brand colour.">
            <div class="duo-row">
                @foreach (['#0b57d0' => 'Blue', '#146c2e' => 'Green', '#c2410c' => 'Orange', '#7c3aed' => 'Purple', '#0f766e' => 'Teal', '#facc15' => 'Yellow', '#111827' => 'Ink'] as $hex => $name)
                    <x-duo::chip :href="'?color='.urlencode($hex)">{{ $name }}</x-duo::chip>
                @endforeach
            </div>
        </x-duo::card>
        <x-duo::card title="Type" description="Google Sans, served from your own site.">
            <h1>Heading 1: ₦25,000 and €40</h1>
            <h2>Heading 2: Ẹniọlá Adéṣínà</h2>
            <h3>Heading 3: Nguyễn Thị Minh Khai</h3>
            <p>Body text, 14 pixels. <x-duo::link href="/gallery/buttons">A link</x-duo::link> looks like this.</p>
        </x-duo::card>
    </x-duo::page>
</x-workbench::gallery>
