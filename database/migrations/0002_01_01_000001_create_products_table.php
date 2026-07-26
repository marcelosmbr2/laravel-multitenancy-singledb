<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The SKU is unique per company, not across the whole table: two companies are free to sell
     * a product under the same reference.
     *
     * The category is reached by a composite foreign key. A plain `category_id` would only require
     * the category to exist *somewhere*, which would let a product be filed under the category of
     * another company — the classic hole of single-database tenancy. Referencing
     * `(company_id, id)` makes the database itself refuse it.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id');
            $table->string('sku');
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'sku']);

            $table->foreign(['company_id', 'category_id'])
                ->references(['company_id', 'id'])
                ->on('categories')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
