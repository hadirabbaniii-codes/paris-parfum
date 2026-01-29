<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'product_name',
        'desc_product',
        'stock',
        'unit_price',
    ];

    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $incrementing = false; 
    protected $keyType = 'string'; 

}
