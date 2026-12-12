<?php

use App\Modules\Tenancy\Exceptions\MissingTenantContext;
use App\Modules\Tenancy\TenantContext;

it('fails closed when no organization is set (AC-8)', function () {
    $context = new TenantContext;

    expect($context->has())->toBeFalse();
    expect(fn () => $context->id())->toThrow(MissingTenantContext::class);
});

it('returns the organization that was set and forgets it on clear', function () {
    $context = new TenantContext;
    $context->set(42);

    expect($context->has())->toBeTrue()
        ->and($context->id())->toBe(42);

    $context->clear();

    expect(fn () => $context->id())->toThrow(MissingTenantContext::class);
});
