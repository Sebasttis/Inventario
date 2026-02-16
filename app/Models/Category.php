<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name'];
      // Agrega esta relación
    public function products()
    {
        return $this->hasMany(Product::class);
    }

     // ✅ AGREGAR: Relación con compras (purchases)
    public function purchases()
    {
        return $this->hasMany(Purchase::class, 'category_id');
    }
}
