<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every company shares this table. The `company_id` column is what keeps them apart: it is
     * filled in and filtered on by `App\Models\Concerns\BelongsToTenant`.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();

            // Two jobs at once: it indexes the column every tenant query filters on, and it is the
            // parent key of the composite foreign key of `products`, which is what keeps a product
            // from being filed under the category of another company.
            $table->unique(['company_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
