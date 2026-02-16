{{-- resources/views/admin/stock-reingresos/create.blade.php --}}

@extends('admin.layouts.app')

@push('page-css')
<style>
    .product-info-card {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
    }
    .info-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        padding-bottom: 5px;
        border-bottom: 1px solid #eee;
    }
    .info-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
    }
    .info-label {
        font-weight: 600;
        color: #495057;
    }
    .info-value {
        color: #28a745;
        font-weight: 500;
    }
    .stock-warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        color: #856404;
        padding: 10px;
        border-radius: 5px;
        margin: 10px 0;
    }
    .stock-good {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
        padding: 10px;
        border-radius: 5px;
        margin: 10px 0;
    }
</style>
@endpush

@push('page-header')
<div class="col-sm-12">
    <h3 class="page-title">Nuevo Reingreso de Stock</h3>
    <ul class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{route('dashboard')}}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{route('stock-reingresos.index')}}">Reingresos</a></li>
        <li class="breadcrumb-item active">Nuevo Reingreso</li>
    </ul>
</div>
@endpush

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="post" action="{{route('stock-reingresos.store')}}" autocomplete="off">
                    @csrf
                    
                    <!-- Selección de Producto -->
                    <div class="form-group">
                        <label>Seleccionar Producto <span class="text-danger">*</span></label>
                        <select class="form-control select2" name="purchase_id" id="purchase_id" required>
                            <option value="">-- Seleccionar Producto --</option>
                            @foreach($purchases as $purchase)
                                <option value="{{$purchase->id}}" 
                                        data-batch="{{$purchase->batch_number}}"
                                        data-product="{{$purchase->product}}"
                                        {{old('purchase_id') == $purchase->id ? 'selected' : ''}}>
                                    {{$purchase->batch_number}} - {{$purchase->product}}
                                    @if($purchase->category)
                                        ({{$purchase->category->name}})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Busca por lote o nombre del producto</small>
                    </div>

                    <!-- Información del Producto (se carga dinámicamente) -->
                    <div id="product-info" style="display: none;">
                        <div class="product-info-card">
                            <h6><i class="fas fa-info-circle"></i> Información del Producto</h6>
                            <div id="product-details">
                                <!-- Se carga vía AJAX -->
                            </div>
                        </div>
                    </div>

                    <!-- Datos del Reingreso -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Cantidad a Reingresar <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="quantity" 
                                       value="{{old('quantity')}}" min="1" required>
                                <small class="text-muted">Cantidad que se sumará al stock actual</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Precio de Costo (Opcional)</label>
                                <input type="number" class="form-control" name="cost_price" 
                                       value="{{old('cost_price')}}" step="0.01" min="0">
                                <small class="text-muted">Precio de costo de este reingreso</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Referencia (Opcional)</label>
                        <input type="text" class="form-control" name="reference" 
                               value="{{old('reference')}}" placeholder="Ej: Factura #123, Devolución, etc.">
                    </div>

                    <div class="form-group">
                        <label>Motivo del Reingreso</label>
                        <textarea class="form-control" name="reason" rows="3" 
                                  placeholder="Describe el motivo del reingreso (devolución, compra adicional, corrección, etc.)">{{old('reason')}}</textarea>
                    </div>

                    <div class="submit-section">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus-circle"></i> Registrar Reingreso
                        </button>
                        <a href="{{route('stock-reingresos.index')}}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-question-circle"></i> ¿Qué es un Reingreso?</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Un reingreso permite agregar cantidad adicional a un producto existente sin crear un nuevo lote.
                </p>
                
                <h6>Casos de uso:</h6>
                <ul class="text-sm">
                    <li>Devoluciones de clientes</li>
                    <li>Compras adicionales del mismo lote</li>
                    <li>Correcciones de inventario</li>
                    <li>Productos encontrados</li>
                </ul>

                <div class="alert alert-warning">
                    <small>
                        <i class="fas fa-exclamation-triangle"></i>
                        El reingreso se suma al stock disponible inmediatamente.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('page-js')
<script>
$(document).ready(function() {
    // Inicializar Select2
    $('.select2').select2({
        placeholder: "-- Seleccionar Producto --",
        allowClear: true
    });

    // Cargar información del producto cuando se selecciona
    $('#purchase_id').on('change', function() {
        var purchaseId = $(this).val();
        
        if (purchaseId) {
            $('#product-info').show();
            $('#product-details').html(`
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin"></i> Cargando información...
                </div>
            `);

            $.ajax({
                url: "{{route('stock-reingresos.get-product-info', ':id')}}".replace(':id', purchaseId),
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        var data = response.data;
                        var stockStatus = '';
                        
                        if (data.available_quantity <= 0) {
                            stockStatus = '<div class="stock-warning"><i class="fas fa-exclamation-triangle"></i> Stock agotado</div>';
                        } else if (data.available_quantity <= 5) {
                            stockStatus = '<div class="stock-warning"><i class="fas fa-exclamation-circle"></i> Stock bajo</div>';
                        } else {
                            stockStatus = '<div class="stock-good"><i class="fas fa-check-circle"></i> Stock disponible</div>';
                        }

                        $('#product-details').html(`
                            <div class="info-item">
                                <span class="info-label">Lote:</span>
                                <span class="info-value">${data.batch_number}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Producto:</span>
                                <span class="info-value">${data.product}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Categoría:</span>
                                <span class="info-value">${data.category}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Cantidad Original:</span>
                                <span class="info-value">${data.original_quantity}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Vendido:</span>
                                <span class="info-value">${data.sold_quantity}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Reingresos Previos:</span>
                                <span class="info-value">+${data.reingresos_quantity}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Stock Actual:</span>
                                <span class="info-value"><strong>${data.available_quantity}</strong></span>
                            </div>
                            ${stockStatus}
                        `);

                        // Sugerir precio de costo
                        if (data.cost_price) {
                            $('input[name="cost_price"]').attr('placeholder', 'Sugerido: $' + data.cost_price);
                        }
                    }
                },
                error: function() {
                    $('#product-details').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            Error al cargar la información del producto
                        </div>
                    `);
                }
            });
        } else {
            $('#product-info').hide();
        }
    });

    // Validación del formulario
    $('form').on('submit', function(e) {
        var quantity = parseInt($('input[name="quantity"]').val());
        
        if (!quantity || quantity <= 0) {
            e.preventDefault();
            Swal.fire('Error', 'La cantidad debe ser mayor a 0', 'error');
            return false;
        }

        if (!$('#purchase_id').val()) {
            e.preventDefault();
            Swal.fire('Error', 'Debe seleccionar un producto', 'error');
            return false;
        }
    });
});
</script>
@endpush
