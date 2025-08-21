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
        Schema::create('images', function (Blueprint $table) {
            $table->uuid()->primary();
            $table->string('name');
            $table->integer('type_id');
            $table->uuid('product_id');
            $table->string('path');
            $table->string('extension');
            $table->string('dimension');
            $table->integer('size');
            $table->bigInteger('created_at')->default(new Expression('extract(epoch from now())::bigint'));
            $table->bigInteger('updated_at')->nullable();

            $table->foreign('type_id')
                ->references('id')
                ->on('image_types')
                ->onUpdate('restrict')
                ->onDelete('restrict');
            $table->foreign('product_id')
                ->references('uuid')
                ->on('products')
                ->onUpdate('restrict')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
