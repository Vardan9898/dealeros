<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig_posts', function (Blueprint $table) {
            $table->id();
            $table->string('stock_id');
            $table->string('post_type')->default('carousel');
            $table->text('caption')->nullable();
            $table->string('hashtags')->nullable();
            $table->string('schedule_date')->nullable();
            $table->string('status')->default('draft');
            $table->text('photo_ids')->nullable(); // JSON
            $table->foreign('stock_id')->references('stock_id')->on('vehicles')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig_posts');
    }
};
