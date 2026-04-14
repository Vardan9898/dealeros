<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('plate')->nullable();
            $table->string('date')->nullable();
            $table->string('month')->nullable();
            $table->string('category')->nullable();
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('paid_by')->nullable();
            $table->text('notes')->nullable();
            $table->string('direction')->default('out'); // 'in' or 'out'
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->index('stock_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
