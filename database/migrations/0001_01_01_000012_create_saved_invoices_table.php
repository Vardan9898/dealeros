<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('invoice_number')->nullable();
            $table->decimal('sale_price', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->decimal('profit', 12, 2)->default(0);
            $table->decimal('investor_profit', 12, 2)->default(0);
            $table->decimal('investor_share_pct', 5, 2)->default(0);
            $table->string('investor_name')->nullable();
            $table->string('sale_date')->nullable();
            $table->longText('html')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_invoices');
    }
};
