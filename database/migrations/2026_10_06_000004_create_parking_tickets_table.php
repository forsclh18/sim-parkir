<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();

            $table->foreignId('vehicle_type_id')->constrained('vehicle_types')->restrictOnDelete();
            $table->foreignId('parking_area_id')->constrained('parking_areas')->restrictOnDelete();

            $table->string('license_plate', 15)->index();
            $table->dateTime('entry_time')->index();
            $table->dateTime('exit_time')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable(); // diisi saat keluar

            // Biaya & pembayaran
            $table->unsignedInteger('total_amount')->default(0);   // total yang harus dibayar (termasuk denda)
            $table->unsignedInteger('penalty_amount')->default(0); // denda tiket hilang
            $table->unsignedInteger('amount_paid')->nullable();
            $table->unsignedInteger('change_amount')->nullable();

            $table->string('status', 15)->default('active')->index(); // active|completed|lost|cancelled

            // Petugas
            $table->foreignId('user_id_entry')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_id_exit')->nullable()->constrained('users')->nullOnDelete();

            // Pembatalan / koreksi (khusus Super Admin)
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            // Index untuk laporan & dashboard
            $table->index(['status', 'entry_time']);
            $table->index('exit_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_tickets');
    }
};
