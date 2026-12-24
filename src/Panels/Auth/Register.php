<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class Register extends AccountPage
{
    use ForGuests;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    protected function getView(): string
    {
        return 'duo::panels.auth.register';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.register');
    }

    protected function getIntro(): ?string
    {
        return __('duo::panels.sign_in_intro', ['panel' => Panel::get()->getBrandName()]);
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(Panel::get()->newUser()::class, 'email')],
            'password' => ['required', 'string', 'max:255', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['name' => __('duo::panels.name'), 'email' => __('duo::panels.email'), 'password' => __('duo::panels.password')];
    }

    public function register(): void
    {
        $this->limit('register', 'email', perMinute: 10);
        $this->email = trim($this->email);
        $data = $this->validate();

        $user = $this->create($data);
        event(new Registered($user));

        $before = Panel::get()->guard()->id();
        Panel::get()->guard()->login($user);
        $this->enter($before);
    }

    /** @param  array<string, mixed>  $data What was filled in, checked */
    protected function create(array $data): Model&Authenticatable
    {
        // Written field by field, so it doesn't matter which ones your model allows to be filled at once.
        $user = Panel::get()->newUser()->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->save();

        return $user;
    }
}
