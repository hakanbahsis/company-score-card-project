<?php

use App\Modules\Access\Livewire\Login;
use App\Modules\Tenancy\Models\Organization;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function attemptLogin(string $password, string $email = 'ayse@kurum.test'): Testable
{
    return Livewire::test(Login::class)
        ->set('email', $email)
        ->set('password', $password)
        ->call('login');
}

it('allows 5 failed attempts, refuses the 6th even with the right password, and allows it again after 60 seconds (AC-5)', function () {
    $user = userIn(Organization::factory()->create(), ['email' => 'ayse@kurum.test']);
    $this->freezeTime();

    foreach (range(1, 5) as $attempt) {
        expect(attemptLogin('yanlis-parola-1')->errors()->get('email'))
            ->toBe(['E-posta veya parola hatalı.']);
    }

    attemptLogin('dogru-parola-123')
        ->assertHasErrors(['email'])
        ->assertSee('Çok fazla giriş denemesi. Lütfen 60 saniye sonra tekrar deneyin.');
    $this->assertGuest();

    $this->travel(59)->seconds();
    attemptLogin('dogru-parola-123')->assertHasErrors(['email']);
    $this->assertGuest();

    $this->travel(1)->seconds();
    attemptLogin('dogru-parola-123')->assertHasNoErrors()->assertRedirect(route('scorecard'));
    $this->assertAuthenticatedAs($user);
});

it('counts attempts per email whatever its letter case (AC-5; VERIFY round 1, L-2)', function () {
    userIn(Organization::factory()->create(), ['email' => 'ayse@kurum.test']);
    $this->freezeTime();

    foreach (['Ayse@Kurum.test', 'AYSE@KURUM.TEST', 'Ayse@kurum.TEST', 'aYsE@kUrUm.TeSt', 'ayse@KURUM.test'] as $variant) {
        attemptLogin('yanlis-parola-1', $variant)->assertHasErrors(['email']);
    }

    attemptLogin('dogru-parola-123')
        ->assertSee('Çok fazla giriş denemesi. Lütfen 60 saniye sonra tekrar deneyin.');
    $this->assertGuest();
});
