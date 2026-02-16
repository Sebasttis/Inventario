@extends('admin.layouts.app')

<x-assets.datatables />

@push('page-css')
<style>
    /* Variables de colores profesionales */
    :root {
        --primary-blue: #2c5aa0;
        --light-blue: #e3f2fd;
        --medium-blue: #1976d2;
        --dark-blue: #1565c0;
        --accent-blue: #42a5f5;
        --gray-light: #f8f9fa;
        --gray-medium: #6c757d;
        --success: #28a745;
        --warning: #ffc107;
        --danger: #dc3545;
        --orange: #fd7e14;
    }

    /* Mejoras visuales generales */
    body {
        background-color: var(--gray-light);
    }

    .batch-number {
        font-weight: 600;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        cursor: pointer;
        transition: all 0.2s ease;
        color: var(--primary-blue);
    }
    
    .batch-number:hover {
        color: var(--dark-blue);
        text-decoration: none;
    }
    
    /* Badges profesionales */
    .badge {
        font-size: 0.75em;
        padding: 0.4em 0.7em;
        border-radius: 6px;
        font-weight: 500;
        letter-spacing: 0.3px;
    }
    
    .badge-expired {
        background-color: var(--danger);
        color: white;
    }
    
    .badge-near-expiry {
        background-color: var(--warning);
        color: #212529;
    }
    
    .badge-active {
        background-color: var(--success);
        color: white;
    }
    
    /* Stock info profesional */
    .stock-info {
        font-size: 0.85em;
        padding: 0.5rem 0.75rem;
        border-radius: 8px;
        background: white;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
    }
    
    .stock-critical { 
        color: var(--danger);
        border-left: 4px solid var(--danger);
        background: #fff5f5;
    }
    
    .stock-low { 
        color: var(--orange);
        border-left: 4px solid var(--orange);
        background: #fff8e1;
    }
    
    .stock-good { 
        color: var(--success);
        border-left: 4px solid var(--success);
        background: #f3f8f3;
    }

    /* Estilos para la nueva semaforización */
    .text-orange {
        color: var(--orange) !important;
    }
    
    /* Tabla profesional */
    .table-responsive {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(44, 90, 160, 0.08);
        overflow: hidden;
    }
    
    .table {
        margin-bottom: 0;
        font-size: 0.875rem;
    }
    
    .table th {
        background: linear-gradient(135deg, var(--primary-blue) 0%, var(--medium-blue) 100%);
        color: white;
        font-weight: 600;
        font-size: 0.8rem;
        padding: 16px 12px;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        position: sticky;
        top: 0;
        z-index: 10;
        white-space: nowrap;
        vertical-align: middle;
    }
    
    .table td {
        padding: 14px 12px;
        vertical-align: middle;
        border-top: 1px solid #f1f3f4;
        transition: background-color 0.2s ease;
        white-space: nowrap;
        font-size: 0.8em;
    }
    
    .table tbody tr {
        transition: all 0.2s ease;
    }
    
    .table tbody tr:hover {
        background: var(--light-blue);
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(44, 90, 160, 0.1);
    }
    
    /* Botones profesionales */
    .btn {
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.2s ease;
        letter-spacing: 0.3px;
    }
    
    .btn-primary {
        background: var(--primary-blue);
        border-color: var(--primary-blue);
        box-shadow: 0 2px 4px rgba(44, 90, 160, 0.2);
    }
    
    .btn-primary:hover {
        background: var(--dark-blue);
        border-color: var(--dark-blue);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(44, 90, 160, 0.3);
    }
    
    .btn-outline-primary {
        color: var(--primary-blue);
        border-color: var(--primary-blue);
    }
    
    .btn-outline-primary:hover,
    .btn-outline-primary.active {
        background: var(--primary-blue);
        border-color: var(--primary-blue);
    }
    
    .btn-sm {
        padding: 0.4rem 0.8rem;
        font-size: 0.8rem;
        border-radius: 6px;
    }
    
    /* Filtros profesionales */
    .filter-card {
        background: white;
        border: 1px solid #e9ecef;
        box-shadow: 0 2px 8px rgba(44, 90, 160, 0.06);
        border-radius: 12px;
    }
    
    .filter-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
    }
    
    .filter-buttons .btn {
        flex: 0 0 auto;
        min-width: 120px;
        font-size: 0.85rem;
        padding: 0.5rem 1rem;
    }
    
    /* Cards profesionales */
    .card {
        border: none;
        box-shadow: 0 2px 8px rgba(44, 90, 160, 0.08);
        border-radius: 12px;
        background: white;
        transition: all 0.2s ease;
    }
    
    .card:hover {
        box-shadow: 0 4px 16px rgba(44, 90, 160, 0.12);
    }
    
    .card-header {
        background: var(--gray-light);
        border-bottom: 1px solid #e9ecef;
        border-radius: 12px 12px 0 0 !important;
        padding: 1.25rem 1.5rem;
    }
    
    /* Modal profesional */
    .modal-content {
        border-radius: 16px;
        border: none;
        box-shadow: 0 10px 40px rgba(44, 90, 160, 0.15);
    }
    
    .modal-header {
        background: var(--primary-blue);
        color: white;
        border-radius: 16px 16px 0 0;
        border-bottom: none;
        padding: 1.5rem 2rem;
    }
    
    .modal-body {
        padding: 2rem;
    }
    
    .modal-footer {
        border-top: 1px solid #e9ecef;
        padding: 1.25rem 2rem;
    }
    
    /* Page title profesional */
    .page-title {
        color: var(--primary-blue);
        font-weight: 700;
        margin-bottom: 0;
        font-size: 1.75rem;
    }
    
    /* Breadcrumb profesional */
    .breadcrumb {
        background: transparent;
        padding: 0;
        margin-bottom: 0;
    }
    
    .breadcrumb-item a {
        color: var(--gray-medium);
        text-decoration: none;
        transition: color 0.2s ease;
    }
    
    .breadcrumb-item a:hover {
        color: var(--primary-blue);
    }
    
    .breadcrumb-item + .breadcrumb-item::before {
        content: "›";
        color: var(--gray-medium);
        font-weight: 500;
    }
    
    /* Action buttons profesionales */
    .action-buttons {
        display: flex;
        gap: 0.25rem;
        justify-content: center;
    }
    
    .action-buttons .btn {
        border-radius: 8px;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        font-size: 0.85rem;
    }
    
    .btn-info {
        background: var(--accent-blue);
        border-color: var(--accent-blue);
    }
    
    .btn-info:hover {
        background: #1e88e5;
        border-color: #1e88e5;
    }
    
    /* Tooltips profesionales */
    .tooltip-inner {
        background: rgba(44, 90, 160, 0.95);
        border-radius: 6px;
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    /* Responsive profesional */
    @media (max-width: 768px) {
        .filter-buttons {
            justify-content: center;
        }
        
        .filter-buttons .btn {
            min-width: 100px;
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        
        .table th, .table td {
            padding: 10px 8px;
            font-size: 0.8rem;
        }
        
        .page-title {
            font-size: 1.5rem;
        }
        
        .action-buttons .btn {
            width: 32px;
            height: 32px;
            font-size: 0.8rem;
        }
    }
    
    /* Alertas profesionales */
    .alert {
        border-radius: 10px;
        border: none;
        font-weight: 500;
    }
    
    .alert-info {
        background: var(--light-blue);
        color: var(--primary-blue);
    }
    
    /* DataTable profesional */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e9ecef;
        border-radius: 6px;
        padding: 0.375rem 0.75rem;
        transition: border-color 0.2s ease;
    }
    
    .dataTables_wrapper .dataTables_length select:focus,
    .dataTables_wrapper .dataTables_filter input:focus {
        border-color: var(--primary-blue);
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 6px;
        margin: 0 2px;
        transition: all 0.2s ease;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: var(--primary-blue) !important;
        border-color: var(--primary-blue) !important;
        color: white !important;
    }
    
    /* Mejoras en badges específicos */
    .badge-light {
        background: #f8f9fa;
        color: #495057;
        border: 1px solid #e9ecef;
    }
    
    .badge-info {
        background: var(--accent-blue);
        color: white;
    }
    
    .badge-outline-primary {
        background: transparent;
        color: var(--primary-blue);
        border: 1px solid var(--primary-blue);
    }
    
    .badge-outline-info {
        background: transparent;
        color: var(--accent-blue);
        border: 1px solid var(--accent-blue);
    }
    
    .badge-outline-secondary {
        background: transparent;
        color: var(--gray-medium);
        border: 1px solid var(--gray-medium);
    }

    /* Espaciado adicional para el contenido */
    .content-spacing {
        padding-bottom: 3rem;
    }
</style>
@endpush

@push('page-header')
<div class="col-sm-7 col-auto">
    <h3 class="page-title">
        <i class="fas fa-shopping-cart mr-2"></i>
        Gestión de Compras
    </h3>
    <ul class="breadcrumb">
        <li class="breadcrumb-item">
            <a href="{{route('dashboard')}}">
                <i class="fas fa-home"></i> Inicio
            </a>
        </li>
        <li class="breadcrumb-item active">Compras</li>
    </ul>
</div>
<div class="col-sm-5 col">
     <a href="{{route('purchases.create')}}" class="btn btn-primary float-right mt-2">
        <i class="fas fa-plus mr-2"></i> Agregar Nueva
    </a>


     <a href="{{route('purchases.qr-mass-generation')}}" class="btn btn-info float-right mt-2 mr-2">
        <i class="fas fa-qrcode mr-2"></i> Generar QR Masivo
    </a>
   
</div>
@endpush

@section('content')
<div class="row content-spacing">
    <div class="col-md-12">
        
        <!-- Filtros Profesionales -->
        <div class="card mb-4 filter-card">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-lg-10">
                        <div class="filter-buttons">
                            <button type="button" class="btn btn-outline-primary active" id="filter-all">
                                <i class="fas fa-list mr-1"></i> Todos
                            </button>
                            <button type="button" class="btn btn-outline-success" id="filter-active">
                                <i class="fas fa-check-circle mr-1"></i> Activos
                            </button>
                            <button type="button" class="btn btn-outline-warning" id="filter-near-expiry">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Por Vencer
                            </button>
                            <button type="button" class="btn btn-outline-danger" id="filter-expired">
                                <i class="fas fa-times-circle mr-1"></i> Vencidos
                            </button>
                            <button type="button" class="btn btn-outline-danger" id="filter-alto-riesgo">
                                <i class="fas fa-shield-alt mr-1"></i> Alto Riesgo
                            </button>
                            <button type="button" class="btn btn-outline-warning" id="filter-medio-riesgo">
                                <i class="fas fa-shield-alt mr-1"></i> Medio Riesgo
                            </button>
                            <button type="button" class="btn btn-outline-success" id="filter-bajo-riesgo">
                                <i class="fas fa-shield-alt mr-1"></i> Bajo Riesgo
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-2 text-right">
                        <small class="text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            Los lotes se ordenan por fecha de vencimiento
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla Profesional -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-table mr-2 text-primary"></i>
                    Inventario de Lotes
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="purchase-table" class="datatable table table-hover table-center mb-0">
                        <thead>
                            <tr>
                                <th><i class="fas fa-barcode mr-1"></i>Lote</th>
                                <th><i class="fas fa-pills mr-1"></i>P. Act./D. Med/Insumo</th>
                                <th><i class="fas fa-tag mr-1"></i>Marca</th>
                                <th><i class="fas fa-hashtag mr-1"></i>Serie</th>
                                <th><i class="fas fa-folder mr-1"></i>Categoría</th>
                                <th><i class="fas fa-shield-alt mr-1"></i>Riesgo</th>
                                <th><i class="fas fa-flask mr-1"></i>Concentración</th>
                                <th><i class="fas fa-capsules mr-1"></i>Forma Farm.</th>
                                <th><i class="fas fa-box mr-1"></i>Presentación</th>
                                <th><i class="fas fa-ruler mr-1"></i>Unidad</th>
                                <th><i class="fas fa-calendar-alt mr-1"></i>Vida Útil</th>
                                <th><i class="fas fa-certificate mr-1"></i>Reg. Sanitario</th>
                                <th><i class="fas fa-truck mr-1"></i>Proveedor</th>
                                <th><i class="fas fa-dollar-sign mr-1"></i>Precio</th>
                                <th><i class="fas fa-warehouse mr-1"></i>Stock</th>
                                <th><i class="fas fa-calendar-times mr-1"></i>Vencimiento</th>
                                <th><i class="fas fa-sticky-note mr-1"></i>Notas</th>
                                <th class="action-btn"><i class="fas fa-cogs mr-1"></i>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Los datos se cargan vía AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- Modal Profesional -->
<div class="modal fade" id="batchDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle mr-2"></i>
                    Detalles del Lote
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="batchDetailsContent">
                <!-- Contenido dinámico -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

@endsection
@push('page-js')
@push('page-js')
<script>
$(document).ready(function() {
    console.log('✅ Script cargado correctamente');
    
    // ========================================
    // CONFIGURACIÓN DE DATATABLE
    // ========================================
    var table = $('#purchase-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        ajax: {
            url: "{{route('purchases.index')}}",
            data: function(d) {
                d.filter = $('.filter-buttons .btn.active').attr('id').replace('filter-', '');
            },
            complete: function() {
                $('[data-toggle="tooltip"]').tooltip();
            }
        },
        columns: [
            {data: 'batch_number', name: 'batch_number', orderable: true},
            {data: 'product', name: 'product'},
            {data: 'marca', name: 'marca'},
            {data: 'serie', name: 'serie'},
            {data: 'category', name: 'category'},
            {data: 'riesgo', name: 'riesgo'},
            {data: 'concentracion', name: 'concentracion'},
            {data: 'forma_farmaceutica', name: 'forma_farmaceutica'},
            {data: 'presentacion_comercial', name: 'presentacion_comercial'},
            {data: 'unidad_medida', name: 'unidad_medida'},
            {data: 'vida_util', name: 'vida_util'},
            {data: 'registro_sanitario', name: 'registro_sanitario'},
            {data: 'supplier', name: 'supplier'},
            {data: 'cost_price', name: 'cost_price'},
            {data: 'quantity', name: 'quantity', orderable: false},
            {data: 'expiry_date', name: 'expiry_date'},
            {data: 'notes', name: 'notes', orderable: false},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ],
        order: [[15, 'asc']],
        language: {
            processing: '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x text-primary mb-2"></i><br>Procesando datos...</div>',
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
            infoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
            infoFiltered: "(filtrado de un total de _MAX_ registros)",
            loadingRecords: "Cargando...",
            zeroRecords: "No se encontraron resultados",
            emptyTable: "No hay datos disponibles en la tabla",
            paginate: {
                first: "Primero",
                previous: "Anterior",
                next: "Siguiente",
                last: "Último"
            }
        }
    });

    // ========================================
    // FILTROS
    // ========================================
    $('.filter-buttons .btn').on('click', function() {
        $('.filter-buttons .btn').removeClass('active');
        $(this).addClass('active');
        table.ajax.reload();
    });

    // ========================================
    // TOOLTIPS
    // ========================================
    $(document).on('mouseenter', '[data-toggle="tooltip"]', function() {
        $(this).tooltip('show');
    });

    // ========================================
    // ELIMINACIÓN
    // ========================================
    $(document).on('click', '.btn-danger[data-id]', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var route = $(this).data('route');
        
        if (!id || !route) {
            Swal.fire('Error', 'Error en la configuración del botón eliminar', 'error');
            return;
        }
        
        Swal.fire({
            title: '¿Está seguro?',
            text: "Esta acción no se puede deshacer",
            type: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(function(result) {
            if (result.value) {
                $.ajax({
                    url: route,
                    type: 'DELETE',
                    data: {
                        '_token': $('meta[name="csrf-token"]').attr('content'),
                        'id': id
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Eliminando...',
                            text: 'Por favor espere',
                            allowOutsideClick: false,
                            showConfirmButton: false
                        });
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Eliminado', response.message, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'No se pudo eliminar el registro';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire('Error', errorMessage, 'error');
                    }
                });
            }
        });
    });
});

