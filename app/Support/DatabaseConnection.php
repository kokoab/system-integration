<?php

namespace App\Support;

use Illuminate\Database\DetectsLostConnections;
use PDOException;
use Throwable;

// Tells a database that can't be reached (MySQL stopped, or the connection dropped)
// apart from every other database error, which stays a normal 500.
final class DatabaseConnection
{
    use DetectsLostConnections;

    // MySQL client errors: 2002 can't connect, 2006 server has gone away.
    private const UNREACHABLE_CODES = ['2002', '2006'];

    public static function isUnavailable(Throwable $exception): bool
    {
        $pdoException = $exception instanceof PDOException ? $exception : $exception->getPrevious();

        if (! $pdoException instanceof PDOException) {
            return false;
        }

        $driverCode = (string) ($pdoException->errorInfo[1] ?? '');

        return in_array($driverCode, self::UNREACHABLE_CODES, true)
            || (new self)->causedByLostConnection($pdoException);
    }
}
