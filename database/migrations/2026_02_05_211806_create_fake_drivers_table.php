<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fake_drivers', function (Blueprint $table) {
            $table->increments('Driver_ID');
            $table->unsignedInteger('Carrier_ID');
            $table->string('First_Name', 60);
            $table->string('Last_Name', 60);
            $table->string('Phone', 32)->nullable();
            $table->timestamps();

            $table->foreign('Carrier_ID')->references('Carrier_ID')->on('fake_carriers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fake_drivers');
    }
};
