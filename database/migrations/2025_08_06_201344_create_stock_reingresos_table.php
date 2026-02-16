<?php
// database/migrations/xxxx_create_stock_reingresos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStockReingresosTable extends Migration
{
    public function up()
    {
        Schema::create('stock_reingresos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->onDelete('cascade');
            $table->integer('quantity')->comment('Cantidad reingresada');
            $table->decimal('cost_price', 15, 2)->nullable()->comment('Precio de costo del reingreso');
            $table->text('reason')->nullable()->comment('Motivo del reingreso');
            $table->string('reference')->nullable()->comment('Referencia del reingreso');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('stock_reingresos');
    }
}
