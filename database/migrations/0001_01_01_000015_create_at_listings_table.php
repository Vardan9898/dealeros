<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('at_listings', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id');
            $table->string('status')->default('draft');
            $table->decimal('price', 12, 2)->nullable();
            $table->integer('mileage')->nullable();
            $table->text('description')->nullable();
            $table->text('spec_items')->nullable(); // JSON
            $table->string('step')->default('details');
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('at_listings');
    }
};
