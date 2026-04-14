<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewings', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('date')->nullable();
            $table->string('time')->nullable();
            $table->string('lead_source')->nullable();
            $table->string('finance')->nullable();
            $table->string('delivery')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('Booked');
            $table->string('outcome')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('viewings');
    }
};
