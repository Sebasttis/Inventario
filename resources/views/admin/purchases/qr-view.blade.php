@extends('admin.layouts.app')

@section('content')
<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Header -->
            <div class="card shadow-lg mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="mb-0">
                            <i class="fas fa-qrcode mr-2"></i>
                            Información del Lote: {{ $purchase->batch_number }}
                        </h3>
                        <a href="{{ route('purchases.index') }}" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Volver
                        </a>
                    </div>
                </div>
            </div>

            <!-- Imagen del producto -->
            @if($purchase->image)
            <div class="text-center mb-4">
                <img src="{{ asset('storage/purchases/'.$purchase->image) }}" 
                     alt="{{ $purchase->product }}" 
                     class="img-fluid rounded shadow-lg"
                     style="max-height: 300px;">
            </div>
            @endif

            <div class="row">
                <!-- Información General -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-primary">
                        <div class="card-body">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-info-circle mr-2"></i>Información General
                            </h5>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="font-weight-bold" width="40%">Lote:</td>
                                    <td><span class="badge badge-primary">{{ $purchase->batch_number }}</span></td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Producto:</td>
                                    <td>{{ $purchase->product }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Marca:</td>
                                    <td>{{ $purchase->marca ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Serie:</td>
                                    <td>{{ $purchase->serie ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Categoría:</td>
                                    <td><span class="badge badge-info">{{ $purchase->category->name ?? 'N/A' }}</span></td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Nivel de Riesgo:</td>
                                    <td>
                                        @php
                                            $riesgoClass = 'secondary';
                                            if($purchase->riesgo == 'Alto') $riesgoClass = 'danger';
                                            elseif($purchase->riesgo == 'Medio') $riesgoClass = 'warning';
                                            elseif($purchase->riesgo == 'Bajo') $riesgoClass = 'success';
                                        @endphp
                                        <span class="badge badge-{{ $riesgoClass }}">{{ $purchase->riesgo ?? 'N/A' }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Información Farmacéutica -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-info">
                        <div class="card-body">
                            <h5 class="text-info mb-3">
                                <i class="fas fa-flask mr-2"></i>Información Farmacéutica
                            </h5>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="font-weight-bold" width="50%">Concentración:</td>
                                    <td>{{ $purchase->concentracion ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Forma Farmacéutica:</td>
                                    <td>{{ $purchase->forma_farmaceutica ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Presentación:</td>
                                    <td>{{ $purchase->presentacion_comercial ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Unidad de Medida:</td>
                                    <td>{{ $purchase->unidad_medida ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Registro Sanitario:</td>
                                    <td><small>{{ $purchase->registro_sanitario ?? 'N/A' }}</small></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Stock y Movimientos -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-success">
                        <div class="card-body">
                            <h5 class="text-success mb-3">
                                <i class="fas fa-warehouse mr-2"></i>Stock y Movimientos
                            </h5>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="font-weight-bold" width="50%">Cantidad Original:</td>
                                    <td>{{ $purchase->quantity }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Reingresos:</td>
                                    <td class="text-success">+{{ $totalReingresos }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Cantidad Total:</td>
                                    <td class="font-weight-bold">{{ $totalQuantity }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Vendido:</td>
                                    <td class="text-danger">-{{ $sold }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Disponible:</td>
                                    <td>
                                        @php
                                            $percentage = $totalQuantity > 0 ? round(($available/$totalQuantity)*100, 1) : 0;
                                            $stockClass = 'success';
                                            if($percentage < 20) $stockClass = 'danger';
                                            elseif($percentage < 50) $stockClass = 'warning';
                                        @endphp
                                        <span class="badge badge-{{ $stockClass }} font-weight-bold">
                                            {{ $available }} ({{ $percentage }}%)
                                        </span>
                                    </td>
                                </tr>
                            </table>
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar bg-{{ $stockClass }}" role="progressbar" 
                                     style="width: {{ $percentage }}%" 
                                     aria-valuenow="{{ $percentage }}" 
                                     aria-valuemin="0" aria-valuemax="100">
                                    {{ $percentage }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vencimiento y Estado -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-{{ $daysToExpiry < 0 ? 'danger' : ($daysToExpiry <= 90 ? 'danger' : ($daysToExpiry <= 180 ? 'warning' : 'success')) }}">
                        <div class="card-body">
                            <h5 class="text-{{ $daysToExpiry < 0 ? 'danger' : ($daysToExpiry <= 90 ? 'danger' : ($daysToExpiry <= 180 ? 'warning' : 'success')) }} mb-3">
                                <i class="fas fa-calendar-times mr-2"></i>Vencimiento y Estado
                            </h5>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="font-weight-bold" width="50%">Fecha de Vencimiento:</td>
                                    <td>{{ $purchase->expiry_date->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Días Restantes:</td>
                                    <td class="font-weight-bold">
                                        @if($daysToExpiry < 0)
                                            <span class="text-danger">Caducado hace {{ abs($daysToExpiry) }} días</span>
                                        @else
                                            <span class="text-{{ $daysToExpiry <= 90 ? 'danger' : ($daysToExpiry <= 180 ? 'warning' : 'success') }}">
                                                {{ $daysToExpiry }} días
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Vida Útil Original:</td>
                                    <td>{{ $purchase->vida_util_original }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Vida Útil Restante:</td>
                                    <td>{{ $purchase->vida_util_calculada }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Proveedor y Costos -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-warning">
                        <div class="card-body">
                            <h5 class="text-warning mb-3">
                                <i class="fas fa-truck mr-2"></i>Proveedor y Costos
                            </h5>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="font-weight-bold" width="50%">Proveedor:</td>
                                    <td><span class="badge badge-secondary">{{ $purchase->supplier->name ?? 'N/A' }}</span></td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Precio Unitario:</td>
                                    <td class="text-success font-weight-bold">${{ number_format($purchase->cost_price, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Valor Total Stock:</td>
                                    <td class="text-success font-weight-bold">${{ number_format($purchase->cost_price * $available, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Fecha de Registro:</td>
                                    <td>{{ $purchase->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Notas -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow border-left-secondary">
                        <div class="card-body">
                            <h5 class="text-secondary mb-3">
                                <i class="fas fa-sticky-note mr-2"></i>Notas y Observaciones
                            </h5>
                            <div class="alert alert-light mb-0">
                                <p class="mb-0">{{ $purchase->notes ?? 'Sin notas' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.border-left-primary { border-left: 4px solid #2c5aa0 !important; }
.border-left-info { border-left: 4px solid #17a2b8 !important; }
.border-left-success { border-left: 4px solid #28a745 !important; }
.border-left-warning { border-left: 4px solid #ffc107 !important; }
.border-left-danger { border-left: 4px solid #dc3545 !important; }
.border-left-secondary { border-left: 4px solid #6c757d !important; }
</style>
@endsection
