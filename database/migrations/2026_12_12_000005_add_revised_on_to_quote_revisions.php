<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each revision has its own date (spec 0003 R-4). The R0 revisions written so far take their
     * quote's date, which is what R0's date has always meant (plan 0003 R4).
     */
    public function up(): void
    {
        Schema::table('quote_revisions', function (Blueprint $table) {
            $table->date('revised_on')->nullable()->after('amount');
        });

        DB::table('quote_revisions')->update([
            'revised_on' => DB::raw('(select quoted_on from quotes where quotes.id = quote_revisions.quote_id)'),
        ]);

        Schema::table('quote_revisions', function (Blueprint $table) {
            $table->date('revised_on')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('quote_revisions', function (Blueprint $table) {
            $table->dropColumn('revised_on');
        });
    }
};
