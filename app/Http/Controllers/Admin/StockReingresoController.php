<?php
// app/Http/Controllers/Admin/StockReingresoController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\StockReingreso;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class StockReingresoController extends Controller
{
    public function index(Request $request)
    {
        $title = 'stock reingresos';
        
        if ($request->ajax()) {
            $reingresos = StockReingreso::with(['purchase.category', 'purchase.supplier'])
                ->latest()
                ->get();
            
            return DataTables::of($reingresos)
                ->addColumn('batch_number', function($reingreso) {
                    return $reingreso->purchase->batch_number ?? 'N/A';
                })
                ->addColumn('product', function($reingreso) {
                    $image = '';
                    if(!empty($reingreso->purchase->image)){
                        $image = '<span class="avatar avatar-sm mr-2">
                            <img class="avatar-img rounded" src="'.asset("storage/purchases/".$reingreso->purchase->image).'" alt="product">
                        </span>';
                    }
                    return '<div class="d-flex align-items-center">' . $image . ($reingreso->purchase->product ?? 'N/A') . '</div>';
                })
                ->addColumn('category', function($reingreso) {
                    return $reingreso->purchase->category ? 
                        '<span class="badge badge-info">' . $reingreso->purchase->category->name . '</span>' : 
                        '<span class="text-muted">N/A</span>';
                })
                ->addColumn('quantity', function($reingreso) {
                    return '<span class="badge badge-success">+' . $reingreso->quantity . '</span>';
                })
                ->addColumn('cost_price', function($reingreso) {
                    return $reingreso->cost_price ? 
                        '<span class="font-weight-bold">' . settings('app_currency','$') . ' ' . number_format($reingreso->cost_price, 2) . '</span>' :
                        '<span class="text-muted">N/A</span>';
                })
                ->addColumn('reason', function($reingreso) {
                    return $reingreso->reason ? 
                        '<span class="text-info">' . $reingreso->reason . '</span>' : 
                        '<span class="text-muted">Sin motivo</span>';
                })
                ->addColumn('date', function($reingreso) {
                    return $reingreso->created_at->format('d M, Y H:i');
                })
                ->addColumn('action', function($reingreso) {
                    $deleteBtn = auth()->user()->hasPermissionTo('destroy-purchase') ?
                        '<button class="btn btn-danger btn-sm delete-reingreso" 
                                data-id="'.$reingreso->id.'"
                                data-route="'.route('stock-reingresos.destroy', $reingreso->id).'"
                                title="Eliminar reingreso">
                            <i class="fas fa-trash"></i>
                        </button>' : '';
                    
                    return $deleteBtn;
                })
                ->rawColumns(['product', 'category', 'quantity', 'cost_price', 'reason', 'action'])
                ->make(true);
        }
        
        return view('admin.stock-reingresos.index', compact('title'));
    }

    public function create()
    {
        $title = 'reingreso de stock';
        
        // Obtener productos que tienen compras
        $purchases = Purchase::with(['category', 'supplier'])
            ->whereHas('products')
            ->orderBy('product')
            ->get();
        
        return view('admin.stock-reingresos.create', compact('title', 'purchases'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'purchase_id' => 'required|exists:purchases,id',
            'quantity' => 'required|integer|min:1',
            'cost_price' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
            'reference' => 'nullable|string|max:100'
        ]);

        $purchase = Purchase::findOrFail($request->purchase_id);

        StockReingreso::create([
            'purchase_id' => $request->purchase_id,
            'quantity' => $request->quantity,
            'cost_price' => $request->cost_price,
            'reason' => $request->reason,
            'reference' => $request->reference
        ]);

        $notification = notify("Reingreso de {$request->quantity} unidades registrado para {$purchase->product}");
        
        return redirect()->route('stock-reingresos.index')->with($notification);
    }

    public function destroy(StockReingreso $stockReingreso)
    {
        try {
            $product = $stockReingreso->purchase->product;
            $quantity = $stockReingreso->quantity;
            
            $stockReingreso->delete();
            
            return response()->json([
                'success' => true,
                'message' => "Reingreso de {$quantity} unidades eliminado de {$product}"
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el reingreso: ' . $e->getMessage()
            ], 500);
        }
    }

    // API para obtener información del producto
    public function getProductInfo($purchaseId)
    {
        $purchase = Purchase::with(['category', 'supplier', 'products.sales', 'stockReingresos'])
            ->findOrFail($purchaseId);

        $sold = $purchase->products->sum(function($product) {
            return $product->sales->sum('quantity');
        });

        $reingresos = $purchase->stockReingresos->sum('quantity');
        $available = $purchase->quantity + $reingresos - $sold;

        return response()->json([
            'success' => true,
            'data' => [
                'batch_number' => $purchase->batch_number,
                'product' => $purchase->product,
                'category' => $purchase->category->name ?? 'N/A',
                'supplier' => $purchase->supplier->name ?? 'N/A',
                'original_quantity' => $purchase->quantity,
                'sold_quantity' => $sold,
                'reingresos_quantity' => $reingresos,
                'available_quantity' => $available,
                'cost_price' => $purchase->cost_price,
                'expiry_date' => $purchase->expiry_date ? $purchase->expiry_date->format('Y-m-d') : null
            ]
        ]);
    }
}
