<x-workbench::gallery title="Choices">
    <x-duo::page title="Choices" narrow>
        <x-duo::card title="Checkboxes and switches">
            <x-duo::checkbox label="Send a receipt" name="receipt" checked />
            <x-duo::checkbox label="Remind me" name="remind" hint="By email, a day before." />
            <x-duo::checkbox label="Not available" name="na" disabled />
            <x-duo::switch label="Online booking" name="booking" checked />
            <x-duo::switch label="Text messages" name="sms" hint="Costs ₦4 each." end />
            <x-duo::checkboxes label="Working days" name="days[]" inline :value="['mon', 'wed']" :options="['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday']" />
        </x-duo::card>
        <x-duo::card title="One of a few">
            <x-duo::radios label="Plan" name="plan" value="basic" :options="['basic' => 'Basic', 'plus' => 'Plus']" hint="You can change it later." />
            <x-duo::segmented label="Meeting" name="meeting" value="online" :options="['online' => 'Online', 'office' => 'In person', 'phone' => 'Phone']" />
            <x-duo::choice-chips label="Status" name="status" value="active" :options="['all' => 'All', 'active' => 'Active', 'paused' => 'Paused']" />
            <x-duo::choice-chips label="Services" name="services[]" multiple :value="['a', 'c']" :options="['a' => 'Counselling', 'b' => 'Coaching', 'c' => 'Assessment']" />
        </x-duo::card>
        <x-duo::card title="Slider">
            <x-duo::slider label="How are you today?" name="mood" :min="1" :max="10" :value="7" :ends="['Very low', 'Very good']" />
        </x-duo::card>
        <x-duo::card title="Theme"><div><x-duo::theme-switch /></div></x-duo::card>
    </x-duo::page>
</x-workbench::gallery>
