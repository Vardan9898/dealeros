<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->string('stock_id')->primary();
            $table->string('plate');
            $table->string('model');
            $table->string('month')->nullable();
            $table->string('date_acquired')->nullable();
            $table->string('source')->nullable();
            $table->unsignedBigInteger('investor_id')->nullable();
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('recon_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->string('status')->default('In Stock');
            $table->text('notes')->nullable();
            $table->integer('days_in_stock')->default(0);
            // Sale fields
            $table->string('date_sold')->nullable();
            $table->decimal('sold_price', 12, 2)->nullable();
            $table->decimal('profit', 12, 2)->nullable();
            $table->string('platform')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('contact_info')->nullable();
            $table->string('warranty')->nullable();
            $table->string('invoice_number')->nullable();
            $table->string('autoguard')->nullable();
            $table->decimal('investor_share_pct', 5, 2)->nullable();
            $table->decimal('investor_profit', 12, 2)->nullable();
            $table->decimal('mp_profit', 12, 2)->nullable();
            // Listing fields
            $table->string('at_status')->default('none');
            $table->string('ig_status')->default('none');
            $table->decimal('at_price', 12, 2)->nullable();
            $table->integer('at_mileage')->nullable();
            $table->text('at_description')->nullable();
            // Extra fields from Excel
            $table->string('year')->nullable();
            $table->string('colour')->nullable();
            $table->string('fuel')->nullable();
            $table->string('transmission')->nullable();
            $table->string('mileage')->nullable();
            $table->boolean('website_listed')->default(false);
            $table->boolean('autotrader_listed')->default(false);
            $table->string('mot_expiry')->nullable();

            $table->foreign('investor_id')->references('id')->on('investors')->nullOnDelete();
            $table->index('plate');
            $table->index('status');
            $table->index('investor_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
