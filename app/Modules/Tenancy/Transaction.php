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
        // Laravel passes the connection to the callback; wrapping it passes nothing (review round 2, L-1).
        return $this->db->connection()->transaction(fn () => $callback());
    }

    /**
     * Whether the caller already runs inside a transaction — for work that must never be written on
     * its own (plan 0003 A-1). It hands out no connection.
     */
    public function isOpen(): bool
    {
        return $this->db->connection()->transactionLevel() > 0;
    }
}
