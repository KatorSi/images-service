<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class() extends Migration
{
    /** @var string */
    private string $table = 'images_types';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $exists = DB::table($this->table)->where(['id' => 1])->exists();
        if ($exists) {
            return;
        }

        DB::table($this->table)->insert([
            [
                'id' => 1,
                'name' => 'original',
                'created_at' => time(),
            ],
            [
                'id' => 2,
                'name' => 'main',
                'created_at' => time(),
            ],
            [
                'id' => 3,
                'name' => 'additional',
                'created_at' => time(),
            ],
            [
                'id' => 4,
                'name' => 'opengraph',
                'created_at' => time(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table($this->table)->truncate();
    }
};
