<?php

use App\Modules\Access\Livewire\Login;
use App\Modules\Access\Livewire\Register;
use Livewire\Livewire;

dataset('forms', [
    'register' => ['/kayit', Register::class, 'register', ['organizationName', 'name', 'email', 'password', 'password_confirmation']],
    'login' => ['/giris', Login::class, 'login', ['email', 'password']],
]);

it('labels every field and disables the button while submitting (AC-10)', function (string $url, string $component, string $action, array $fields) {
    $html = $this->get($url)->assertOk()->getContent();

    foreach ($fields as $field) {
        expect($html)->toContain('<label for="'.$field.'"')
            ->toContain('id="'.$field.'"');
    }
    expect($html)->toContain('type="submit" wire:loading.attr="disabled"');
})->with('forms');

it('ties each error message to its field (AC-10)', function (string $url, string $component, string $action, array $fields) {
    $html = Livewire::test($component)->call($action)->html();

    foreach (['email', 'password'] as $field) {
        expect($html)->toContain('aria-describedby="'.$field.'-error"')
            ->toContain('id="'.$field.'-error"')
            ->toContain('aria-invalid="true"');
    }
})->with('forms');
