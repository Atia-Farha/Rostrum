<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds composite indexes for the history page's paginated queries.
 *
 * The HistoryController queries debates with these patterns:
 *   1. user_id + created_at (default sort: newest first)
 *   2. user_id + mode + created_at (tab filter + sort)
 *   3. user_id + status + created_at (status filter + sort)
 *   4. user_id + adjudication.total_score (score sort via join)
 *
 * SQLite doesn't support partial indexes, so we create covering
 * composite indexes that serve multiple query patterns.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            // debates table - covers: user_id + created_at (default), user_id + mode + created_at, user_id + status + created_at
            DB::statement('CREATE INDEX "debates_user_id_created_at_index" ON "debates" ("user_id", "created_at")');
            DB::statement('CREATE INDEX "debates_user_id_mode_created_at_index" ON "debates" ("user_id", "mode", "created_at")');
            DB::statement('CREATE INDEX "debates_user_id_status_created_at_index" ON "debates" ("user_id", "status", "created_at")');

            // adjudications table - for ordering by total_score when joining
            DB::statement('CREATE INDEX "adjudications_debate_id_total_score_index" ON "adjudications" ("debate_id", "total_score")');

            // motions table - for search queries on text_en/text_bn
            // Note: SQLite FTS would be better for full-text search, but requires separate virtual table
            // This composite index helps with the join + basic LIKE patterns
            DB::statement('CREATE INDEX "motions_text_en_index" ON "motions" ("text_en")');
            DB::statement('CREATE INDEX "motions_text_bn_index" ON "motions" ("text_bn")');

        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function down(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement('DROP INDEX IF EXISTS "debates_user_id_created_at_index"');
            DB::statement('DROP INDEX IF EXISTS "debates_user_id_mode_created_at_index"');
            DB::statement('DROP INDEX IF EXISTS "debates_user_id_status_created_at_index"');
            DB::statement('DROP INDEX IF EXISTS "adjudications_debate_id_total_score_index"');
            DB::statement('DROP INDEX IF EXISTS "motions_text_en_index"');
            DB::statement('DROP INDEX IF EXISTS "motions_text_bn_index"');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};