<?php

use App\Modules\Tenancy\Models\Organization;

it('sends a guest who opens the scorecard to the login page (AC-6)', function () {
    $this->get('/karne')->assertRedirect('/giris');
    $this->get('/')->assertRedirect('/karne');
});

it('signs the user out and then refuses the scorecard (AC-6)', function () {
    $user = userIn(Organization::factory()->create());

    $this->actingAs($user)->post('/cikis')->assertRedirect('/giris');

    $this->assertGuest();
    $this->get('/karne')->assertRedirect('/giris');
});

it('sends a signed-in user away from the register and login pages to the scorecard (AC-6)', function () {
    $user = userIn(Organization::factory()->create());

    $this->actingAs($user)->get('/kayit')->assertRedirect('/karne');
    $this->actingAs($user)->get('/giris')->assertRedirect('/karne');
});

it('ends the session after 120 minutes of inactivity (R-4)', function () {
    expect(config('session.lifetime'))->toBe(120);
});
