<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends BaseModel
{
    use HasFactory;

    /** @var string */
    protected $table = 'products';

}
