<x-duo::focus title="New assessment" close="/examples/clients" :theme="request('theme')" :dir="request('dir')" :color="request('color')">
    <x-slot:actions><x-duo::button type="submit" form="assessment">Save assessment</x-duo::button></x-slot:actions>
    <form id="assessment" method="post" action="/gallery/saved">
        @csrf
        <x-duo::stepper label="Progress" :current="1" :steps="['History', 'Today', 'Plan']" />
        <x-duo::section title="History" style="margin-top: 1.5rem"><x-duo::textarea label="What brings them here?" name="reason" /><x-duo::checkboxes label="Have they had help before?" name="help[]" :options="['gp' => 'From a doctor', 'counsellor' => 'From a counsellor', 'family' => 'From family']" /></x-duo::section>
        <x-duo::section title="Today" :columns="2"><x-duo::slider label="Mood" name="mood" :min="1" :max="10" :value="5" :ends="['Low', 'Good']" /><x-duo::date label="Next visit" name="next" /></x-duo::section>
    </form>
</x-duo::focus>
