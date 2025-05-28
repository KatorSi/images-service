<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->uuid('category_id');
            $table->uuid('active_ingredient');
            $table->string('dosage');
            $table->uuid('manufacturer');
            $table->uuid('country');
            $table->uuid('primary_packing');
            $table->uuid('release_form');
            $table->boolean('is_prescription')->default(false);
            $table->bigInteger('created_at')
                ->default(new Expression('extract(epoch from now())::integer'));
            $table->bigInteger('updated_at')->nullable();
            $table->bigInteger('deleted_at')->nullable();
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
