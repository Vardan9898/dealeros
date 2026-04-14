<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('plate')->nullable();
            $table->string('model')->nullable();
            $table->string('service_type')->nullable();
            $table->string('service_date')->nullable();
            $table->integer('mileage')->nullable();
            $table->integer('stamps')->nullable();
            $table->string('ref')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
