@php($many = collect(range(1, 3000))->mapWithKeys(fn ($number) => [$number => "Client number {$number}"]))
<x-workbench::gallery title="Select and dates">
    <x-duo::page title="Select and dates" narrow>
        <x-duo::card title="Select">
            <x-duo::fields :columns="2">
                <x-duo::select label="Plain" name="plain" :options="['a' => 'Basic', 'b' => 'Plus']" value="b" />
                <x-duo::select label="State" name="state" searchable :options="\Workbench\App\Clients::states()" />
                <x-duo::select label="Languages" name="languages[]" multiple :value="['en', 'yo']" :options="['en' => 'English', 'yo' => 'Yorùbá', 'ig' => 'Igbo', 'ha' => 'Hausa', 'fr' => 'French']" />
                <x-duo::select label="3,000 clients" name="client" searchable :options="$many" value="2500" />
                <x-duo::select label="With an error" name="bad" searchable :options="['a' => 'A']" error="Choose a doctor." />
                <x-duo::select label="Disabled" name="off" searchable disabled :options="['a' => 'A']" value="a" />
            </x-duo::fields>
        </x-duo::card>
        <x-duo::card title="Dates and times">
            <x-duo::fields :columns="2">
                <x-duo::date label="Date of birth" name="born" value="1990-02-28" />
                <x-duo::date label="Next visit" name="visit" type="datetime-local" step="1800" />
                <x-duo::date label="Starts at" name="starts" type="time" value="09:30" />
                <x-duo::date label="Within March" name="limited" value="2026-03-14" min="2026-03-10" max="2026-03-20" />
            </x-duo::fields>
        </x-duo::card>
    </x-duo::page>
</x-workbench::gallery>
