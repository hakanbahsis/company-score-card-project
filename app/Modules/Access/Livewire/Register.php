<?php

namespace App\Modules\Access\Livewire;

use App\Modules\Access\Actions\RegisterOwner;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Kayıt ol')]
class Register extends Component
{
    public string $organizationName = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'organizationName' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ];
    }

    public function register(RegisterOwner $registerOwner): void
    {
        $this->email = Str::lower(trim($this->email));

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->reset('password', 'password_confirmation');

            throw $e;
        }

        $user = $registerOwner->handle($this->organizationName, $this->name, $this->email, $this->password);

        Auth::guard('web')->login($user);
        session()->regenerate();

        $this->redirectRoute('scorecard');
    }

    public function render(): View
    {
        return view('livewire.access.register');
    }
}
