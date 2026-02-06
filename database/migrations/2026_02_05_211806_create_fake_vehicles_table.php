<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fake_vehicles', function (Blueprint $table) {
            $table->increments('Vehicle_ID');
            $table->unsignedInteger('Carrier_ID');
            $table->string('Unit_Number', 32);
            $table->string('Plate', 20)->nullable();
            $table->string('VIN', 32)->nullable();
            $table->timestamps();

            $table->foreign('Carrier_ID')->references('Carrier_ID')->on('fake_carriers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fake_vehicles');
    }
};
