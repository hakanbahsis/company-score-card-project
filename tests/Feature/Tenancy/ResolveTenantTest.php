<?php

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

/*
| The web middleware group sets the organization context from the signed-in user (ResolveTenant).
| A probe route runs a scoped query inside a real request (review round 1, M-1; AC-8).
*/
beforeEach(function () {
    Route::middleware('web')->get('/__probe/users', fn () => User::query()->orderBy('id')->pluck('email'));
    Route::middleware('web')->get('/__probe/context', fn () => ['has' => app(TenantContext::class)->has()]);

    $this->orgA = Organization::factory()->create();
    $this->orgB = Organization::factory()->create();
    $this->userA = userIn($this->orgA, ['email' => 'a@kurum-a.test']);
    userIn($this->orgA, ['email' => 'a2@kurum-a.test']);
    userIn($this->orgB, ['email' => 'b@kurum-b.test']);
});

it('scopes queries in a request to the signed-in user\'s organization (AC-8)', function () {
    $this->actingAs($this->userA)->get('/__probe/users')
        ->assertOk()
        ->assertExactJson(['a@kurum-a.test', 'a2@kurum-a.test']);
});

it('leaves no organization context for a guest, even if one was left over (AC-8)', function () {
    app(TenantContext::class)->set($this->orgB);

    $this->get('/__probe/context')->assertOk()->assertExactJson(['has' => false]);
});
