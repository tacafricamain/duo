<x-duo::sign-in title="Sign in" brand="Example Clinic" intro="Use your work account." :theme="request('theme')" :dir="request('dir')" :color="request('color')">
    <form method="post" action="/gallery/saved" class="duo-sign-in-form">
        @csrf
        <x-duo::input label="Email" name="email" type="email" autocomplete="username" required />
        <x-duo::input label="Password" name="password" type="password" autocomplete="current-password" required />
        <x-duo::checkbox label="Keep me signed in" name="remember" />
        <div class="duo-sign-in-actions"><x-duo::button variant="text" href="/">Forgot password?</x-duo::button><x-duo::button type="submit">Sign in</x-duo::button></div>
    </form>
</x-duo::sign-in>
