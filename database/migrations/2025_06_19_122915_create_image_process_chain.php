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
        Schema::create('images_process_chain', function (Blueprint $table) {
            $table->comment('Таблица данных о цепочке заданий на обработку изображения');
            $table->uuid('id')->primary()->comment('Идентификатор цепочки');
            $table->string('current_step')->comment('Текущие задание');
            $table->json('step_data')->comment('Данные текущего задания')->nullable();
            $table->string('status')->comment('Статус выполнения цепочки заданий');
            $table->text('error')->comment('Сообщение об ошибке выполнения цепочки')->nullable();
            $table->bigInteger('created_at')
                ->default(new Expression('extract(epoch from now())::integer'))
                ->comment('Дата создания');
            $table->bigInteger('updated_at')->comment('Дата последнего обновления')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_process_chain');
    }
};
