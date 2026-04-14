<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('plate')->nullable();
            $table->string('fine_type')->nullable();
            $table->string('date_issued')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('due_date')->nullable();
            $table->string('reference')->nullable();
            $table->string('status')->default('Unpaid');
            $table->text('notes')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
