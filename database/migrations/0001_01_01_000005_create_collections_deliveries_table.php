<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id')->nullable();
            $table->string('plate')->nullable();
            $table->string('model')->nullable();
            $table->string('type'); // Collection or Delivery
            $table->string('source')->nullable();
            $table->string('date_won')->nullable();
            $table->string('scheduled_date')->nullable();
            $table->string('collection_date')->nullable();
            $table->string('driver')->nullable();
            $table->string('linked_plates')->nullable();
            $table->string('address')->nullable();
            $table->string('distance_note')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('status')->default('Pending');
            $table->integer('days_pending')->default(0);
            $table->text('notes')->nullable();
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections_deliveries');
    }
};
