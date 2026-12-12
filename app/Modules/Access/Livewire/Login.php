<?php

namespace App\Modules\Access\Livewire;

use App\Modules\Access\Actions\LogIn as LogInAction;
use App\Modules\Access\Exceptions\InvalidCredentials;
use App\Modules\Access\Exceptions\TooManyLoginAttempts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Giriş yap')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function login(LogInAction $logIn): void
    {
        $this->validate();

        try {
            $logIn->handle($this->email, $this->password, (string) request()->ip());
        } catch (TooManyLoginAttempts $e) {
            $this->reset('password');
            $this->addError('email', __('auth.throttle', ['seconds' => $e->retryAfterSeconds]));

            return;
        } catch (InvalidCredentials) {
            $this->reset('password');
            $this->addError('email', __('auth.failed'));

            return;
        }

        $this->redirectRoute('scorecard');
    }

    public function render(): View
    {
        return view('livewire.access.login');
    }
}
