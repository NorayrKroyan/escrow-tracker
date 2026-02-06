<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('escrow_account_types', function (Blueprint $table) {
            $table->tinyIncrements('ACCT_TYPEID');
            $table->string('ACCT_TYPE_NAME', 10);    // carrier, driver, trailer, truck
            $table->string('ACCT_TYPE_FLDNAME', 15); // Carrier_ID etc
            $table->unique('ACCT_TYPE_NAME');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_account_types');
    }
};
