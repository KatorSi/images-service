<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->integer('type_id');
            $table->uuid('product_id');
            $table->string('path');
            $table->string('extension');
            $table->string('dimension');
            $table->integer('size');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at')->nullable();
            $table->bigInteger('deleted_at')->nullable();

            $table->foreign('type_id')
                ->references('id')
                ->on('image_types')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onUpdate('cascade')
                ->onDelete('cascade');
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
