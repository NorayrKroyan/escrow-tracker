<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fake_carriers', function (Blueprint $table) {
            $table->increments('Carrier_ID');
            $table->string('Carrier_Name', 120);
            $table->string('MC_Number', 32)->nullable();
            $table->string('Phone', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fake_carriers');
    }
};
