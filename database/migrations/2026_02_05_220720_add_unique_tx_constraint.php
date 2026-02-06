<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->unique(['ESC_ACCTID', 'ESC_TRANS_DATE_TIME', 'ESC_TRANSDEC'], 'uniq_esc_tx');
        });
    }

    public function down(): void
    {
        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->dropUnique('uniq_esc_tx');
        });
    }
};
