<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_number',
        'product_name', 
        'qty', 
        'unit_price',
        'has_spray', // Agar bisa simpan status botol spray
        'is_mix',
        'total',
        'payment_status',
        'snap_token',
        'payment_type'
    ];
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    
    
    protected $table = 'transaction';
    // 1. Tentukan Primary Key
    protected $primaryKey = 'transaction_number'; 

    // 2. MATIKAN AUTO INCREMENT (Wajib! Agar tidak diubah jadi 0)
    public $incrementing = false; 

    // 3. TENTUKAN TIPE DATA STRING (Wajib! Agar dianggap teks)
    protected $keyType = 'string';
}
