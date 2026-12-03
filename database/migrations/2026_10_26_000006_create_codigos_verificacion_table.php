<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Códigos OTP de la autenticación de dos factores.
        Schema::create('codigos_verificacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('codigo', 64);               // hash HMAC del código (nunca en texto plano)
            $table->timestamp('expira_en');             // ahora + 5 minutos
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->timestamps();

            $table->index(['usuario_id', 'expira_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codigos_verificacion');
    }
};