<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
    'batch_number', 'product', 'category_id', 'supplier_id', 
    'cost_price', 'quantity', 'expiry_date', 'image', 'notes',
    'serie', 'riesgo', 'vida_util', 'registro_sanitario', 
    'presentacion_comercial', 'forma_farmaceutica', 
    'concentracion', 'unidad_medida', 'marca'
];

    protected $casts = [
        'expiry_date' => 'date'
    ];



    public function getVidaUtilCalculadaAttribute()
{
    if (!$this->expiry_date) {
        return 'No definida';
    }
    
    $fechaActual = now();
    $fechaVencimiento = $this->expiry_date;
    
    // Si ya está vencido
    if ($fechaVencimiento->isPast()) {
        $diasVencido = $fechaActual->diffInDays($fechaVencimiento);
        return "Vencido hace {$diasVencido} días";
    }
    
    $diasRestantes = $fechaActual->diffInDays($fechaVencimiento);
    $mesesRestantes = $fechaActual->diffInMonths($fechaVencimiento);
    $añosRestantes = $fechaActual->diffInYears($fechaVencimiento);
    
    // Menos de 3 meses (90 días)
    if ($diasRestantes < 90) {
        return "{$diasRestantes} días";
    }
    
    // Menos de 1 año
    if ($mesesRestantes < 12) {
        return "{$mesesRestantes} meses";
    }
    
    // Más de 1 año
    $añosCompletos = floor($mesesRestantes / 12);
    $mesesRestantesDelAño = $mesesRestantes % 12;
    
    if ($mesesRestantesDelAño == 0) {
        return $añosCompletos == 1 ? "1 año" : "{$añosCompletos} años";
    } else {
        $textoAños = $añosCompletos == 1 ? "1 año" : "{$añosCompletos} años";
        $textoMeses = $mesesRestantesDelAño == 1 ? "1 mes" : "{$mesesRestantesDelAño} meses";
        return "{$textoAños} con {$textoMeses}";
    }
}

public function getVidaUtilOriginalAttribute()
{
    if (!$this->expiry_date || !$this->created_at) {
        return 'No definida';
    }
    
    $fechaCreacion = $this->created_at;
    $fechaVencimiento = $this->expiry_date;
    
    $diasTotales = $fechaCreacion->diffInDays($fechaVencimiento);
    $mesesTotales = $fechaCreacion->diffInMonths($fechaVencimiento);
    $añosTotales = $fechaCreacion->diffInYears($fechaVencimiento);
    
    // Menos de 3 meses
    if ($diasTotales < 90) {
        return "{$diasTotales} días";
    }
    
    // Menos de 1 año
    if ($mesesTotales < 12) {
        return "{$mesesTotales} meses";
    }
    
    // Más de 1 año
    $añosCompletos = floor($mesesTotales / 12);
    $mesesRestantesDelAño = $mesesTotales % 12;
    
    if ($mesesRestantesDelAño == 0) {
        return $añosCompletos == 1 ? "1 año" : "{$añosCompletos} años";
    } else {
        $textoAños = $añosCompletos == 1 ? "1 año" : "{$añosCompletos} años";
        $textoMeses = $mesesRestantesDelAño == 1 ? "1 mes" : "{$mesesRestantesDelAño} meses";
        return "{$textoAños} con {$textoMeses}";
    }
}

    // Generar número de lote automáticamente
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($purchase) {
            if (empty($purchase->batch_number)) {
                $purchase->batch_number = self::generateBatchNumber();
            }
        });
    }

    public static function generateBatchNumber()
    {
        $prefix = 'LOTE-' . date('Y');
        $lastBatch = self::where('batch_number', 'like', $prefix . '%')
                        ->latest('id')
                        ->first();
        
        if ($lastBatch) {
            $lastNumber = intval(substr($lastBatch->batch_number, -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }
        
        return $prefix . '-' . $newNumber;
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
        // Agregar esta relación
    public function stockReingresos()
    {
        return $this->hasMany(StockReingreso::class);
    }

    // Verificar si el lote está próximo a vencer (30 días)
    public function isNearExpiry()
    {
        return $this->expiry_date && $this->expiry_date->diffInDays(now()) <= 30;
    }

    // Verificar si el lote está vencido
    public function isExpired()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    // Obtener stock disponible del lote
 public function getAvailableStockAttribute()
{
    $sold = $this->products()->withTrashed()->get()->sum(function($product) {
        return $product->sales()->sum('quantity');
    });
    
    // Sumar reingresos
    $reingresos = $this->stockReingresos()->sum('quantity');
    
    return $this->quantity + $reingresos - $sold;
}
// Agregar nuevo accessor para obtener la cantidad total (original + reingresos)
public function getTotalQuantityAttribute()
{
    $reingresos = $this->stockReingresos()->sum('quantity');
    return $this->quantity + $reingresos;
}

// Agregar accessor para obtener total de reingresos
public function getTotalReingresosAttribute()
{
    return $this->stockReingresos()->sum('quantity');
}

    // Scope para filtrar por estado de vencimiento
    public function scopeNearExpiry($query, $days = 30)
    {
        return $query->where('expiry_date', '<=', now()->addDays($days))
                    ->where('expiry_date', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', now());
    }
}