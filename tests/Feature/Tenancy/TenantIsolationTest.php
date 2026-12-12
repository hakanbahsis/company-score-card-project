<?php

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Exceptions\MissingTenantContext;
use App\Modules\Tenancy\Exceptions\OrganizationMismatch;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;

beforeEach(function () {
    $this->orgA = Organization::factory()->create(['name' => 'Kurum A']);
    $this->orgB = Organization::factory()->create(['name' => 'Kurum B']);
    $this->userA = userIn($this->orgA, ['email' => 'a@kurum-a.test']);
    $this->userB = userIn($this->orgB, ['email' => 'b@kurum-b.test']);
});

it('shows a user only their own organization on the scorecard (AC-8)', function () {
    $this->actingAs($this->userA)->get('/karne')
        ->assertOk()
        ->assertSee('Kurum A')
        ->assertDontSee('Kurum B');
});

it('never returns another organization\'s users within an organization context (AC-8)', function () {
    app(TenantContext::class)->set($this->orgA);

    expect(User::query()->pluck('email')->all())->toBe(['a@kurum-a.test'])
        ->and(User::query()->find($this->userB->id))->toBeNull();
});

it('fails instead of returning every organization\'s users when no context is set (AC-8)', function () {
    app(TenantContext::class)->clear();

    expect(fn () => User::query()->get())->toThrow(MissingTenantContext::class);
});

it('refuses to write a record into another organization', function () {
    app(TenantContext::class)->set($this->orgA);

    $user = new User(['name' => 'X', 'email' => 'x@kurum-b.test', 'password' => 'cok-gizli-parola']);
    $user->setAttribute('organization_id', $this->orgB->id);

    expect(fn () => $user->save())->toThrow(OrganizationMismatch::class);
});
