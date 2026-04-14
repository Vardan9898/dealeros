<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_id_sequence', function (Blueprint $table) {
            $table->integer('next_val')->default(1);
        });
        DB::table('stock_id_sequence')->insert(['next_val' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_id_sequence');
    }
};
