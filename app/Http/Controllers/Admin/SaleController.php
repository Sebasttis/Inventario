<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Str;
use App\Models\Sale;
use App\Models\InventoryAdjustment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Customer;
use App\Models\StockReingreso; // AGREGAR ESTA LÍNEA
use Illuminate\Http\Request;
use App\Events\PurchaseOutStock;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;

class SaleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
{
    $title = 'sales';
    
    if($request->ajax()){
        // ✅ CORREGIDO: Usar scope activeGroups() para excluir soft deleted
        $salesSubquery = Sale::with(['product.purchase', 'customer'])
            ->activeGroups() // ✅ USAR SCOPE
            ->select('sale_group_id', 'customer_id', 'created_at')
            ->selectRaw('COUNT(*) as product_count')
            ->selectRaw('SUM(total_price) as total_amount')
            ->selectRaw('SUM(quantity) as total_quantity')
            ->selectRaw('MIN(id) as first_sale_id')
            ->groupBy('sale_group_id', 'customer_id', 'created_at');

        $salesGrouped = DB::table(DB::raw("({$salesSubquery->toSql()}) as grouped_sales"))
            ->mergeBindings($salesSubquery->getQuery())
            ->leftJoin('customers', 'grouped_sales.customer_id', '=', 'customers.id')
            ->select(
                'grouped_sales.*',
                'customers.name as customer_name',
                'customers.email as customer_email',
                'customers.phone as customer_phone'
            )
            ->orderBy('grouped_sales.created_at', 'desc');

        return DataTables::of($salesGrouped)
            ->addIndexColumn()
            ->addColumn('products', function($saleGroup){
                // ✅ USAR SCOPE active()
                $sales = Sale::with(['product.purchase'])
                    ->active() // ✅ EXCLUIR SOFT DELETED
                    ->where('sale_group_id', $saleGroup->sale_group_id)
                    ->where('customer_id', $saleGroup->customer_id)
                    ->get();
                
                if ($sales->isEmpty()) {
                    return 'Sin productos';
                }
                
                $groupedProducts = [];
                $productNames = [];
                
                foreach($sales as $sale) {
                    if($sale->product && $sale->product->purchase) {
                        $productName = $sale->product->purchase->product ?? 'Producto sin nombre';
                        $productNames[] = $productName;
                        
                        if(!isset($groupedProducts[$productName])) {
                            $groupedProducts[$productName] = [
                                'quantity' => 0,
                                'image' => $sale->product->purchase->image ?? null,
                                'product_id' => $sale->product->id
                            ];
                        }
                        $groupedProducts[$productName]['quantity'] += $sale->quantity;
                    }
                }
                
                $productList = '';
                foreach($groupedProducts as $name => $data) {
                    $product = Product::find($data['product_id']);
                    $availableQuantity = 0;
                    
                    if ($product && $product->purchase) {
                        $already_sold = Sale::active()->where('product_id', $product->id)->sum('quantity');
                        $transferred_in = InventoryAdjustment::where('product_id', $product->id)
                            ->where('type', 'transfer_in')->sum('quantity');
                        $reingresos = StockReingreso::where('purchase_id', $product->purchase_id)->sum('quantity');
                        
                        $isOriginalInThisMunicipality = true;
                        
                        if ($transferred_in > 0) {
                            $otherMunicipalityProducts = Product::where('purchase_id', $product->purchase_id)
                                ->where('municipality', '!=', $product->municipality)
                                ->get();
                            
                            if ($otherMunicipalityProducts->count() > 0) {
                                $firstSaleThisMunicipality = Sale::active()
                                    ->where('product_id', $product->id)
                                    ->orderBy('created_at', 'asc')
                                    ->first();
                                
                                foreach ($otherMunicipalityProducts as $otherProduct) {
                                    $firstSaleOtherMunicipality = Sale::active()
                                        ->where('product_id', $otherProduct->id)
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
                            $base_quantity = $product->purchase->quantity;
                            $availableQuantity = $base_quantity + $reingresos + $transferred_in - $already_sold;
                        } else {
                            $availableQuantity = $transferred_in - $already_sold;
                        }
                    }
                    
                    $image = '';
                    if(!empty($data['image'])) {
                        $image = '<span class="avatar avatar-sm mr-1">
                            <img class="avatar-img" src="'.asset("storage/purchases/".$data['image']).'" alt="image">
                            </span>';
                    }
                    
                    $availabilityClass = $availableQuantity <= 0 ? 'text-danger' : 
                                        ($availableQuantity <= 1 ? 'text-warning' : 'text-success');
                    
                    $productList .= '<div class="product-item mb-2 p-2 border rounded">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                ' . $image . '
                                <div>
                                    <div><strong>' . $name . '</strong></div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div><span class="badge badge-primary">Vendido: ' . $data['quantity'] . '</span></div>
                                <div class="small '.$availabilityClass.'">Disponible: ' . $availableQuantity . '</div>
                            </div>
                        </div>
                    </div>';
                }
                
                $productList .= '<span style="display:none;">'.implode(' ', $productNames).'</span>';
                
                return $productList ?: 'Sin productos';
            })
            ->addColumn('municipality', function($saleGroup){
                // ✅ USAR SCOPE active()
                $sales = Sale::with(['product.purchase'])
                    ->active() // ✅ EXCLUIR SOFT DELETED
                    ->where('sale_group_id', $saleGroup->sale_group_id)
                    ->where('customer_id', $saleGroup->customer_id)
                    ->get();
                
                if ($sales->isEmpty()) {
                    return 'N/A';
                }
                
                $municipalityNames = [
                    'cajibio' => 'Cajibío',
                    'morales' => 'Morales',
                    'piendamo' => 'Piendamó'
                ];
                
                $municipalityInfo = [];
                
                foreach($sales as $sale) {
                    if($sale->product && $sale->product->purchase) {
                        $originMunicipality = $sale->origin_municipality ?? null;
                        $destinationMunicipality = $sale->destination_municipality ?? null;
                        $saleType = $sale->sale_type ?? 'sale';
                        
                        if ($saleType === 'sale' && $originMunicipality && $destinationMunicipality && 
                            $originMunicipality !== $destinationMunicipality) {
                            $originName = $municipalityNames[$originMunicipality] ?? ucfirst($originMunicipality);
                            $destinationName = $municipalityNames[$destinationMunicipality] ?? ucfirst($destinationMunicipality);
                            $municipalityInfo[] = "{$originName} vendió a {$destinationName}";
                        }
                        else if ($saleType === 'sale' && $originMunicipality && $destinationMunicipality && 
                                 $originMunicipality === $destinationMunicipality) {
                            $municipalityName = $municipalityNames[$originMunicipality] ?? ucfirst($originMunicipality);
                            $municipalityInfo[] = $municipalityName;
                        }
                        else if ($saleType === 'sale' && $originMunicipality && !$destinationMunicipality) {
                            $municipalityName = $municipalityNames[$originMunicipality] ?? ucfirst($originMunicipality);
                            $municipalityInfo[] = $municipalityName;
                        }
                        else if ($saleType === 'transfer' && $originMunicipality && $destinationMunicipality) {
                            $originName = $municipalityNames[$originMunicipality] ?? ucfirst($originMunicipality);
                            $destinationName = $municipalityNames[$destinationMunicipality] ?? ucfirst($destinationMunicipality);
                            $municipalityInfo[] = "De {$originName} transferido a {$destinationName}";
                        }
                        else {
                            $productMunicipality = $sale->product->municipality;
                            $transferred_in = InventoryAdjustment::where('product_id', $sale->product->id)
                                ->where('type', 'transfer_in')->sum('quantity');
                            
                            if ($transferred_in > 0) {
                                $originalProduct = Product::where('purchase_id', $sale->product->purchase_id)
                                    ->where('municipality', '!=', $productMunicipality)
                                    ->first();
                                
                                if ($originalProduct) {
                                    $fromName = $municipalityNames[$originalProduct->municipality] ?? ucfirst($originalProduct->municipality);
                                    $toName = $municipalityNames[$productMunicipality] ?? ucfirst($productMunicipality);
                                    $municipalityInfo[] = "De {$fromName} transferido a {$toName}";
                                } else {
                                    $municipalityInfo[] = $municipalityNames[$productMunicipality] ?? ucfirst($productMunicipality);
                                }
                            } else {
                                $municipalityInfo[] = $municipalityNames[$productMunicipality] ?? ucfirst($productMunicipality);
                            }
                        }
                    }
                }
                
                $uniqueInfo = array_unique($municipalityInfo);
                return implode('<br>', $uniqueInfo);
            })
            ->addColumn('customer', function($saleGroup){
                return $saleGroup->customer_name ?? 'Cliente no encontrado';
            })
            ->addColumn('total_price', function($saleGroup){                   
                return settings('app_currency','$').' '. number_format($saleGroup->total_amount ?? 0, 2);
            })
            ->addColumn('total_quantity', function($saleGroup){                   
                return ($saleGroup->total_quantity ?? 0) . ' items';
            })
            ->addColumn('date', function($saleGroup){
                return $saleGroup->created_at ? date_format(date_create($saleGroup->created_at),'d M, Y') : 'N/A';
            })
            ->addColumn('action', function ($saleGroup) {
                // ✅ USAR SCOPE active()
                $firstSale = Sale::active() // ✅ EXCLUIR SOFT DELETED
                    ->where('sale_group_id', $saleGroup->sale_group_id)
                    ->where('customer_id', $saleGroup->customer_id)
                    ->first();
                
                if (!$firstSale) {
                    return '<span class="badge badge-secondary">Sin ventas activas</span>';
                }
                
                $saleGroupIdValue = $saleGroup->sale_group_id ?? '';
                $customerIdValue = $saleGroup->customer_id ?? '';
                
                $deletebtn = '<button id="deletebtn" 
                                data-group-id="'.$saleGroupIdValue.'" 
                                data-customer-id="'.$customerIdValue.'" 
                                data-route="'.route('sales.destroy-group').'" 
                                class="btn btn-danger btn-sm" 
                                title="Eliminar grupo de ventas">
                                <i class="fas fa-trash"></i>
                              </button>';
                
               $invoicebtn = '<a href="'.route('sales.invoice-group', $saleGroupIdValue).'" target="_blank" class="btn btn-success btn-sm" title="Generar factura"><i class="fas fa-file-invoice"></i></a>';
                
                
                if (!auth()->user()->hasPermissionTo('destroy-sale')) {
                    $deletebtn = '';
                }
                
                $btn = $invoicebtn.'  '.$deletebtn;
                return $btn;
            })
            ->filterColumn('customer', function($query, $keyword) {
                $query->where('customers.name', 'like', "%{$keyword}%")
                      ->orWhere('customers.email', 'like', "%{$keyword}%")
                      ->orWhere('customers.phone', 'like', "%{$keyword}%");
            })
            ->filterColumn('products', function($query, $keyword) {
                $query->whereExists(function($subQuery) use ($keyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('sales')
                             ->join('products', 'sales.product_id', '=', 'products.id')
                             ->join('purchases', 'products.purchase_id', '=', 'purchases.id')
                             ->whereColumn('sales.sale_group_id', 'grouped_sales.sale_group_id')
                             ->whereNull('sales.deleted_at') // ✅ EXCLUIR SOFT DELETED
                             ->where(function($q) use ($keyword) {
                                 $q->where('purchases.product', 'like', "%{$keyword}%")
                                   ->orWhere('products.municipality', 'like', "%{$keyword}%");
                             });
                });
            })
            ->filterColumn('municipality', function($query, $keyword) {
                $query->whereExists(function($subQuery) use ($keyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('sales')
                             ->join('products', 'sales.product_id', '=', 'products.id')
                             ->whereColumn('sales.sale_group_id', 'grouped_sales.sale_group_id')
                             ->whereNull('sales.deleted_at') // ✅ EXCLUIR SOFT DELETED
                             ->where('products.municipality', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('total_price', function($query, $keyword) {
                $numericKeyword = preg_replace('/[^\d.]/', '', $keyword);
                if(!empty($numericKeyword)) {
                    $query->where('grouped_sales.total_amount', 'like', "%{$numericKeyword}%");
                }
            })
            ->filterColumn('date', function($query, $keyword) {
                $query->where('grouped_sales.created_at', 'like', "%{$keyword}%");
            })
            ->rawColumns(['products','municipality','action'])
            ->make(true);
    }
    
    $products = Product::get();
    return view('admin.sales.index',compact('title','products'));
}

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $title = 'create sales';
        $municipalities = ['cajibio' => 'Cajibío', 'morales' => 'Morales', 'piendamo' => 'Piendamó'];
        
        $productsByMunicipality = Product::with(['purchase'])
            ->get()
            ->groupBy('municipality')
            ->map(function ($products) {
                return $products->filter(function ($product) {
                    if (!$product->purchase) return false;
                    
                    $already_sold = \App\Models\Sale::where('product_id', $product->id)->sum('quantity');
                    $transferred_in = \App\Models\InventoryAdjustment::where('product_id', $product->id)
                        ->where('type', 'transfer_in')->sum('quantity');
                    
                    // ✅ NUEVO: Obtener reingresos
                    $reingresos = \App\Models\StockReingreso::where('purchase_id', $product->purchase_id)->sum('quantity');
                    
                    // LÓGICA SÚPER SIMPLE Y CLARA:
                    // Si tiene transferencias recibidas = SIEMPRE es producto transferido
                    // Si NO tiene transferencias = es producto original
                    
                    if ($transferred_in > 0) {
                        // PRODUCTO TRANSFERIDO - SOLO cuenta las transferencias (reingresos no aplican)
                        $available = $transferred_in - $already_sold;
                        $product->is_original = false;
                    } else {
                        // PRODUCTO ORIGINAL - cuenta la compra base + reingresos
                        $available = $product->purchase->quantity + $reingresos - $already_sold;
                        $product->is_original = true;
                    }
                    
                    $product->available = max($available, 0);
                    $product->transferred_in = $transferred_in;
                    $product->reingresos = $reingresos;
                    $product->base_quantity = $product->purchase->quantity;
                    
                    return $product->available > 0;
                })->values();
            });
        
        $customers = Customer::all();
        
        return view('admin.sales.create', compact(
            'title',
            'productsByMunicipality',
            'customers',
            'municipalities'
        ));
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
            'customer_id' => 'required|exists:customers,id',
            'sales_type' => 'required|in:local,transfer',
            'origin_municipality' => 'required_if:sales_type,local|in:cajibio,morales,piendamo',
            'destination_municipality' => 'required_if:sales_type,transfer|in:cajibio,morales,piendamo',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'total_price' => 'required|numeric|min:0'
        ]);

        $customer_id = $request->customer_id;
        $products = $request->products;
        $errors = [];
        $successful_sales = [];

        // Determinar municipios
        $originMunicipality = $request->origin_municipality ?? 'cajibio';
        $destinationMunicipality = ($request->sales_type == 'local') 
            ? $originMunicipality 
            : ($request->destination_municipality ?? 'cajibio');

        // Validar municipios diferentes para transferencias
        if ($request->sales_type == 'transfer' && $originMunicipality == $destinationMunicipality) {
            $errors[] = "Para transferencias, el municipio origen y destino deben ser diferentes";
        }

        // Generar ID de grupo
        $sale_group_id = \Illuminate\Support\Str::uuid()->toString();

        // Verificar productos
        foreach ($products as $index => $productData) {
            $product = Product::with('purchase')->find($productData['product_id']);
            
            if (!$product || !$product->purchase) {
                $errors[] = "Producto no encontrado o sin compra asociada.";
                continue;
            }

            // Validar municipio origen
            if ($product->municipality != $originMunicipality) {
                $errors[] = "El producto '{$product->purchase->product}' no pertenece a {$originMunicipality}";
                continue;
            }

            // ✅ VALIDAR STOCK CORREGIDO - Incluir reingresos
            $already_sold = \App\Models\Sale::where('product_id', $product->id)->sum('quantity');
            
            // Obtener transferencias recibidas
            $transferred_in = \App\Models\InventoryAdjustment::where('product_id', $product->id)
                ->where('type', 'transfer_in')
                ->sum('quantity');
            
            // ✅ NUEVO: Obtener reingresos
            $reingresos = \App\Models\StockReingreso::where('purchase_id', $product->purchase_id)->sum('quantity');
            
            // Verificar si este producto fue creado originalmente en este municipio
            $isOriginalInThisMunicipality = true;
            
            if ($transferred_in > 0) {
                // Buscar si existe el mismo producto (misma purchase_id) en otros municipios
                $otherMunicipalityProducts = \App\Models\Product::where('purchase_id', $product->purchase_id)
                    ->where('municipality', '!=', $product->municipality)
                    ->get();
                
                if ($otherMunicipalityProducts->count() > 0) {
                    // Verificar si alguno de los otros municipios tiene ventas más antiguas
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
                // Es producto original en este municipio: cantidad base + reingresos + transferencias - vendidas
                $base_quantity = $product->purchase->quantity;
                $available = $base_quantity + $reingresos + $transferred_in - $already_sold;
            } else {
                // Es producto transferido: solo transferencias - vendidas
                $available = $transferred_in - $already_sold;
            }

            if ($productData['quantity'] > $available) {
                $errors[] = "Stock insuficiente para {$product->purchase->product} (Disponible: {$available})";
            }
        }
        
        if (!empty($errors)) {
            return redirect()->back()
                ->withErrors($errors)
                ->withInput();
        }
        
        // Procesar la venta/transferencia
        \DB::transaction(function() use ($products, $customer_id, $sale_group_id, $originMunicipality, $destinationMunicipality, $request, &$successful_sales) {
            foreach ($products as $index => $productData) {
                $product = Product::with('purchase')->find($productData['product_id']);
                
                // Para transferencias entre municipios
                if ($request->sales_type == 'transfer' && $originMunicipality != $destinationMunicipality) {
                    // Verificar si ya existe el producto en el municipio destino
                    $destProduct = Product::where('purchase_id', $product->purchase_id)
                                          ->where('municipality', $destinationMunicipality)
                                          ->first();
                    
                    if (!$destProduct) {
                        // Si no existe, crear el producto en destino
                        $destProduct = Product::create([
                            'purchase_id' => $product->purchase_id,
                            'municipality' => $destinationMunicipality,
                            'price' => $product->price,
                            'discount' => $product->discount,
                            'description' => $product->description,
                            'category_id' => $product->category_id
                        ]);
                    }
                    
                    // ✅ CREAR EL AJUSTE DE INVENTARIO PARA LA CANTIDAD TRANSFERIDA
                    InventoryAdjustment::create([
                        'product_id' => $destProduct->id,
                        'type' => 'transfer_in',
                        'quantity' => $productData['quantity'],
                        'reference' => "Transferencia desde {$originMunicipality}",
                        'sale_group_id' => $sale_group_id
                    ]);
                }
                
                // Registrar la venta
                $sale = Sale::create([
                    'product_id' => $productData['product_id'],
                    'customer_id' => $customer_id,
                    'quantity' => $productData['quantity'],
                    'total_price' => $productData['quantity'] * $product->price,
                    'sale_group_id' => $sale_group_id,
                    'origin_municipality' => $originMunicipality,
                    'destination_municipality' => $destinationMunicipality,
                    'sale_type' => $request->sales_type
                ]);
                
                $successful_sales[] = $sale;
            }
        });
        
        // Mensaje de éxito
        $message = ($request->sales_type == 'local')
            ? "Venta en {$originMunicipality} registrada"
            : "Transferencia de {$originMunicipality} a {$destinationMunicipality} completada";
        
        $notification = notify("$message con ".count($successful_sales)." producto(s)");
        
        return redirect()->route('sales.index')->with($notification);
    }

       /**
     * Show the form for editing the specified resource.
     *
     * @param  \app\Models\Sale $sale
     * @return \Illuminate\Http\Response
     */
    public function edit(Sale $sale)
    {
        $title = 'edit sale';
        $municipalities = ['cajibio' => 'Cajibío', 'morales' => 'Morales', 'piendamo' => 'Piendamó'];
        $customers = Customer::all();
       
        $groupSales = Sale::with(['product.purchase', 'customer'])
            ->where('sale_group_id', $sale->sale_group_id)
            ->where('customer_id', $sale->customer_id)
            ->orderBy('created_at', 'asc')
            ->get();

        // Obtener productos agrupados por municipio con la misma lógica del create
        $productsByMunicipality = Product::with(['purchase'])
            ->get()
            ->groupBy('municipality')
            ->map(function ($products) {
                return $products->filter(function ($product) {
                    if (!$product->purchase) return false;
                                    
                    $already_sold = \App\Models\Sale::where('product_id', $product->id)->sum('quantity');
                    $transferred_in = \App\Models\InventoryAdjustment::where('product_id', $product->id)
                        ->where('type', 'transfer_in')->sum('quantity');
                    
                    // ✅ NUEVO: Obtener reingresos
                    $reingresos = \App\Models\StockReingreso::where('purchase_id', $product->purchase_id)->sum('quantity');
                                    
                    // LÓGICA SÚPER SIMPLE Y CLARA:
                    // Si tiene transferencias recibidas = SIEMPRE es producto transferido
                    // Si NO tiene transferencias = es producto original
                                    
                    if ($transferred_in > 0) {
                        // PRODUCTO TRANSFERIDO - SOLO cuenta las transferencias (reingresos no aplican)
                        $available = $transferred_in - $already_sold;
                        $product->is_original = false;
                    } else {
                        // PRODUCTO ORIGINAL - cuenta la compra base + reingresos
                        $available = $product->purchase->quantity + $reingresos - $already_sold;
                        $product->is_original = true;
                    }
                                    
                    $product->available = max($available, 0);
                    $product->transferred_in = $transferred_in;
                    $product->reingresos = $reingresos;
                    $product->base_quantity = $product->purchase->quantity;
                    $product->batch_number = $product->purchase->batch_number ?? 'N/A';
                                    
                    return $product->available > 0;
                })->values();
            });
        
        return view('admin.sales.edit', compact(
            'title', 'sale', 'productsByMunicipality', 'customers', 'groupSales', 'municipalities'
        ));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \app\Models\Sale $sale
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Sale $sale)
    {
        $this->validate($request,[
            'product' => 'required',
            'quantity' => 'required|integer|min:1',
            'customer_id' => 'required|exists:customers,id',
            'sale_group_id' => 'required',
            'origin_municipality' => 'required',
            'destination_municipality' => 'required',
        ]);
        
        $sold_product = Product::find($request->product);
        
        if (!$sold_product || !$sold_product->purchase) {
            return redirect()->back()->with('error', 'Product not found or has no purchase record.');
        }
        
        $purchased_item = Purchase::find($sold_product->purchase->id);
        
        // Detectar tipo de venta
        $sale_type = 'sale'; // por defecto
        if ($request->origin_municipality !== $request->destination_municipality) {
            $sale_type = 'sale'; // Venta entre municipios
        }
        
        // ✅ CALCULAR STOCK DISPONIBLE INCLUYENDO REINGRESOS
        $already_sold = Sale::where('product_id', $sold_product->id)->sum('quantity');
        $transferred_in = \App\Models\InventoryAdjustment::where('product_id', $sold_product->id)
            ->where('type', 'transfer_in')->sum('quantity');
        
        // ✅ NUEVO: Obtener reingresos
        $reingresos = \App\Models\StockReingreso::where('purchase_id', $sold_product->purchase_id)->sum('quantity');
        
        // Si es el mismo producto, excluir esta venta actual del cálculo
        if ($sale->product_id == $request->product) {
            $already_sold = Sale::where('product_id', $sold_product->id)
                               ->where('id', '!=', $sale->id)
                               ->sum('quantity');
        }
        
        // Calcular disponibilidad usando la misma lógica
        if ($transferred_in > 0) {
            // PRODUCTO TRANSFERIDO - SOLO cuenta las transferencias (reingresos no aplican)
            $available_stock = $transferred_in - $already_sold;
        } else {
            // PRODUCTO ORIGINAL - cuenta la compra base + reingresos
            $available_stock = $purchased_item->quantity + $reingresos - $already_sold;
        }
        
        if ($request->quantity > $available_stock) {
            return redirect()->back()->with('error', 'Insufficient stock. Available quantity: ' . $available_stock);
        }

        // Calcular precio total del item
        $total_price = ($request->quantity) * ($sold_product->price);
        
        // Actualizar venta
        $sale->update([
            'product_id' => $request->product,
            'customer_id' => $request->customer_id,
            'quantity' => $request->quantity,
            'total_price' => $total_price,
            'sale_group_id' => $request->sale_group_id,
            'origin_municipality' => $request->origin_municipality,
            'destination_municipality' => $request->destination_municipality,
            'sale_type' => $sale_type,
        ]);

        $notification = notify("Sale has been updated successfully");
        
        // ✅ VERIFICAR STOCK BAJO DESPUÉS DE LA ACTUALIZACIÓN INCLUYENDO REINGRESOS
        $already_sold_after = Sale::where('product_id', $sold_product->id)->sum('quantity');
        $transferred_in_after = \App\Models\InventoryAdjustment::where('product_id', $sold_product->id)
            ->where('type', 'transfer_in')->sum('quantity');
        $reingresos_after = \App\Models\StockReingreso::where('purchase_id', $sold_product->purchase_id)->sum('quantity');
        
        if ($transferred_in_after > 0) {
            $remaining = $transferred_in_after - $already_sold_after;
        } else {
            $remaining = $purchased_item->quantity + $reingresos_after - $already_sold_after;
        }
        
        if($remaining <= 1 && $remaining > 0){
            event(new PurchaseOutStock($purchased_item));
            $notification = notify("Product is running out of stock!");
        }
        
        return redirect()->route('sales.index')->with($notification);
    }

    /**
     * Generate sales reports index
     *
     * @return \Illuminate\Http\Response
     */
    public function reports(Request $request){
        $title = 'sales reports';
        return view('admin.sales.reports',compact(
            'title'
        ));
    }

    /**
     * Generate sales report form post
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function generateReport(Request $request){
        $this->validate($request,[
            'from_date' => 'required',
            'to_date' => 'required',
        ]);
        $title = 'sales reports';
        $sales = Sale::with(['product.purchase', 'customer'])
                    ->whereBetween(DB::raw('DATE(created_at)'), array($request->from_date, $request->to_date))
                    ->get();
        return view('admin.sales.reports',compact(
            'sales','title'
        ));
    }

    public function invoiceGroup($sale_group_id)
    {
        $sales = Sale::with(['product.purchase', 'customer'])
                   ->where('sale_group_id', $sale_group_id)
                   ->get();

        if ($sales->isEmpty()) {
            abort(404, 'Grupo de ventas no encontrado');
        }

        $data = [
            'sales' => $sales,
            'customer' => $sales->first()->customer,
            'created_at' => $sales->first()->created_at,
            'total_price' => $sales->sum('total_price'),
            'sale_group_id' => $sale_group_id
        ];

        // Siempre devuelve PDF
        $pdf = Pdf::loadView('admin.sales.invoice-group', $data);
        return $pdf->download('factura-'.$sale_group_id.'.pdf');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    // MÉTODO 1: Eliminar venta individual (AJAX)
   public function destroy(Request $request)  
{     
    DB::beginTransaction();     
    try {
        // ✅ VALIDAR QUE LLEGUE EL ID
        if (!$request->has('id') || empty($request->id)) {
            return response()->json([
                'success' => false,
                'message' => 'ID de venta no proporcionado'
            ], 400);
        }

        // ✅ BUSCAR INCLUYENDO SOFT DELETED
        $sale = Sale::withTrashed()
                    ->with(['product.purchase'])
                    ->find($request->id);
        
        // ✅ VERIFICAR SI EXISTE
        if (!$sale) {
            return response()->json([
                'success' => false,
                'message' => 'Venta no encontrada'
            ], 404);
        }

        // ✅ VERIFICAR SI YA FUE ELIMINADA
        if ($sale->trashed()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta venta ya fue eliminada previamente'
            ], 410);
        }
        
        // Guardar datos importantes antes de eliminar         
        $productId = $sale->product_id;         
        $quantitySold = $sale->quantity;         
        $saleGroupId = $sale->sale_group_id;
        
        // Verificar si es una venta entre municipios diferentes
        if ($sale->sale_type === 'sale' && 
            $sale->origin_municipality && 
            $sale->destination_municipality && 
            $sale->origin_municipality !== $sale->destination_municipality) {
            
            \Log::info('Procesando eliminación de venta inter-municipal', [
                'sale_id' => $sale->id,
                'origin' => $sale->origin_municipality,
                'destination' => $sale->destination_municipality,
                'quantity' => $sale->quantity
            ]);

            // Buscar el producto en el municipio de destino
            $destinationProduct = Product::where('purchase_id', $sale->product->purchase_id)
                ->where('municipality', $sale->destination_municipality)
                ->first();

            if ($destinationProduct) {
                // Eliminar los ajustes de inventario relacionados con esta venta específica
                $transferOutAdjustment = InventoryAdjustment::where('product_id', $sale->product_id)
                    ->where('type', 'transfer_out')
                    ->where('quantity', $sale->quantity)
                    ->where('created_at', '>=', $sale->created_at->subMinutes(5))
                    ->where('created_at', '<=', $sale->created_at->addMinutes(5))
                    ->first();

                $transferInAdjustment = InventoryAdjustment::where('product_id', $destinationProduct->id)
                    ->where('type', 'transfer_in')
                    ->where('quantity', $sale->quantity)
                    ->where('created_at', '>=', $sale->created_at->subMinutes(5))
                    ->where('created_at', '<=', $sale->created_at->addMinutes(5))
                    ->first();

                // Eliminar los ajustes de inventario
                if ($transferOutAdjustment) {
                    $transferOutAdjustment->delete();
                }

                if ($transferInAdjustment) {
                    $transferInAdjustment->delete();
                }

                // Limpiar caché del producto de destino también
                \Cache::forget("product_stock_{$destinationProduct->id}");
            }
        }
        
        // ELIMINAR LA VENTA
        $sale->delete();
        
        // Limpiar caché
        \Cache::forget("product_stock_{$productId}");
        
        // Calcular stock disponible dinámicamente        
        $product = Product::with(['purchase', 'sales'])->find($productId);         
        $remainingStock = $product ? $product->availableQuantity : 0;                  
        
        // Verificar si es la última venta del grupo (SOLO ACTIVAS)
        $remainingSales = Sale::active()
                             ->where('sale_group_id', $saleGroupId)
                             ->count();
        
        DB::commit();
        
        return response()->json([             
            'success' => true,             
            'message' => $remainingSales > 0                  
                ? 'Venta eliminada correctamente'                 
                : 'Última venta del grupo eliminada',             
            'remaining_stock' => $remainingStock,             
            'remaining_sales' => $remainingSales,
            'deleted_quantity' => $quantitySold
        ]);
              
    } catch (\Exception $e) {         
        DB::rollBack();         
        \Log::error("Error eliminando venta: ".$e->getMessage(), [
            'request_id' => $request->id,
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([             
            'success' => false,             
            'message' => 'Error crítico: '.$e->getMessage()         
        ], 500);     
    } 
}

   
 public function destroyGroup(Request $request)
{
    \Log::info('🗑️ Iniciando eliminación de grupo', ['data' => $request->all()]);

    $validated = $request->validate([
        'sale_group_id' => 'required|string|max:100',
        'customer_id' => 'required|integer|exists:customers,id'
    ]);

    try {
        \DB::beginTransaction();

        // ✅ 1. Obtener SOLO ventas activas (no soft deleted)
        $sales = Sale::active() // ✅ USAR SCOPE
            ->with(['product.purchase'])
            ->where('sale_group_id', $validated['sale_group_id'])
            ->where('customer_id', $validated['customer_id'])
            ->get();

        if ($sales->isEmpty()) {
            \Log::warning('⚠️ No se encontraron ventas activas', $validated);
            \DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron ventas activas para este grupo/cliente'
            ], 404);
        }

        \Log::info('✅ Ventas encontradas', ['count' => $sales->count()]);

        $productIds = collect();
        $productsToDelete = collect();

        // 2. Procesar cada venta
        foreach ($sales as $sale) {
            $productIds->push($sale->product_id);

            // Verificar ventas inter-municipales
            if ($sale->sale_type === 'sale' && 
                $sale->origin_municipality && 
                $sale->destination_municipality && 
                $sale->origin_municipality !== $sale->destination_municipality) {
                
                \Log::info('🔄 Procesando venta inter-municipal', [
                    'sale_id' => $sale->id,
                    'origin' => $sale->origin_municipality,
                    'destination' => $sale->destination_municipality
                ]);

                $destinationProduct = Product::where('purchase_id', $sale->product->purchase_id)
                    ->where('municipality', $sale->destination_municipality)
                    ->first();

                if ($destinationProduct) {
                    // Verificar si tiene ventas propias
                    $destinationSalesCount = Sale::active()
                        ->where('product_id', $destinationProduct->id)
                        ->count();
                    
                    if ($destinationSalesCount == 0) {
                        $productsToDelete->push($destinationProduct);
                    }

                    // Eliminar ajustes de inventario
                    InventoryAdjustment::where('product_id', $sale->product_id)
                        ->where('type', 'transfer_out')
                        ->where('quantity', $sale->quantity)
                        ->where('created_at', '>=', $sale->created_at->subMinutes(10))
                        ->where('created_at', '<=', $sale->created_at->addMinutes(10))
                        ->delete();

                    InventoryAdjustment::where('product_id', $destinationProduct->id)
                        ->where('type', 'transfer_in')
                        ->where('quantity', $sale->quantity)
                        ->where('created_at', '>=', $sale->created_at->subMinutes(10))
                        ->where('created_at', '<=', $sale->created_at->addMinutes(10))
                        ->delete();

                    $productIds->push($destinationProduct->id);
                }
            }

            // Eliminar la venta
            $sale->delete();
            \Log::info('✅ Venta eliminada', ['sale_id' => $sale->id]);
        }

        // 3. Eliminar productos duplicados sin ventas
        foreach ($productsToDelete as $productToDelete) {
            $salesCount = Sale::active()->where('product_id', $productToDelete->id)->count();
            if ($salesCount == 0) {
                InventoryAdjustment::where('product_id', $productToDelete->id)->delete();
                $productToDelete->delete();
                \Log::info('🗑️ Producto duplicado eliminado', ['product_id' => $productToDelete->id]);
            }
        }

        // 4. Limpiar caché
        foreach ($productIds->unique() as $productId) {
            \Cache::forget("product_stock_{$productId}");
        }

        \DB::commit();

        \Log::info('🎉 Eliminación completada', [
            'group_id' => $validated['sale_group_id'],
            'total_sales' => $sales->count(),
            'deleted_products' => $productsToDelete->count()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Se eliminaron ' . $sales->count() . ' ventas correctamente' . 
                        ($productsToDelete->count() > 0 ? ' y ' . $productsToDelete->count() . ' productos duplicados' : ''),
            'deleted_count' => $sales->count()
        ]);

    } catch (\Exception $e) {
        \DB::rollBack();
        \Log::error('❌ Error crítico', [
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Error del servidor: ' . $e->getMessage()
        ], 500);
    }
}


}
