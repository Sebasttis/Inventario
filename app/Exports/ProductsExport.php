<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ProductsExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $municipality;
    protected $search;

    public function __construct($municipality = 'all', $search = null)
    {
        $this->municipality = $municipality;
        $this->search = $search;
    }

    /**
     * Query optimizada para grandes volúmenes de datos
     */
    public function query()
    {
        $query = Product::query()
            ->with(['purchase.category', 'sales', 'inventoryAdjustments'])
            ->whereHas('purchase');
        
        // Filtrar por municipio
        if ($this->municipality !== 'all') {
            $query->where('municipality', $this->municipality);
        }
        
        // Aplicar búsqueda si existe
        if (!empty($this->search)) {
            $query->where(function($q) {
                $q->whereHas('purchase', function($subQ) {
                    $subQ->where('product', 'LIKE', "%{$this->search}%")
                        ->orWhere('marca', 'LIKE', "%{$this->search}%")
                        ->orWhere('batch_number', 'LIKE', "%{$this->search}%")
                        ->orWhere('serie', 'LIKE', "%{$this->search}%")
                        ->orWhere('registro_sanitario', 'LIKE', "%{$this->search}%");
                })
                ->orWhereHas('purchase.category', function($subQ) {
                    $subQ->where('name', 'LIKE', "%{$this->search}%");
                })
                ->orWhere('municipality', 'LIKE', "%{$this->search}%");
            });
        }
        
        return $query->latest();
    }

    /**
     * Encabezados del Excel
     */
    public function headings(): array
    {
        return [
            'Lote',
            'Producto',
            'Marca',
            'Municipio',
            'Categoría',
            'Fecha Vencimiento',
            'Serie',
            'Riesgo',
            'Vida Útil',
            'Registro Sanitario',
            'Presentación',
            'Forma Farmacéutica',
            'Concentración',
            'Unidad Medida',
            'Precio',
            'Cantidad Disponible',
            'Descuento'
        ];
    }

    /**
     * Mapeo de datos por fila
     */
    public function map($product): array
    {
        // Calcular cantidad disponible
        $already_sold = $product->sales->sum('quantity');
        $transferred_in = $product->inventoryAdjustments()
            ->where('type', 'transfer_in')
            ->sum('quantity');
        
        $reingresos = \App\Models\StockReingreso::where('purchase_id', $product->purchase_id)->sum('quantity');
        
        // Determinar si es producto original
        $isOriginalInThisMunicipality = true;
        
        if ($transferred_in > 0) {
            $otherMunicipalityProducts = Product::where('purchase_id', $product->purchase_id)
                ->where('municipality', '!=', $product->municipality)
                ->get();
            
            if ($otherMunicipalityProducts->count() > 0) {
                $firstSaleThisMunicipality = \App\Models\Sale::where('product_id', $product->id)
                    ->orderBy('created_at', 'asc')
                    ->first();
                
                foreach ($otherMunicipalityProducts as $otherProduct) {
                    $firstSaleOtherMunicipality = \App\Models\Sale::where('product_id', $otherProduct->id)
                        ->orderBy('created_at', 'asc')
                        ->first();
                    
                    if ($firstSaleOtherMunicipality && 
                        (!$firstSaleThisMunicipality || 
                         $firstSaleOtherMunicipality->created_at < $firstSaleThisMunicipality->created_at)) {
                        $isOriginalInThisMunicipality = false;
                        break;
                    }
                }
            }
        }
        
        if ($isOriginalInThisMunicipality) {
            $base_quantity = $product->purchase->quantity ?? 0;
            $available = $base_quantity + $reingresos + $transferred_in - $already_sold;
        } else {
            $available = $transferred_in - $already_sold;
        }
        
        return [
            $product->purchase->batch_number ?? 'N/A',
            $product->purchase->product ?? 'N/A',
            $product->purchase->marca ?? 'N/A',
            ucfirst($product->municipality),
            $product->purchase->category->name ?? 'N/A',
            $product->purchase->expiry_date ? date('d/m/Y', strtotime($product->purchase->expiry_date)) : 'N/A',
            $product->purchase->serie ?? 'N/A',
            $product->purchase->riesgo ?? 'N/A',
            $product->purchase->vida_util ?? 'N/A',
            $product->purchase->registro_sanitario ?? 'N/A',
            $product->purchase->presentacion_comercial ?? 'N/A',
            $product->purchase->forma_farmaceutica ?? 'N/A',
            $product->purchase->concentracion ?? 'N/A',
            $product->purchase->unidad_medida ?? 'N/A',
            '$' . number_format($product->price, 2),
            $available,
            $product->discount ? $product->discount . '%' : '0%'
        ];
    }

    /**
     * Estilos del Excel
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '007BFF']
                ]
            ],
        ];
    }
}
