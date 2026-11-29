<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_hitungs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('mode', 20);
            $table->string('ekspresi', 150);
            $table->double('x0')->default(0);
            $table->double('xn')->default(5);
            $table->double('y0')->default(1);
            $table->integer('steps')->default(25);
            $table->string('hasil_utama', 150);
            $table->string('turunan_latex', 255)->nullable();
            $table->json('points')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_hitungs');
    }
};
