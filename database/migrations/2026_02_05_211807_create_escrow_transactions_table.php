<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('escrow_transactions', function (Blueprint $table) {
            $table->increments('ESC_TRANSID');
            $table->dateTime('ESC_TRANS_DATE_TIME')->useCurrent();
            $table->unsignedInteger('ESC_ACCTID');
            $table->unsignedTinyInteger('ACCT_TYPEID');
            $table->unsignedInteger('ACCT_OWNER_ID');
            $table->string('ESC_TRANSDEC', 40);
            $table->decimal('ESC_TRANSCREDIT', 12, 2)->default(0);
            $table->decimal('ESC_TRANSDEBIT', 12, 2)->default(0);

            $table->index(['ESC_ACCTID', 'ESC_TRANS_DATE_TIME'], 'idx_acct_date');
            $table->index(['ACCT_TYPEID', 'ACCT_OWNER_ID', 'ESC_TRANS_DATE_TIME'], 'idx_type_owner_date');

            $table->foreign('ESC_ACCTID')->references('ESC_ACCTID')->on('escrow_accounts')->cascadeOnDelete();
            $table->foreign('ACCT_TYPEID')->references('ACCT_TYPEID')->on('escrow_account_types')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_transactions');
    }
};
