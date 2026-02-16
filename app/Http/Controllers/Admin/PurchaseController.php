<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Purchase;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use QCod\AppSettings\Setting\AppSettings;

class PurchaseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
{
    $title = 'purchases';
    if($request->ajax()){
        $query = Purchase::with(['category', 'supplier']);
        
        // Aplicar filtros
        $filter = $request->get('filter', 'all');
        switch($filter) {
            case 'active':
                $query->where('expiry_date', '>', now()->addDays(30));
                break;
            case 'near-expiry':
                $query->nearExpiry(30);
                break;
            case 'expired':
                $query->expired();
                break;
            case 'alto-riesgo':
                $query->where('riesgo', 'Alto');
                break;
            case 'medio-riesgo':
                $query->where('riesgo', 'Medio');
                break;
            case 'bajo-riesgo':
                $query->where('riesgo', 'Bajo');
                break;
        }
        
        $purchases = $query->orderBy('expiry_date', 'asc')->get();
        
        return DataTables::of($purchases)
            ->addColumn('batch_number', function($purchase){
                $badge = '';
                $badgeClass = 'badge-active';
                
                // Nueva semaforización basada en meses
                $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
                
                if ($daysToExpiry < 0) {
                    // Caducado (ROJO)
                    $badge = '<span class="badge badge-danger ml-1">Caducado</span>';
                    $badgeClass = 'text-danger';
                } elseif ($daysToExpiry <= 90) {
                    // Menos de 3 meses (ROJO)
                    $badge = '<span class="badge badge-danger ml-1">Menos de 3 meses</span>';
                    $badgeClass = 'text-danger';
                } elseif ($daysToExpiry <= 180) {
                    // Menos de 6 meses (NARANJA)
                    $badge = '<span class="badge" style="background-color: #fd7e14; color: white;" class="ml-1">Menos de 6 meses</span>';
                    $badgeClass = 'text-warning';
                } elseif ($daysToExpiry <= 365) {
                    // De 6 a 12 meses (AMARILLO)
                    $badge = '<span class="badge badge-warning ml-1">6-12 meses</span>';
                    $badgeClass = 'text-warning';
                } else {
                    // Más de 12 meses (VERDE)
                    $badge = '<span class="badge badge-success ml-1">Más de 12 meses</span>';
                    $badgeClass = 'text-success';
                }
                
                return '<span class="batch-number ' . $badgeClass . '" data-toggle="tooltip" title="Click para ver detalles" style="cursor: pointer;">' 
                       . $purchase->batch_number . '</span>' . $badge;
            })
            ->addColumn('product', function($purchase){
                $image = '';
                if(!empty($purchase->image)){
                    $image = '<span class="avatar avatar-sm mr-2">
                        <img class="avatar-img rounded" src="'.asset("storage/purchases/".$purchase->image).'" alt="product">
                    </span>';
                }                 
                return '<div class="d-flex align-items-center">' . $image . $purchase->product . '</div>';
            })
            ->addColumn('serie', function($purchase){
                return $purchase->serie ? 
                    '<span class="badge badge-light">' . $purchase->serie . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('category', function($purchase){
                return $purchase->category ? 
                    '<span class="badge badge-info">' . $purchase->category->name . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('riesgo', function($purchase){
                if(!$purchase->riesgo) return '<span class="text-muted">N/A</span>';
                
                $class = 'badge-secondary';
                switch(strtolower($purchase->riesgo)) {
                    case 'alto':
                        $class = 'badge-danger';
                        break;
                    case 'medio':
                        $class = 'badge-warning';
                        break;
                    case 'bajo':
                        $class = 'badge-success';
                        break;
                }
                
                return '<span class="badge ' . $class . '">' . $purchase->riesgo . '</span>';
            })
           ->addColumn('vida_util', function($purchase){
    $vidaUtilCalculada = $purchase->vida_util_calculada;
    $vidaUtilOriginal = $purchase->vida_util_original;
    
    // Determinar el color basándose en el estado
    $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
    $class = 'text-success'; // Verde por defecto
    $icon = 'fas fa-calendar-check';
    
    if ($daysToExpiry < 0) {
        $class = 'text-danger';
        $icon = 'fas fa-exclamation-triangle';
    } elseif ($daysToExpiry <= 90) {
        $class = 'text-danger';
        $icon = 'fas fa-exclamation-triangle';
    } elseif ($daysToExpiry <= 180) {
        $class = 'text-warning';
        $icon = 'fas fa-clock';
    } elseif ($daysToExpiry <= 365) {
        $class = 'text-warning';
        $icon = 'fas fa-clock';
    }
    
    return '<div class="' . $class . '" data-toggle="tooltip" 
                 title="Vida útil original: ' . $vidaUtilOriginal . '">
                <i class="' . $icon . '"></i>
                <strong>' . $vidaUtilCalculada . '</strong>
                <br><small class="text-muted">Original: ' . $vidaUtilOriginal . '</small>
            </div>';
})
            ->addColumn('registro_sanitario', function($purchase){
                return $purchase->registro_sanitario ? 
                    '<span class="badge badge-outline-primary">' . $purchase->registro_sanitario . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('presentacion_comercial', function($purchase){
                return $purchase->presentacion_comercial ? 
                    '<span class="text-info">' . $purchase->presentacion_comercial . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('forma_farmaceutica', function($purchase){
                return $purchase->forma_farmaceutica ? 
                    '<span class="badge badge-outline-info">' . $purchase->forma_farmaceutica . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('concentracion', function($purchase){
                return $purchase->concentracion ? 
                    '<span class="text-success font-weight-bold">' . $purchase->concentracion . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('unidad_medida', function($purchase){
                return $purchase->unidad_medida ? 
                    '<span class="badge badge-outline-secondary">' . $purchase->unidad_medida . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('cost_price', function($purchase){
                return '<span class="font-weight-bold">' . settings('app_currency','$') . ' ' . number_format($purchase->cost_price, 2) . '</span>';
            })
           ->addColumn('quantity', function($purchase){
    // Calcular stock disponible (lo que queda sin vender)
    $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
        return $product->sales()->sum('quantity');
    });
    
    // Obtener total de reingresos para esta compra
    $totalReingresos = \App\Models\StockReingreso::where('purchase_id', $purchase->id)->sum('quantity');
    
    // Cantidad total = cantidad original + reingresos
    $totalQuantity = $purchase->quantity + $totalReingresos;
    
    // Stock disponible = total - vendido
    $available = $totalQuantity - $sold;
    
    $class = 'stock-good';
    $icon = 'fas fa-check-circle';
    
    if ($available == 0) {
        $class = 'stock-critical';
        $icon = 'fas fa-times-circle';
    } elseif ($available <= ($totalQuantity * 0.2)) {
        $class = 'stock-low';
        $icon = 'fas fa-exclamation-triangle';
    }
    
    $percentage = $totalQuantity > 0 ? round(($available/$totalQuantity)*100, 1) : 0;
    
    // Mostrar información de reingresos si existen
    $reingresoInfo = '';
    if ($totalReingresos > 0) {
        $reingresoInfo = '<br><small class="text-success">
            <i class="fas fa-plus-circle"></i> +' . $totalReingresos . ' reingresos
        </small>';
    }
    
    return '<div class="stock-info ' . $class . '">
                <i class="' . $icon . '"></i>
                <strong>' . $available . '</strong>/' . $totalQuantity . '
                <br><small>(' . $percentage . '% disponible)</small>
                ' . $reingresoInfo . '
            </div>';
})
            ->addColumn('supplier', function($purchase){
                return $purchase->supplier ? 
                    '<span class="badge badge-secondary">' . $purchase->supplier->name . '</span>' : 
                    '<span class="text-muted">N/A</span>';
            })
            ->addColumn('expiry_date', function($purchase){
                $date = $purchase->expiry_date->format('d M, Y');
                $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
                
                $class = '';
                $icon = '';
                $extraInfo = '';
                
                // Nueva semaforización basada en meses
                if ($daysToExpiry < 0) {
                    // Caducado (ROJO)
                    $class = 'text-danger';
                    $icon = '<i class="fas fa-exclamation-triangle"></i> ';
                    $extraInfo = '<br><small>Caducado hace ' . abs($daysToExpiry) . ' días</small>';
                } elseif ($daysToExpiry <= 90) {
                    // Menos de 3 meses (ROJO)
                    $class = 'text-danger';
                    $icon = '<i class="fas fa-exclamation-triangle"></i> ';
                    $extraInfo = '<br><small>Vence en ' . $daysToExpiry . ' días</small>';
                } elseif ($daysToExpiry <= 180) {
                    // Menos de 6 meses (NARANJA)
                    $class = 'text-warning';
                    $icon = '<i class="fas fa-clock"></i> ';
                    $extraInfo = '<br><small>Vence en ' . $daysToExpiry . ' días</small>';
                } elseif ($daysToExpiry <= 365) {
                    // De 6 a 12 meses (AMARILLO)
                    $class = 'text-warning';
                    $icon = '<i class="fas fa-calendar-check"></i> ';
                    $extraInfo = '<br><small>Vence en ' . $daysToExpiry . ' días</small>';
                } else {
                    // Más de 12 meses (VERDE)
                    $class = 'text-success';
                    $icon = '<i class="fas fa-calendar-check"></i> ';
                    $extraInfo = '<br><small>' . $daysToExpiry . ' días restantes</small>';
                }
                
                return '<div class="' . $class . '">' . $icon . $date . $extraInfo . '</div>';
            })

            ->addColumn('notes', function($purchase){
    if(!$purchase->notes || trim($purchase->notes) === '') {
        return '<span class="text-muted"><i class="fas fa-minus"></i> Sin notas</span>';
    }
    
    $notes = $purchase->notes;
    $maxLength = 50; // Máximo de caracteres a mostrar
    
    if (strlen($notes) > $maxLength) {
        $shortNotes = substr($notes, 0, $maxLength) . '...';
        return '<div data-toggle="tooltip" title="' . htmlspecialchars($notes) . '" style="cursor: help;">
                    <i class="fas fa-sticky-note text-info mr-1"></i>
                    <span class="text-truncate">' . htmlspecialchars($shortNotes) . '</span>
                </div>';
    } else {
        return '<div>
                    <i class="fas fa-sticky-note text-info mr-1"></i>
                    <span>' . htmlspecialchars($notes) . '</span>
                </div>';
    }
})
          ->addColumn('action', function ($row) {
    $viewbtn = '<a href="javascript:void(0)" class="btn btn-info btn-sm mr-1" 
                   onclick="viewBatchDetails(\'' . $row->batch_number . '\')" 
                   data-toggle="tooltip" title="Ver detalles">
                    <i class="fas fa-eye"></i>
               </a>';
    
   
    
    $editbtn = '<a href="'.route("purchases.edit", $row->id).'" 
                   class="btn btn-primary btn-sm mr-1" 
                   data-toggle="tooltip" title="Editar">
                    <i class="fas fa-edit"></i>
               </a>';
    
    $deletebtn = '<a data-id="'.$row->id.'" 
                     data-route="'.route('purchases.destroy', $row->id).'" 
                     href="javascript:void(0)" 
                     id="deletebtn" 
                     class="btn btn-danger btn-sm" 
                     data-toggle="tooltip" title="Eliminar">
                     <i class="fas fa-trash"></i>
                </a>';
    
    if (!auth()->user()->hasPermissionTo('edit-purchase')) {
        $editbtn = '';
    }
    if (!auth()->user()->hasPermissionTo('destroy-purchase')) {
        $deletebtn = '';
    }
    
    $btn = $viewbtn . $editbtn . $deletebtn;
    return '<div class="btn-group" role="group">' . $btn . '</div>';
})

            ->addColumn('marca', function ($purchase) {
                return $purchase->marca ?? '<span class="text-muted">N/A</span>';
            })
            ->rawColumns(['batch_number', 'product', 'serie', 'category', 'riesgo', 'vida_util', 'registro_sanitario', 'presentacion_comercial', 'forma_farmaceutica', 'concentracion', 'unidad_medida', 'cost_price', 'quantity', 'supplier', 'expiry_date', 'notes', 'action', 'marca'])
            ->make(true);
    }
    return view('admin.purchases.index', compact('title'));
}

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $title = 'create purchase';
        $categories = Category::get();
        $suppliers = Supplier::get();
        return view('admin.purchases.create', compact('title', 'categories', 'suppliers'));
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
     public function store(Request $request)
    {
        $this->validate($request, [
            'product' => 'required|max:200',
            'category' => 'required|exists:categories,id',
            'cost_price' => 'required|numeric|min:0.00',
            'quantity' => 'required|integer|min:1',
            'expiry_date' => 'required|date|after:today',
            'supplier' => 'required|exists:suppliers,id',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,gif|max:2048',
            'batch_number' => 'nullable|string|max:50|unique:purchases,batch_number',
            'notes' => 'nullable|string|max:1000',
            // Nuevos campos
            'serie' => 'nullable|string|max:100',
            'riesgo' => 'nullable|string|in:Alto,Medio,Bajo',
            'vida_util' => 'nullable|string|max:100',
            'registro_sanitario' => 'nullable|string|max:100',
            'presentacion_comercial' => 'nullable|string|max:100',
            'forma_farmaceutica' => 'nullable|string|max:100',
            'concentracion' => 'nullable|string|max:100',
            'unidad_medida' => 'nullable|string|max:50',
            'marca' => 'nullable|string|max:100',
        ]);
        
        $imageName = null;
        if($request->hasFile('image')){
            $imageName = time().'.'.$request->image->extension();
            $request->image->move(public_path('storage/purchases'), $imageName);
        }
        
        // Crear la compra con el lote y todos los nuevos campos
        $purchase = Purchase::create([
            'batch_number' => $request->batch_number,
            'product' => $request->product,
            'category_id' => $request->category,
            'supplier_id' => $request->supplier,
            'cost_price' => $request->cost_price,
            'quantity' => $request->quantity,
            'expiry_date' => $request->expiry_date,
            'image' => $imageName,
            'notes' => $request->notes,
            // Nuevos campos
            'serie' => $request->serie,
            'riesgo' => $request->riesgo,
            'vida_util' => $request->vida_util,
            'registro_sanitario' => $request->registro_sanitario,
            'presentacion_comercial' => $request->presentacion_comercial,
            'forma_farmaceutica' => $request->forma_farmaceutica,
            'concentracion' => $request->concentracion,
            'unidad_medida' => $request->unidad_medida,
            'marca' => $request->marca,
        ]);
        
        $notifications = notify("Lote {$purchase->batch_number} ha sido creado exitosamente");
        return redirect()->route('purchases.index')->with($notifications);
    }
   
    /**
     * Show the form for editing the specified resource.
     *
     * @param  \app\Models\Purchase $purchase
     * @return \Illuminate\Http\Response
     */
    public function edit(Purchase $purchase)
    {
        $title = 'edit purchase';
        $categories = Category::get();
        $suppliers = Supplier::get();
        
        // Calcular cantidad usada basándose en la cantidad inicial
        $usedQuantity = $purchase->products()->count();
        $hasProducts = $usedQuantity > 0;
        $availableStock = $purchase->initial_quantity - $usedQuantity;
        
        return view('admin.purchases.edit',compact(
            'title','purchase','categories','suppliers','usedQuantity','hasProducts','availableStock'
        ));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \app\Models\Purchase $purchase
     * @return \Illuminate\Http\Response
     */
   public function update(Request $request, Purchase $purchase)
{
    $this->validate($request,[
        'product'=>'required|max:200',
        'category'=>'required',
        'cost_price'=>'required|min:0',
        'quantity'=>'required|min:1',
        'expiry_date'=>'required',
        'supplier'=>'required',
        'image'=>'file|image|mimes:jpg,jpeg,png,gif',
        'notes' => 'nullable|string|max:1000', // Agregar validación para notes
        // Nuevos campos
        'serie' => 'nullable|string|max:100',
        'riesgo' => 'nullable|string|in:Alto,Medio,Bajo',
        'vida_util' => 'nullable|string|max:100',
        'registro_sanitario' => 'nullable|string|max:100',
        'presentacion_comercial' => 'nullable|string|max:100',
        'forma_farmaceutica' => 'nullable|string|max:100',
        'concentracion' => 'nullable|string|max:100',
        'unidad_medida' => 'nullable|string|max:50',
        'marca' => 'nullable|string|max:100',
    ]);

    $imageName = $purchase->image;
    if($request->hasFile('image')){
        $imageName = time().'.'.$request->image->extension();
        $request->image->move(public_path('storage/purchases'), $imageName);
    }
    
    // Actualizamos todos los campos incluyendo notes
    $purchase->update([
        'product'=>$request->product,
        'category_id'=>$request->category,
        'supplier_id'=>$request->supplier,
        'cost_price'=>$request->cost_price,
        'quantity'=>$request->quantity,
        'expiry_date'=>$request->expiry_date,
        'image'=>$imageName,
        'notes'=>$request->notes, // ¡AGREGAR ESTA LÍNEA!
        // Nuevos campos
        'serie' => $request->serie,
        'riesgo' => $request->riesgo,
        'vida_util' => $request->vida_util,
        'registro_sanitario' => $request->registro_sanitario,
        'presentacion_comercial' => $request->presentacion_comercial,
        'forma_farmaceutica' => $request->forma_farmaceutica,
        'concentracion' => $request->concentracion,
        'unidad_medida' => $request->unidad_medida,
        'marca' => $request->marca,
    ]);
    
    $notifications = notify("Purchase has been updated");
    return redirect()->route('purchases.index')->with($notifications);
}

    /**
     * Método para obtener el stock disponible de una compra
     */
    public function getAvailableStock($purchaseId)
    {
        $purchase = Purchase::findOrFail($purchaseId);
        $usedQuantity = $purchase->products()->count();
        return $purchase->quantity - $usedQuantity; // Usamos quantity (cantidad comprada)
    }

    /**
     * Método para verificar si se puede crear un producto desde esta compra
     */
    public function canCreateProduct($purchaseId)
    {
        return $this->getAvailableStock($purchaseId) > 0;
    }

    public function reports(){
        $title ='purchase reports';
        return view('admin.purchases.reports',compact('title'));
    }

   public function generateReport(Request $request){
    $this->validate($request,[
        'from_date' => 'required',
        'to_date' => 'required'
    ]);
    $title = 'purchases reports';
    
    $purchases = Purchase::with(['category', 'supplier', 'products']) 
        ->whereBetween(DB::raw('DATE(created_at)'), array($request->from_date, $request->to_date))
        ->get();
    
    return view('admin.purchases.reports', compact('purchases', 'title'));
}
    /**
     * Remove the specified resource from storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
  
public function destroy(Request $request, $id = null)
{
    try {
        // Obtener el ID de la request o del parámetro
        $purchaseId = $id ?? $request->id ?? $request->input('id');
        
        if (!$purchaseId) {
            return response()->json([
                'success' => false,
                'message' => 'ID de compra no proporcionado.'
            ], 400);
        }
        
        $purchase = Purchase::find($purchaseId);
        
        if (!$purchase) {
            return response()->json([
                'success' => false,
                'message' => 'La compra no fue encontrada.'
            ], 404);
        }
        
        // Opcional: Verificar si la compra tiene productos asociados
        // Descomenta estas líneas si tienes relación con productos
        /*
        $usedQuantity = $purchase->products()->count();
        if ($usedQuantity > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar esta compra porque tiene productos asociados.'
            ]);
        }
        */
        
        // Eliminar imagen si existe
        if ($purchase->image && file_exists(public_path('storage/purchases/' . $purchase->image))) {
            unlink(public_path('storage/purchases/' . $purchase->image));
        }
        
        $batchNumber = $purchase->batch_number;
        $deleted = $purchase->delete();
        
        if ($deleted) {
            \Log::info("Compra eliminada exitosamente - ID: {$purchaseId}, Lote: {$batchNumber}");
            
            return response()->json([
                'success' => true,
                'message' => "El lote {$batchNumber} ha sido eliminado exitosamente."
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el registro.'
            ], 500);
        }
        
    } catch (\Exception $e) {
        \Log::error('Error al eliminar compra: ' . $e->getMessage() . ' - Trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'success' => false,
            'message' => 'Error interno del servidor: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Obtener detalles completos de un lote
 */
public function getBatchDetails($batchNumber)
{
    try {
        $purchase = Purchase::with(['category', 'supplier', 'products', 'stockReingresos'])
            ->where('batch_number', $batchNumber)
            ->firstOrFail();
        
        // Calcular estadísticas
        $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
            return $product->sales()->sum('quantity');
        });
        
        $totalReingresos = $purchase->stockReingresos()->sum('quantity');
        $totalQuantity = $purchase->quantity + $totalReingresos;
        $available = $totalQuantity - $sold;
        
        $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
        
        // Determinar estado
        if ($daysToExpiry < 0) {
            $status = 'Caducado';
            $statusClass = 'danger';
            $statusIcon = 'exclamation-triangle';
        } elseif ($daysToExpiry <= 90) {
            $status = 'Crítico (< 3 meses)';
            $statusClass = 'danger';
            $statusIcon = 'exclamation-triangle';
        } elseif ($daysToExpiry <= 180) {
            $status = 'Alerta (< 6 meses)';
            $statusClass = 'warning';
            $statusIcon = 'clock';
        } elseif ($daysToExpiry <= 365) {
            $status = 'Precaución (6-12 meses)';
            $statusClass = 'warning';
            $statusIcon = 'calendar-check';
        } else {
            $status = 'Óptimo (> 12 meses)';
            $statusClass = 'success';
            $statusIcon = 'check-circle';
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'batch_number' => $purchase->batch_number,
                'product' => $purchase->product,
                'marca' => $purchase->marca ?? 'N/A',
                'serie' => $purchase->serie ?? 'N/A',
                'category' => $purchase->category->name ?? 'N/A',
                'riesgo' => $purchase->riesgo ?? 'N/A',
                'concentracion' => $purchase->concentracion ?? 'N/A',
                'forma_farmaceutica' => $purchase->forma_farmaceutica ?? 'N/A',
                'presentacion_comercial' => $purchase->presentacion_comercial ?? 'N/A',
                'unidad_medida' => $purchase->unidad_medida ?? 'N/A',
                'vida_util_calculada' => $purchase->vida_util_calculada,
                'vida_util_original' => $purchase->vida_util_original,
                'registro_sanitario' => $purchase->registro_sanitario ?? 'N/A',
                'supplier' => $purchase->supplier->name ?? 'N/A',
                'cost_price' => number_format($purchase->cost_price, 2),
                'quantity_original' => $purchase->quantity,
                'total_reingresos' => $totalReingresos,
                'total_quantity' => $totalQuantity,
                'sold' => $sold,
                'available' => $available,
                'expiry_date' => $purchase->expiry_date->format('d/m/Y'),
                'days_to_expiry' => $daysToExpiry,
                'status' => $status,
                'status_class' => $statusClass,
                'status_icon' => $statusIcon,
                'notes' => $purchase->notes ?? 'Sin notas',
                'image' => $purchase->image ? asset("storage/purchases/".$purchase->image) : null,
                'created_at' => $purchase->created_at->format('d/m/Y H:i'),
            ]
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error al obtener detalles del lote: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Error al obtener los detalles: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Generar código QR para un lote
 */
public function generateQR($batchNumber)
{
    try {
        $purchase = Purchase::where('batch_number', $batchNumber)->firstOrFail();
        
        // URL que contendrá toda la información
        $url = route('purchases.qr-view', ['batch' => $batchNumber]);
        
        return response()->json([
            'success' => true,
            'qr_url' => $url,
            'batch_number' => $batchNumber
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Error al generar QR: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Error al generar QR: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Vista para escanear QR
 */
public function qrView($batchNumber)
{
    try {
        $purchase = Purchase::with(['category', 'supplier', 'products', 'stockReingresos'])
            ->where('batch_number', $batchNumber)
            ->firstOrFail();
        
        // Calcular estadísticas
        $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
            return $product->sales()->sum('quantity');
        });
        
        $totalReingresos = $purchase->stockReingresos()->sum('quantity');
        $totalQuantity = $purchase->quantity + $totalReingresos;
        $available = $totalQuantity - $sold;
        
        $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
        
        $title = 'Detalles del Lote - ' . $batchNumber;
        
        return view('admin.purchases.qr-view', compact(
            'purchase', 
            'title', 
            'sold', 
            'totalReingresos', 
            'totalQuantity', 
            'available',
            'daysToExpiry'
        ));
        
    } catch (\Exception $e) {
        \Log::error('Error al mostrar vista QR: ' . $e->getMessage());
        return redirect()->route('purchases.index')
            ->with('error', 'Lote no encontrado');
    }
}

public function showQR($batch_number)
{
    try {
        $purchase = Purchase::with(['category', 'supplier', 'products', 'stockReingresos'])
            ->where('batch_number', $batch_number)
            ->firstOrFail();

        // Calcular stock disponible
        $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
            return $product->sales()->sum('quantity');
        });
        
        $totalReingresos = $purchase->stockReingresos()->sum('quantity');
        $totalQuantity = $purchase->quantity + $totalReingresos;
        $available = $totalQuantity - $sold;

        // Calcular días para vencimiento
        $expiryDate = \Carbon\Carbon::parse($purchase->expiry_date);
        $daysToExpiry = now()->diffInDays($expiryDate, false);
        
        // Determinar estado
        if ($daysToExpiry < 0) {
            $status = 'Vencido';
            $statusClass = 'danger';
            $statusIcon = 'times-circle';
        } elseif ($daysToExpiry <= 90) {
            $status = 'Crítico (< 3 meses)';
            $statusClass = 'danger';
            $statusIcon = 'exclamation-triangle';
        } elseif ($daysToExpiry <= 180) {
            $status = 'Alerta (< 6 meses)';
            $statusClass = 'warning';
            $statusIcon = 'clock';
        } elseif ($daysToExpiry <= 365) {
            $status = 'Precaución (6-12 meses)';
            $statusClass = 'warning';
            $statusIcon = 'calendar-check';
        } else {
            $status = 'Óptimo (> 12 meses)';
            $statusClass = 'success';
            $statusIcon = 'check-circle';
        }

        $data = [
            'batch_number' => $purchase->batch_number,
            'product' => $purchase->product,
            'marca' => $purchase->marca ?? 'N/A',
            'serie' => $purchase->serie ?? 'N/A',
            'category' => $purchase->category->name ?? 'N/A',
            'riesgo' => $purchase->riesgo ?? 'N/A',
            'concentracion' => $purchase->concentracion ?? 'N/A',
            'forma_farmaceutica' => $purchase->forma_farmaceutica ?? 'N/A',
            'presentacion_comercial' => $purchase->presentacion_comercial ?? 'N/A',
            'unidad_medida' => $purchase->unidad_medida ?? 'N/A',
            'vida_util_calculada' => $purchase->vida_util_calculada,
            'vida_util_original' => $purchase->vida_util_original,
            'registro_sanitario' => $purchase->registro_sanitario ?? 'N/A',
            'supplier' => $purchase->supplier->name ?? 'N/A',
            'cost_price' => number_format($purchase->cost_price, 2),
            'quantity_original' => $purchase->quantity,
            'total_reingresos' => $totalReingresos,
            'total_quantity' => $totalQuantity,
            'sold' => $sold,
            'available' => $available,
            'expiry_date' => $expiryDate->format('d/m/Y'),
            'days_to_expiry' => abs($daysToExpiry),
            'status' => $status,
            'status_class' => $statusClass,
            'status_icon' => $statusIcon,
            'created_at' => $purchase->created_at->format('d/m/Y H:i'),
            'notes' => $purchase->notes ?? 'Sin notas',
            'image' => $purchase->image 
                ? asset('storage/purchases/' . $purchase->image) 
                : asset('images/no-image.png'),
        ];

        // Retornar vista pública
        return view('admin.purchases.qr-public', compact('data'));

    } catch (\Exception $e) {
        \Log::error('Error en showQR: ' . $e->getMessage());
        return view('admin.purchases.qr-error', [
            'message' => 'Lote no encontrado',
            'batch_number' => $batch_number,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * 📊 Obtener datos del lote en formato JSON (API pública)
 * Esta ruta es PÚBLICA (sin autenticación)
 */
public function getQRData($batch_number)
{
    try {
        $purchase = Purchase::with(['category', 'supplier', 'products', 'stockReingresos'])
            ->where('batch_number', $batch_number)
            ->firstOrFail();

        $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
            return $product->sales()->sum('quantity');
        });
        
        $totalReingresos = $purchase->stockReingresos()->sum('quantity');
        $totalQuantity = $purchase->quantity + $totalReingresos;
        $available = $totalQuantity - $sold;

        $expiryDate = \Carbon\Carbon::parse($purchase->expiry_date);
        $daysToExpiry = now()->diffInDays($expiryDate, false);

        return response()->json([
            'success' => true,
            'data' => [
                'batch_number' => $purchase->batch_number,
                'product' => $purchase->product,
                'marca' => $purchase->marca ?? 'N/A',
                'category' => $purchase->category->name ?? 'N/A',
                'available' => $available,
                'total_quantity' => $totalQuantity,
                'expiry_date' => $expiryDate->format('d/m/Y'),
                'days_to_expiry' => abs($daysToExpiry),
                'status' => $daysToExpiry < 0 ? 'Vencido' : ($daysToExpiry <= 90 ? 'Crítico' : ($daysToExpiry <= 180 ? 'Alerta' : 'Óptimo')),
                'supplier' => $purchase->supplier->name ?? 'N/A',
                'cost_price' => number_format($purchase->cost_price, 2),
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Error en getQRData: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Lote no encontrado',
            'error' => $e->getMessage()
        ], 404);
    }
}
 public function qrMassGeneration()
{
    try {
        \Log::info('=== Iniciando qrMassGeneration ===');
        
        // ✅ CORRECTO: Buscar categorías que tienen compras (purchases)
        $categories = Category::whereHas('purchases')
            ->withCount('purchases')
            ->get();

        \Log::info('Categorías encontradas: ' . $categories->count());

        if ($categories->isEmpty()) {
            \Log::warning('No se encontraron categorías con compras');
        }

        return view('admin.purchases.qr-mass-generation', compact('categories'));
        
    } catch (\Exception $e) {
        \Log::error('Error en qrMassGeneration: ' . $e->getMessage());
        \Log::error('Stack trace: ' . $e->getTraceAsString());
        return back()->with('error', 'Error al cargar la vista: ' . $e->getMessage());
    }
}

    public function getPurchasesByCategory($categoryId)
{
    try {
        // Obtener la categoría
        $category = Category::findOrFail($categoryId);
        
        // Obtener compras directamente de la categoría
        $purchases = Purchase::where('category_id', $categoryId)
            ->with(['supplier'])
            ->get()
            ->map(function($purchase) {
                // Calcular stock disponible
                $sold = $purchase->products()->withTrashed()->get()->sum(function($product) {
                    return $product->sales()->sum('quantity');
                });
                
                $totalReingresos = $purchase->stockReingresos()->sum('quantity');
                $totalQuantity = $purchase->quantity + $totalReingresos;
                $available = $totalQuantity - $sold;
                
                $daysToExpiry = now()->diffInDays($purchase->expiry_date, false);
                
                // Determinar estado
                if ($daysToExpiry < 0) {
                    $statusClass = 'danger';
                    $status = 'Caducado';
                } elseif ($daysToExpiry <= 90) {
                    $statusClass = 'danger';
                    $status = 'Crítico';
                } elseif ($daysToExpiry <= 180) {
                    $statusClass = 'warning';
                    $status = 'Alerta';
                } elseif ($daysToExpiry <= 365) {
                    $statusClass = 'warning';
                    $status = 'Precaución';
                } else {
                    $statusClass = 'success';
                    $status = 'Óptimo';
                }
                
                return [
                    'id' => $purchase->id,
                    'batch_number' => $purchase->batch_number,
                    'product' => $purchase->product,
                    'marca' => $purchase->marca ?? 'N/A',
                    'quantity' => $purchase->quantity,
                    'available' => $available,
                    'total_quantity' => $totalQuantity,
                    'expiry_date' => $purchase->expiry_date->format('d/m/Y'),
                    'supplier_name' => $purchase->supplier ? $purchase->supplier->name : 'Sin proveedor',
                    'cost_price' => number_format($purchase->cost_price, 2),
                    'created_at' => $purchase->created_at->format('d/m/Y'),
                    'qr_url' => route('qr.lote.show', ['batch_number' => $purchase->batch_number]),
                    'status' => $status,
                    'status_class' => $statusClass,
                ];
            });

        return response()->json([
            'success' => true,
            'category' => $category->name, // ← AGREGAR ESTO
            'purchases' => $purchases,
            'total' => $purchases->count()
        ]);

    } catch (\Exception $e) {
        \Log::error('Error en getPurchasesByCategory: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Error al obtener las compras: ' . $e->getMessage(),
            'purchases' => []
        ], 500);
    }
}


    /**
     * ✅ HELPER: Obtener badge de estado
     */
    private function getStatusBadge($purchase)
    {
        if ($purchase->isExpired()) {
            return '<span class="badge bg-danger">Vencido</span>';
        }
        
        if ($purchase->isNearExpiry()) {
            return '<span class="badge bg-warning">Por vencer</span>';
        }
        
        if ($purchase->available_stock <= 0) {
            return '<span class="badge bg-secondary">Sin stock</span>';
        }
        
        return '<span class="badge bg-success">Disponible</span>';
    }

    /**
     * ✅ DESCARGAR: PDF con códigos QR masivos
     */
   public function downloadQRsPDF(Request $request)
{
    try {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'purchase_ids' => 'required|array',
            'purchase_ids.*' => 'required|exists:purchases,id'
        ]);

        $categoryId = $request->category_id;
        $purchaseIds = $request->purchase_ids;
        
        // Obtener la categoría
        $category = Category::findOrFail($categoryId);
        
        // Obtener las compras
        $purchases = Purchase::whereIn('id', $purchaseIds)
            ->with(['supplier', 'category', 'stockReingresos'])
            ->get();

        if ($purchases->isEmpty()) {
            return back()->with('error', 'No se encontraron compras seleccionadas');
        }

        $generated_at = now()->format('d/m/Y H:i:s');

        // Generar PDF
        $pdf = \PDF::loadView('admin.purchases.qr-pdf', compact(
            'category',
            'purchases',
            'generated_at'
        ));

        $pdf->setPaper('letter', 'portrait');

        $filename = 'codigos-qr-' . \Str::slug($category->name) . '-' . now()->format('Y-m-d-His') . '.pdf';

        return $pdf->download($filename);

    } catch (\Exception $e) {
        \Log::error('Error en downloadQRsPDF: ' . $e->getMessage());
        
        return back()->with('error', 'Error al generar el PDF: ' . $e->getMessage());
    }
}


   
}