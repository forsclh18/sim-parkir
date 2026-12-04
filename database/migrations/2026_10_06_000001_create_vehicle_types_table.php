<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();               // Motor, Mobil, Truk/Bus
            $table->string('code', 5)->unique();                // prefix nomor tiket: M, C, T
            $table->string('fare_type', 10)->default('hourly'); // hourly | flat
            $table->unsignedInteger('base_fare')->default(0);   // tarif awal (jam pertama / flat)
            $table->unsignedInteger('hourly_fare')->default(0); // tarif jam berikutnya
            $table->unsignedInteger('max_daily_fare')->nullable();            // batas maksimal per 24 jam
            $table->unsignedSmallInteger('grace_period_minutes')->default(0); // gratis X menit pertama
            $table->unsignedInteger('lost_ticket_penalty')->default(0);       // denda tiket hilang
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_types');
    }
};
