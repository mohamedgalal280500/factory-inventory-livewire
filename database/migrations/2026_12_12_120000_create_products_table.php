<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type', 20);
            $table->string('unit', 10);
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['archived_at', 'type', 'name']);
        });

        // Last line of defence: the actions check this first and give a friendly message.
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_reserved_within_stock CHECK (quantity_reserved <= quantity_on_hand)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
