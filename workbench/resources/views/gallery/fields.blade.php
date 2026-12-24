<x-workbench::gallery title="Fields">
    <x-duo::page title="Fields" narrow>
        <form method="post" action="/gallery/fields" class="duo-card" novalidate>
            @csrf
            <x-duo::section title="Text" :columns="2">
                <x-duo::input label="Full name" name="full_name" autocomplete="name" hint="As it is on the ID card." />
                <x-duo::input label="Email" name="email" type="email" icon="mail" placeholder="name@example.com" optional />
                <x-duo::input label="Fee" name="fee" inputmode="decimal" prefix="₦" suffix="per session" value="25000" />
                <x-duo::input label="Password" name="password" type="password" autocomplete="new-password" />
                <x-duo::input label="City" name="address[city]" value="Lagos" />
                <x-duo::input label="With an error" name="wrong" value="12" error="Use at least 8 digits." />
                <x-duo::input label="Disabled" name="off" value="Can't be changed" disabled />
                <x-duo::select label="State" name="state" :options="['Lagos' => 'Lagos', 'Kano' => 'Kano', 'South' => ['Edo' => 'Edo', 'Delta' => 'Delta']]" />
                <x-duo::textarea label="About" name="about" class="is-full" hint="Only staff can read this." />
            </x-duo::section>
            <x-duo::section title="Choices">
                <x-duo::radios label="How should we contact them?" name="contact" inline :options="['phone' => 'Phone', 'email' => 'Email', 'none' => 'Not at all']" />
                <x-duo::checkbox label="They accept the terms" name="terms" />
            </x-duo::section>
            <div class="duo-row" style="justify-content: flex-end"><x-duo::button variant="text" type="reset">Cancel</x-duo::button><x-duo::button type="submit">Save client</x-duo::button></div>
        </form>
        <x-duo::card title="Search"><x-duo::search placeholder="Search clients" /></x-duo::card>
    </x-duo::page>
</x-workbench::gallery>
