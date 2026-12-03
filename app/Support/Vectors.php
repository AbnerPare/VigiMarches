<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Whether the database can store and compare notice embeddings (PostgreSQL with pgvector).
 */
final class Vectors
{
    private static ?bool $available = null;

    public static function available(): bool
    {
        if (self::$available !== null) {
            return self::$available;
        }

        try {
            return self::$available = DB::getDriverName() === 'pgsql'
                && Schema::hasColumn('notices', 'embedding')
                && DB::selectOne("select 1 as present from pg_extension where extname = 'vector'") !== null;
        } catch (Throwable) {
            return self::$available = false;
        }
    }

    public static function forget(): void
    {
        self::$available = null;
    }
}