// ========================================
// FUNCIÓN PARA VER DETALLES DEL LOTE
// ========================================
function viewBatchDetails(batchNumber) {
    console.log('🔍 Ver detalles del lote:', batchNumber);
    
    $('#batchDetailsContent').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                <span class="sr-only">Cargando...</span>
            </div>
            <h5 class="text-muted">Cargando información del lote</h5>
            <p class="text-muted">${batchNumber}</p>
        </div>
    `);
    
    $('#batchDetailsModal').modal('show');
    
    const url = "{{ url('admin/purchases/batch-details') }}/" + batchNumber;
    console.log('📡 URL de petición:', url);
    
    $.ajax({
        url: url,
        type: 'GET',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            console.log('✅ Respuesta recibida:', response);
            
            if (response.success) {
                const data = response.data;
                
                let imageHtml = '';
                if (data.image) {
                    imageHtml = `
                        <div class="text-center mb-4">
                            <img src="${data.image}" alt="${data.product}" 
                                 class="img-fluid rounded shadow-sm" 
                                 style="max-height: 200px;">
                        </div>
                    `;
                }
                
                let stockPercentage = (data.available / data.total_quantity * 100).toFixed(1);
                let stockClass = 'success';
                if (stockPercentage < 20) stockClass = 'danger';
                else if (stockPercentage < 50) stockClass = 'warning';
                
                $('#batchDetailsContent').html(`
                    ${imageHtml}
                    
                    <div class="row">
                        <!-- Información General -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-primary shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-info-circle mr-2"></i>Información General
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="font-weight-bold" width="40%">Lote:</td>
                                            <td><span class="badge badge-primary">${data.batch_number}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Producto:</td>
                                            <td>${data.product}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Marca:</td>
                                            <td>${data.marca}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Serie:</td>
                                            <td>${data.serie}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Categoría:</td>
                                            <td><span class="badge badge-info">${data.category}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Nivel de Riesgo:</td>
                                            <td><span class="badge badge-${data.riesgo === 'Alto' ? 'danger' : data.riesgo === 'Medio' ? 'warning' : 'success'}">${data.riesgo}</span></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Información Farmacéutica -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-info shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-info mb-3">
                                        <i class="fas fa-flask mr-2"></i>Información Farmacéutica
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="font-weight-bold" width="50%">Concentración:</td>
                                            <td>${data.concentracion}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Forma Farmacéutica:</td>
                                            <td>${data.forma_farmaceutica}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Presentación:</td>
                                            <td>${data.presentacion_comercial}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Unidad de Medida:</td>
                                            <td>${data.unidad_medida}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Registro Sanitario:</td>
                                            <td><small>${data.registro_sanitario}</small></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Stock y Movimientos -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-success shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-success mb-3">
                                        <i class="fas fa-warehouse mr-2"></i>Stock y Movimientos
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="font-weight-bold" width="50%">Cantidad Original:</td>
                                            <td>${data.quantity_original}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Reingresos:</td>
                                            <td class="text-success">+${data.total_reingresos}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Cantidad Total:</td>
                                            <td class="font-weight-bold">${data.total_quantity}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Vendido:</td>
                                            <td class="text-danger">-${data.sold}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Disponible:</td>
                                            <td>
                                                <span class="badge badge-${stockClass} font-weight-bold">
                                                    ${data.available} (${stockPercentage}%)
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-${stockClass}" role="progressbar" 
                                             style="width: ${stockPercentage}%" 
                                             aria-valuenow="${stockPercentage}" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            ${stockPercentage}%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Vencimiento y Estado -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-${data.status_class} shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-${data.status_class} mb-3">
                                        <i class="fas fa-calendar-times mr-2"></i>Vencimiento y Estado
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="font-weight-bold" width="50%">Fecha de Vencimiento:</td>
                                            <td>${data.expiry_date}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Días Restantes:</td>
                                            <td class="text-${data.status_class} font-weight-bold">
                                                ${data.days_to_expiry} días
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Estado:</td>
                                            <td>
                                                <span class="badge badge-${data.status_class}">
                                                    <i class="fas fa-${data.status_icon} mr-1"></i>
                                                    ${data.status}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Vida Útil Original:</td>
                                            <td>${data.vida_util_original}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Vida Útil Restante:</td>
                                            <td class="text-${data.status_class}">${data.vida_util_calculada}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Proveedor y Costos -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-warning shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-warning mb-3">
                                        <i class="fas fa-truck mr-2"></i>Proveedor y Costos
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="font-weight-bold" width="50%">Proveedor:</td>
                                            <td><span class="badge badge-secondary">${data.supplier}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Precio Unitario:</td>
                                            <td class="text-success font-weight-bold">$${data.cost_price}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Valor Total Stock:</td>
                                            <td class="text-success font-weight-bold">$${(parseFloat(data.cost_price.replace(',', '')) * data.available).toFixed(2)}</td>
                                        </tr>
                                        <tr>
                                            <td class="font-weight-bold">Fecha de Registro:</td>
                                            <td>${data.created_at}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notas -->
                        <div class="col-md-6 mb-3">
                            <div class="card border-left-secondary shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-secondary mb-3">
                                        <i class="fas fa-sticky-note mr-2"></i>Notas y Observaciones
                                    </h6>
                                    <div class="alert alert-light mb-0">
                                        <p class="mb-0">${data.notes}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `);
            } else {
                $('#batchDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        ${response.message}
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Error AJAX:', {xhr, status, error});
            $('#batchDetailsContent').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    Error al cargar los detalles del lote
                    <br><small>Status: ${xhr.status} - ${error}</small>
                </div>
            `);
        }
    });
}

