<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceivingNotes extends Model
{
    use HasFactory;

    protected $table = 'receiving_notes';

    protected $fillable = [
        'receiver',
        'input_date',
        'product_id',
        'quantity',
        'description',
        'references',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
