<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_shop', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('shop_id')->constrained('shops');
            $table->decimal('price', 8, 2)->default(0);
            $table->integer('quantity')->default(0);
            $table->boolean('availability')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_shop');
    }
};
