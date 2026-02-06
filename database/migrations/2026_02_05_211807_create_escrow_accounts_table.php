<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('escrow_accounts', function (Blueprint $table) {
            $table->increments('ESC_ACCTID');
            $table->unsignedTinyInteger('ACCT_TYPEID');
            $table->string('ACCT_NAME', 30)->nullable();
            $table->unsignedInteger('ACCT_OWNER_ID');

            $table->index(['ACCT_TYPEID', 'ACCT_OWNER_ID'], 'idx_type_owner');

            $table->foreign('ACCT_TYPEID')->references('ACCT_TYPEID')->on('escrow_account_types')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_accounts');
    }
};
