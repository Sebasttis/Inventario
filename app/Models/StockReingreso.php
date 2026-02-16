<?php
// app/Models/StockReingreso.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockReingreso extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'quantity',
        'cost_price',
        'reason',
        'reference'
    ];

    protected $casts = [
        'cost_price' => 'decimal:2'
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }
}
