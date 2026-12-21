<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buku pencatatan dokumen masuk dan keluar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 10); // masuk|keluar
            $table->string('type');
            $table->string('number')->nullable();
            $table->string('subject');
            $table->string('sender');
            $table->string('recipient');
            $table->foreignId('host_id')->nullable()->constrained('hosts')->nullOnDelete();
            $table->string('courier')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('logged_at');
            $table->string('status', 20); // diterima|diserahkan|diproses|terkirim
            $table->timestamp('completed_at')->nullable();
            $table->string('completed_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['direction', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
