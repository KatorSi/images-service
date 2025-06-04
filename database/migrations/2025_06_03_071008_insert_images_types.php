<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class() extends Migration
{
    /** @var string */
    private string $table = 'image_types';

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
            ],
            [
                'id' => 2,
                'name' => 'main',
            ],
            [
                'id' => 3,
                'name' => 'additional',
            ],
            [
                'id' => 4,
                'name' => 'opengraph',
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
