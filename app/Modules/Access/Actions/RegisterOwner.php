<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Actions\CreateOrganization;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;

/**
 * Creates an organization and its Owner as one unit (R-1): no user, no organization.
 */
final class RegisterOwner
{
    public function __construct(
        private readonly CreateOrganization $createOrganization,
        private readonly TenantContext $tenant,
        private readonly Transaction $transaction,
    ) {}

    public function handle(string $organizationName, string $name, string $email, string $password): User
    {
        return $this->transaction->run(function () use ($organizationName, $name, $email, $password): User {
            $organization = $this->createOrganization->handle($organizationName);
            $this->tenant->set($organization);

            $user = new User(['name' => trim($name), 'email' => $email, 'password' => $password]);
            $user->role = Role::Owner;
            $user->save();

            return $user;
        });
    }
}
