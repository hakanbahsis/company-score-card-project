<?php

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Models\Organization;

final class CreateOrganization
{
    public function handle(string $name): Organization
    {
        $organization = new Organization(['name' => trim($name)]);
        $organization->save();

        return $organization;
    }
}
