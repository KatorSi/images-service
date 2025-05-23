<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends BaseModel
{

    /** @var string */
    protected $table = 'products';

    /** @var array */
    protected $guarded = [];

}
