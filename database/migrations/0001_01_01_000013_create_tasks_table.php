<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('plate')->nullable();
            $table->string('title');
            $table->string('priority')->default('Normal');
            $table->string('due_date')->nullable();
            $table->string('status')->default('Open');
            $table->text('notes')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
