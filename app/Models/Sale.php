<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'quantity',
        'customer_id',
        'total_price',
        'sale_group_id',
        'origin_municipality',
        'destination_municipality',
        'sale_type'
    ];

    public function product(){
        return $this->belongsTo(Product::class);
    }

    public function purchase(){
        return $this->belongsTo(Purchase::class);
    }
    
    public function customer(){
        return $this->belongsTo(Customer::class);
    }

    protected static function booted()
    {
        static::deleted(function ($sale) {
            \Cache::forget("product_stock_{$sale->product_id}");
        });
    }

    // ✅ NUEVO: Scope para ventas activas (no eliminadas)
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    // ✅ NUEVO: Scope para grupos activos
    public function scopeActiveGroups($query)
    {
        return $query->whereNotNull('sale_group_id')->whereNull('deleted_at');
    }

    public function scopeTransfers($query)
    {
        return $query->where('sale_type', 'transfer')
                    ->whereColumn('origin_municipality', '!=', 'destination_municipality');
    }

    public function scopeLocalSales($query)
    {
        return $query->where('sale_type', 'local')
                    ->orWhereColumn('origin_municipality', 'destination_municipality');
    }
}
