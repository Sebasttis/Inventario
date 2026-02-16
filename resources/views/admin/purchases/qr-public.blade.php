<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lote {{ $data['batch_number'] }} - Información del Producto</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-blue: #2c5aa0;
            --light-blue: #e3f2fd;
        }
        
        body {
            background: linear-gradient(135deg, var(--light-blue) 0%, #ffffff 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            min-height: 100vh;
        }
        
        .qr-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(44, 90, 160, 0.15);
            overflow: hidden;
        }
        
        .qr-header {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #1976d2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .qr-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .qr-body {
            padding: 30px;
        }
        
        .info-card {
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .info-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .info-card h6 {
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-blue);
            color: var(--primary-blue);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #6c757d;
            flex: 0 0 45%;
        }
        
        .info-value {
            color: #212529;
            text-align: right;
            flex: 0 0 55%;
        }
        
        .product-image {
            max-width: 250px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin: 0 auto 20px;
            display: block;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: #212529; }
        .badge-danger { background: #dc3545; color: white; }
        .badge-info { background: #17a2b8; color: white; }
        .badge-secondary { background: #6c757d; color: white; }
        
        .qr-footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .notes-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        @media print {
            body {
                background: white;
            }
            .qr-container {
                box-shadow: none;
            }
        }
        
        @media (max-width: 768px) {
            .qr-header h1 {
                font-size: 1.4rem;
            }
            
            .qr-body {
                padding: 20px;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-label, .info-value {
                flex: 1;
            }
            
            .info-value {
                text-align: left;
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="qr-container">
        <!-- Header -->
        <div class="qr-header">
            <h1>
                <i class="fas fa-qrcode mr-2"></i>
                Información Completa del Lote
            </h1>
            <p class="mb-0">
                <span class="badge badge-light" style="font-size: 1.2rem; padding: 10px 20px;">
                    {{ $data['batch_number'] }}
                </span>
            </p>
        </div>
        
        <!-- Body -->
        <div class="qr-body">
            <!-- Imagen del producto -->
            @if($data['image'])
            <img src="{{ $data['image'] }}" alt="{{ $data['product'] }}" class="product-image">
            @endif
            
            <div class="row">
                <!-- 📋 INFORMACIÓN GENERAL -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-info-circle mr-2"></i>Información General</h6>
                        <div class="info-row">
                            <span class="info-label">Lote:</span>
                            <span class="info-value">
                                <span class="badge badge-primary">{{ $data['batch_number'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Producto:</span>
                            <span class="info-value"><strong>{{ $data['product'] }}</strong></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Marca:</span>
                            <span class="info-value">{{ $data['marca'] }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Serie:</span>
                            <span class="info-value">
                                <span class="badge badge-secondary">{{ $data['serie'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Categoría:</span>
                            <span class="info-value">
                                <span class="badge badge-info">{{ $data['category'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Nivel de Riesgo:</span>
                            <span class="info-value">
                                <span class="badge badge-{{ $data['riesgo'] === 'Alto' ? 'danger' : ($data['riesgo'] === 'Medio' ? 'warning' : 'success') }}">
                                    <i class="fas fa-shield-alt mr-1"></i>
                                    {{ $data['riesgo'] }}
                                </span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 💊 INFORMACIÓN FARMACÉUTICA -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-flask mr-2"></i>Información Farmacéutica</h6>
                        <div class="info-row">
                            <span class="info-label">Concentración:</span>
                            <span class="info-value">
                                <strong class="text-success">{{ $data['concentracion'] }}</strong>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Forma Farmacéutica:</span>
                            <span class="info-value">
                                <span class="badge badge-info">{{ $data['forma_farmaceutica'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Presentación Comercial:</span>
                            <span class="info-value">{{ $data['presentacion_comercial'] }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Unidad de Medida:</span>
                            <span class="info-value">
                                <span class="badge badge-secondary">{{ $data['unidad_medida'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Registro Sanitario:</span>
                            <span class="info-value">
                                <small class="text-muted">{{ $data['registro_sanitario'] }}</small>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 📦 STOCK Y MOVIMIENTOS -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-warehouse text-success mr-2"></i>Stock y Movimientos</h6>
                        <div class="info-row">
                            <span class="info-label">Cantidad Original:</span>
                            <span class="info-value">
                                <strong>{{ $data['quantity_original'] }}</strong> unidades
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Reingresos:</span>
                            <span class="info-value text-success">
                                <i class="fas fa-plus-circle"></i> 
                                <strong>+{{ $data['total_reingresos'] }}</strong> unidades
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Cantidad Total:</span>
                            <span class="info-value">
                                <strong class="text-primary">{{ $data['total_quantity'] }}</strong> unidades
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Vendido:</span>
                            <span class="info-value text-danger">
                                <i class="fas fa-minus-circle"></i> 
                                <strong>-{{ $data['sold'] }}</strong> unidades
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Stock Disponible:</span>
                            <span class="info-value">
                                <span class="badge badge-{{ $data['available'] > 50 ? 'success' : ($data['available'] > 20 ? 'warning' : 'danger') }}" 
                                      style="font-size: 1.1rem; padding: 8px 15px;">
                                    <i class="fas fa-box mr-1"></i>
                                    {{ $data['available'] }} unidades
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Porcentaje Disponible:</span>
                            <span class="info-value">
                                @php
                                    $percentage = $data['total_quantity'] > 0 ? round(($data['available']/$data['total_quantity'])*100, 1) : 0;
                                @endphp
                                <strong class="text-{{ $percentage > 50 ? 'success' : ($percentage > 20 ? 'warning' : 'danger') }}">
                                    {{ $percentage }}%
                                </strong>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 📅 VENCIMIENTO Y VIDA ÚTIL -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-calendar-times text-{{ $data['status_class'] }} mr-2"></i>Vencimiento y Vida Útil</h6>
                        <div class="info-row">
                            <span class="info-label">Fecha de Vencimiento:</span>
                            <span class="info-value">
                                <strong class="text-{{ $data['status_class'] }}">
                                    <i class="fas fa-calendar-alt mr-1"></i>
                                    {{ $data['expiry_date'] }}
                                </strong>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Días Restantes:</span>
                            <span class="info-value text-{{ $data['status_class'] }}">
                                <strong style="font-size: 1.1rem;">
                                    <i class="fas fa-clock mr-1"></i>
                                    {{ $data['days_to_expiry'] }} días
                                </strong>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Vida Útil Original:</span>
                            <span class="info-value">
                                <span class="badge badge-secondary">{{ $data['vida_util_original'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Vida Útil Restante:</span>
                            <span class="info-value">
                                <span class="badge badge-{{ $data['status_class'] }}">{{ $data['vida_util_calculada'] }}</span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Estado del Lote:</span>
                            <span class="info-value">
                                <span class="status-badge badge-{{ $data['status_class'] }}">
                                    <i class="fas fa-{{ $data['status_icon'] }} mr-1"></i>
                                    {{ $data['status'] }}
                                </span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 🚚 PROVEEDOR Y COSTOS -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-truck text-warning mr-2"></i>Proveedor y Costos</h6>
                        <div class="info-row">
                            <span class="info-label">Proveedor:</span>
                            <span class="info-value">
                                <span class="badge badge-secondary">
                                    <i class="fas fa-building mr-1"></i>
                                    {{ $data['supplier'] }}
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Precio Unitario:</span>
                            <span class="info-value text-success">
                                <strong style="font-size: 1.1rem;">
                                    <i class="fas fa-dollar-sign mr-1"></i>
                                    ${{ $data['cost_price'] }}
                                </strong>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Valor Total Stock:</span>
                            <span class="info-value text-success">
                                @php
                                    $totalValue = floatval(str_replace(',', '', $data['cost_price'])) * $data['available'];
                                @endphp
                                <strong style="font-size: 1.1rem;">
                                    <i class="fas fa-money-bill-wave mr-1"></i>
                                    ${{ number_format($totalValue, 2) }}
                                </strong>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Fecha de Registro:</span>
                            <span class="info-value">
                                <i class="fas fa-calendar-plus mr-1"></i>
                                {{ $data['created_at'] }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 📝 NOTAS Y OBSERVACIONES -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h6><i class="fas fa-sticky-note text-info mr-2"></i>Notas y Observaciones</h6>
                        <div class="notes-section">
                            @if($data['notes'] && $data['notes'] !== 'Sin notas')
                                <p class="mb-0">
                                    <i class="fas fa-comment-dots mr-2 text-info"></i>
                                    {{ $data['notes'] }}
                                </p>
                            @else
                                <p class="mb-0 text-muted text-center">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    No hay notas registradas para este lote
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- 📊 RESUMEN VISUAL -->
            <div class="info-card mt-4" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                <h6 class="text-center mb-3">
                    <i class="fas fa-chart-pie mr-2"></i>
                    Resumen del Lote
                </h6>
                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-white rounded">
                            <i class="fas fa-box fa-2x text-primary mb-2"></i>
                            <h5 class="mb-0">{{ $data['total_quantity'] }}</h5>
                            <small class="text-muted">Total Unidades</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-white rounded">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h5 class="mb-0">{{ $data['available'] }}</h5>
                            <small class="text-muted">Disponibles</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-white rounded">
                            <i class="fas fa-shopping-cart fa-2x text-danger mb-2"></i>
                            <h5 class="mb-0">{{ $data['sold'] }}</h5>
                            <small class="text-muted">Vendidas</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-white rounded">
                            <i class="fas fa-clock fa-2x text-{{ $data['status_class'] }} mb-2"></i>
                            <h5 class="mb-0">{{ $data['days_to_expiry'] }}</h5>
                            <small class="text-muted">Días Restantes</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="qr-footer">
            <p class="mb-2">
                <i class="fas fa-calendar mr-2"></i>
                <strong>Fecha de Registro:</strong> {{ $data['created_at'] }}
            </p>
            <p class="mb-2">
                <i class="fas fa-qrcode mr-2"></i>
                <strong>Código de Lote:</strong> {{ $data['batch_number'] }}
            </p>
            <p class="mb-0">
                <i class="fas fa-shield-alt mr-2"></i>
                Sistema de Gestión Farmacéutica - Información Verificada
            </p>
            <hr style="margin: 15px 0; border-color: #dee2e6;">
            <small class="text-muted">
                Documento generado automáticamente el {{ now()->format('d/m/Y H:i:s') }}
            </small>
        </div>
    </div>


</body>
</html>
