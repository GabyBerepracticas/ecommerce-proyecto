<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('vendedor_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('usuarios')->restrictOnDelete();
            $table->date('fecha');
            $table->decimal('total', 10, 2);

            // Ticket (boucher) del pago: ruta relativa dentro del disco PRIVADO "tickets"
            $table->string('ticket')->nullable();

            // Validación de la venta por un gerente
            $table->enum('estado', ['pendiente', 'validada'])->default('pendiente');
            $table->foreignId('validada_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('validada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};