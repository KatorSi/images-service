<?php

namespace App\Models;

class ImageTypes extends BaseModel
{
    /** Таблица в БД */
    protected $table = 'image_types';

    /** @var array<int, string> */
    public $guarded = [];
}
