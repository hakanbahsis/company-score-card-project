<div>
    <h1 class="mb-6 text-2xl font-semibold">{{ __('auth.register.title') }}</h1>

    <form wire:submit="register" class="space-y-4 rounded-lg bg-white p-6 shadow-sm" novalidate>
        @foreach ([
            'organizationName' => ['type' => 'text', 'autocomplete' => 'organization'],
            'name' => ['type' => 'text', 'autocomplete' => 'name'],
            'email' => ['type' => 'email', 'autocomplete' => 'email'],
            'password' => ['type' => 'password', 'autocomplete' => 'new-password'],
            'password_confirmation' => ['type' => 'password', 'autocomplete' => 'new-password'],
        ] as $field => $input)
            <div>
                <label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ __('auth.register.'.$field) }}</label>
                <input id="{{ $field }}" type="{{ $input['type'] }}" wire:model="{{ $field }}" autocomplete="{{ $input['autocomplete'] }}"
                    class="w-full rounded border border-slate-400 px-3 py-2 focus:border-blue-700 focus:outline-2 focus:outline-blue-700"
                    @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)
                    <p id="{{ $field }}-error" class="mt-1 text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <button type="submit" wire:loading.attr="disabled"
            class="w-full rounded bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800 disabled:opacity-60">
            {{ __('auth.register.submit') }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm">{{ __('auth.register.have_account') }}
        <a href="{{ route('login') }}" class="font-medium text-blue-800 underline">{{ __('auth.login.title') }}</a></p>
</div>
