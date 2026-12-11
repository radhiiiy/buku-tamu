<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Booking kunjungan (self-service) + kolom booking_id pada notifikasi. Aman dijalankan ulang. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->id();
                $table->string('guest_name');
                $table->string('guest_phone', 30);
                $table->string('guest_company')->nullable();
                $table->string('purpose');
                $table->foreignId('host_id')->constrained('hosts');
                $table->text('notes')->nullable();
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->string('status')->default('menunggu'); // menunggu|terkonfirmasi|hadir|ditolak|dibatalkan
                $table->timestamp('confirmed_at')->nullable();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('consented_at')->nullable();
                $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'starts_at']);
                $table->index(['host_id', 'starts_at']);
            });
        }

        if (! Schema::hasColumn('app_notifications', 'booking_id')) {
            Schema::table('app_notifications', function (Blueprint $table) {
                $table->foreignId('booking_id')->nullable()->constrained('bookings')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('app_notifications', 'booking_id')) {
            Schema::table('app_notifications', function (Blueprint $table) {
                $table->dropConstrainedForeignId('booking_id');
            });
        }
        Schema::dropIfExists('bookings');
    }
};
