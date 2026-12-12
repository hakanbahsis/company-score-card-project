<?php

namespace App\Modules\Tenancy;

use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * The one allowed way for modules outside Tenancy to run work in a database transaction
 * (docs/architecture.md, Communication rules). It hands out no connection, so no raw query can
 * bypass the organization scope (Forbidden dependencies 3).
 */
final class Transaction
{
    public function __construct(private readonly DatabaseManager $db) {}

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Closure $callback): mixed
    {
        return $this->db->connection()->transaction($callback);
    }
}
