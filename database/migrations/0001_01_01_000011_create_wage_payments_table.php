<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wage_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('date')->nullable();
            $table->string('period')->nullable();
            $table->string('method')->nullable();
            $table->text('notes')->nullable();
            $table->foreign('staff_id')->references('id')->on('staff')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wage_payments');
    }
};
