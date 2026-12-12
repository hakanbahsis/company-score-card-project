<?php

use App\Modules\Access\Livewire\Login;
use App\Modules\Tenancy\Models\Organization;
use Livewire\Livewire;

it('signs in with the right email and password and lands on the scorecard (AC-4)', function () {
    $user = userIn(Organization::factory()->create(), ['email' => 'ayse@kurum.test']);

    Livewire::test(Login::class)
        ->set('email', 'Ayse@Kurum.test')
        ->set('password', 'dogru-parola-123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('scorecard'));

    $this->assertAuthenticatedAs($user);
});

it('gives the same message for a wrong password and an unknown email (AC-4)', function () {
    userIn(Organization::factory()->create(), ['email' => 'ayse@kurum.test']);

    $wrongPassword = Livewire::test(Login::class)
        ->set('email', 'ayse@kurum.test')->set('password', 'yanlis-parola-1')
        ->call('login');
    $unknownEmail = Livewire::test(Login::class)
        ->set('email', 'kimse@kurum.test')->set('password', 'yanlis-parola-1')
        ->call('login');

    expect($wrongPassword->errors()->get('email'))
        ->toBe(['E-posta veya parola hatalı.'])
        ->toBe($unknownEmail->errors()->get('email'));
    $this->assertGuest();
});