// ========================================
// FUNCIÓN PARA GENERAR CÓDIGO QR (USANDO API)
// ========================================
function generateQRCode(batchNumber) {
    console.log('📱 Generar QR para:', batchNumber);
    
    const url = "{{ url('admin/purchases/qr') }}/" + batchNumber;
    const qrApiUrl = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(url)}`;
    
    console.log('🔗 URL del QR:', url);
    console.log('🔗 API QR:', qrApiUrl);
    
    Swal.fire({
        title: 'Código QR Generado',
        html: `
            <div class="text-center">
                <img src="${qrApiUrl}" alt="QR Code" class="img-fluid mb-3" style="max-width: 300px; border: 2px solid #ddd; border-radius: 8px; padding: 10px;">
                <p class="text-muted mb-2">Lote: <strong>${batchNumber}</strong></p>
                <p class="small text-muted">Escanea este código para ver todos los detalles del lote</p>
                <div class="alert alert-info mt-3">
                    <small><i class="fas fa-link mr-1"></i> ${url}</small>
                </div>
            </div>
        `,
        showCancelButton: true,
     
        
        width: '500px',
        customClass: {
            confirmButton: 'btn btn-primary',
            cancelButton: 'btn btn-secondary'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Descargar la imagen
            const link = document.createElement('a');
            link.href = qrApiUrl;
            link.download = `QR_Lote_${batchNumber}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            Swal.fire({
                icon: 'success',
                title: '¡QR Descargado!',
                text: 'El código QR se ha descargado correctamente',
                timer: 2000,
                showConfirmButton: false
            });
        }
    });
}
</script>
@endpush
