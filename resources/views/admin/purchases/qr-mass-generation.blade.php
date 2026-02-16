{{-- resources/views/admin/purchases/qr-mass-generation.blade.php --}}
@extends('admin.layouts.app')

@push('page-css')
<style>
    :root {
        --primary-blue: #2c5aa0;
        --light-blue: #e3f2fd;
        --dark-blue: #1e3a8a;
        --hover-blue: #2563eb;
    }
    
    .category-card {
        border: 2px solid #e9ecef;
        border-radius: 12px;
        transition: all 0.3s ease;
        cursor: pointer;
        height: 100%;
    }
    
    .category-card:hover {
        border-color: var(--primary-blue);
        box-shadow: 0 4px 12px rgba(44, 90, 160, 0.15);
        transform: translateY(-2px);
    }
    
    .category-card.selected {
        border-color: var(--primary-blue);
        background: var(--light-blue);
    }
    
    .qr-preview-card {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        transition: all 0.2s ease;
    }
    
    .qr-preview-card:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .qr-code-container {
        text-align: center;
        padding: 10px;
        background: white;
        border-radius: 8px;
    }
    
    .batch-info {
        padding: 10px;
    }
    
    .select-all-checkbox {
        transform: scale(1.3);
        margin-right: 8px;
    }

    /* 🔍 Estilos del buscador */
    .search-box {
        position: relative;
        margin-bottom: 20px;
    }
    
    .search-box input {
        width: 100%;
        padding: 12px 45px 12px 20px;
        border: 2px solid var(--light-blue);
        border-radius: 25px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .search-box input:focus {
        outline: none;
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.1);
    }
    
    .search-box .search-icon {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--primary-blue);
        font-size: 1.2rem;
        pointer-events: none;
    }
    
    .no-results {
        text-align: center;
        padding: 3rem;
        color: #6b7280;
        display: none;
    }
    
    .no-results i {
        font-size: 3rem;
        color: var(--light-blue);
        margin-bottom: 1rem;
    }

    /* Cambiar colores a azul */
    .card-header.bg-primary {
        background: var(--primary-blue) !important;
    }

    .card-header.bg-success {
        background: var(--primary-blue) !important;
    }

    .text-primary {
        color: var(--primary-blue) !important;
    }

    .btn-primary {
        background-color: var(--primary-blue);
        border-color: var(--primary-blue);
    }

    .btn-primary:hover {
        background-color: var(--dark-blue);
        border-color: var(--dark-blue);
    }

    .btn-outline-primary {
        color: var(--primary-blue);
        border-color: var(--primary-blue);
    }

    .btn-outline-primary:hover {
        background-color: var(--primary-blue);
        border-color: var(--primary-blue);
        color: white;
    }

    .badge-primary {
        background-color: var(--primary-blue);
    }

    .alert-info {
        background-color: var(--light-blue);
        border-color: var(--primary-blue);
        color: var(--dark-blue);
    }

    .spinner-border.text-primary {
        color: var(--primary-blue) !important;
    }
</style>
@endpush

@push('page-header')
<div class="col-sm-7 col-auto">
    <h3 class="page-title">
        <i class="fas fa-qrcode mr-2"></i>
        Generación Masiva de Códigos QR
    </h3>
    <ul class="breadcrumb">
        <li class="breadcrumb-item">
            <a href="{{route('dashboard')}}">
                <i class="fas fa-home"></i> Inicio
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{route('purchases.index')}}">Compras</a>
        </li>
        <li class="breadcrumb-item active">Generación Masiva QR</li>
    </ul>
</div>
<div class="col-sm-5 col">
    <a href="{{route('purchases.index')}}" class="btn btn-outline-primary float-right mt-2">
        <i class="fas fa-arrow-left mr-2"></i> Volver
    </a>
</div>
@endpush

@section('content')
<div class="row">
    <!-- Selección de Categoría -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-folder mr-2"></i>
                    Paso 1: Selecciona una Categoría
                </h5>
            </div>
            <div class="card-body">
                <div class="row" id="categories-container">
                    @forelse($categories as $category)
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="category-card p-3" data-category-id="{{ $category->id }}">
                            <div class="text-center">
                                <i class="fas fa-folder-open fa-3x text-primary mb-3"></i>
                                <h5 class="mb-2">{{ $category->name }}</h5>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-box mr-1"></i>
                                    {{ $category->purchases_count }} lotes
                                </p>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-2"></i>
                            No hay categorías con compras disponibles
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Previsualización y Selección de Lotes -->
    <div class="col-md-12" id="purchases-section" style="display: none;">
        <div class="card">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list-check mr-2"></i>
                        Paso 2: Selecciona los Lotes
                    </h5>
                    <div>
                        <label class="mb-0 text-white">
                            <input type="checkbox" id="select-all" class="select-all-checkbox">
                            Seleccionar Todos
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Categoría seleccionada:</strong> 
                            <span id="selected-category-name"></span>
                            <span class="ml-3">
                                <strong>Total de lotes:</strong> 
                                <span id="total-purchases">0</span>
                            </span>
                            <span class="ml-3">
                                <strong>Seleccionados:</strong> 
                                <span id="selected-count" class="badge badge-primary">0</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 🔍 BUSCADOR DE LOTES -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="search-box">
                            <input 
                                type="text" 
                                id="searchPurchases" 
                                placeholder="🔍 Buscar por lote, producto, marca, proveedor..."
                                autocomplete="off"
                            >
                            <i class="fas fa-search search-icon"></i>
                        </div>
                    </div>
                </div>

                <div id="purchases-list" class="row">
                    <!-- Los lotes se cargarán aquí dinámicamente -->
                </div>

                <div id="no-results" class="no-results">
                    <i class="fas fa-search"></i>
                    <h4>No se encontraron resultados</h4>
                    <p>Intenta con otros términos de búsqueda</p>
                </div>
            </div>
            <div class="card-footer">
                <div class="text-center">
                    <button type="button" class="btn btn-primary btn-lg" id="generate-pdf-btn" disabled>
                        <i class="fas fa-file-pdf mr-2"></i>
                        Generar y Descargar PDF con QR Codes
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Carga -->
<div class="modal fade" id="loadingModal" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-5">
                <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;">
                    <span class="sr-only">Cargando...</span>
                </div>
                <h5>Generando PDF con Códigos QR</h5>
                <p class="text-muted">Por favor espere...</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('page-js')
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
<script>
$(document).ready(function() {
    let selectedCategoryId = null;
    let selectedPurchases = [];

    // Seleccionar categoría
    $('.category-card').on('click', function() {
        $('.category-card').removeClass('selected');
        $(this).addClass('selected');
        
        selectedCategoryId = $(this).data('category-id');
        loadPurchases(selectedCategoryId);
    });

    // 🔍 Buscador de lotes
    $('#searchPurchases').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        let visibleCount = 0;

        $('.qr-preview-card').parent().each(function() {
            const card = $(this);
            const text = card.text().toLowerCase();
            
            if (text.includes(searchTerm)) {
                card.show();
                visibleCount++;
            } else {
                card.hide();
            }
        });

        if (visibleCount === 0) {
            $('#no-results').show();
        } else {
            $('#no-results').hide();
        }

        // Actualizar contador de seleccionados
        updateSelectedCount();
    });

    function loadPurchases(categoryId) {
        $('#purchases-section').hide();
        $('#purchases-list').html(`
            <div class="col-12 text-center py-5">
                <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div>
                <h5>Cargando lotes...</h5>
            </div>
        `);

        $.ajax({
            url: `/admin/purchases/category/${categoryId}/purchases`,
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                console.log('✅ Respuesta recibida:', response);
                
                if (response.success) {
                    $('#selected-category-name').text(response.category);
                    $('#total-purchases').text(response.purchases.length);
                    renderPurchases(response.purchases);
                    $('#purchases-section').fadeIn();
                    $('#searchPurchases').val(''); // Limpiar búsqueda
                    $('#no-results').hide();
                } else {
                    Swal.fire('Error', response.message || 'No se pudieron cargar los lotes', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Error AJAX:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                
                let errorMsg = 'No se pudieron cargar los lotes';
                if (xhr.status === 404) {
                    errorMsg = 'Ruta no encontrada. Verifica las rutas en web.php';
                } else if (xhr.status === 500) {
                    errorMsg = 'Error del servidor. Revisa los logs de Laravel';
                }
                
                Swal.fire('Error', errorMsg, 'error');
            }
        });
    }

    function renderPurchases(purchases) {
        if (purchases.length === 0) {
            $('#purchases-list').html(`
                <div class="col-12">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        No hay lotes disponibles en esta categoría
                    </div>
                </div>
            `);
            return;
        }

        let html = '';
        purchases.forEach(function(purchase) {
            html += `
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="qr-preview-card">
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" 
                                   class="custom-control-input purchase-checkbox" 
                                   id="purchase-${purchase.id}"
                                   data-purchase-id="${purchase.id}"
                                   data-batch="${purchase.batch_number}">
                            <label class="custom-control-label font-weight-bold" 
                                   for="purchase-${purchase.id}">
                                Lote: ${purchase.batch_number}
                            </label>
                        </div>
                        
                        <div class="qr-code-container mb-2">
                            <canvas id="qr-${purchase.id}"></canvas>
                        </div>
                        
                        <div class="batch-info">
                            <p class="mb-1"><strong>Producto:</strong> ${purchase.product}</p>
                            <p class="mb-1"><strong>Marca:</strong> ${purchase.marca}</p>
                            <p class="mb-1">
                                <strong>Stock:</strong> 
                                <span class="badge badge-${purchase.available > 50 ? 'success' : (purchase.available > 20 ? 'warning' : 'danger')}">
                                    ${purchase.available} / ${purchase.total_quantity} unidades
                                </span>
                            </p>
                            <p class="mb-1">
                                <strong>Vence:</strong> ${purchase.expiry_date}
                            </p>
                            <p class="mb-0">
                                <strong>Estado:</strong> 
                                <span class="badge badge-${purchase.status_class}">
                                    ${purchase.status}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            `;
        });

        $('#purchases-list').html(html);

        // Generar códigos QR
        purchases.forEach(function(purchase) {
            QRCode.toCanvas(
                document.getElementById(`qr-${purchase.id}`),
                purchase.qr_url,
                {
                    width: 150,
                    margin: 1,
                    color: {
                        dark: '#000000',
                        light: '#FFFFFF'
                    }
                }
            );
        });

        updateSelectedCount();
    }

    $('#select-all').on('change', function() {
        $('.purchase-checkbox:visible').prop('checked', $(this).is(':checked'));
        updateSelectedCount();
    });

    $(document).on('change', '.purchase-checkbox', function() {
        updateSelectedCount();
        const total = $('.purchase-checkbox:visible').length;
        const checked = $('.purchase-checkbox:visible:checked').length;
        $('#select-all').prop('checked', total === checked && total > 0);
    });

    function updateSelectedCount() {
        selectedPurchases = [];
        $('.purchase-checkbox:checked').each(function() {
            selectedPurchases.push($(this).data('purchase-id'));
        });
        
        $('#selected-count').text(selectedPurchases.length);
        $('#generate-pdf-btn').prop('disabled', selectedPurchases.length === 0);
    }

    $('#generate-pdf-btn').on('click', function() {
        if (selectedPurchases.length === 0) {
            Swal.fire('Atención', 'Debes seleccionar al menos un lote', 'warning');
            return;
        }

        $('#loadingModal').modal('show');

        const form = $('<form>', {
            'method': 'POST',
            'action': '{{ route("purchases.qr.download-pdf") }}'
        });

        form.append($('<input>', {
            'type': 'hidden',
            'name': '_token',
            'value': '{{ csrf_token() }}'
        }));

        form.append($('<input>', {
            'type': 'hidden',
            'name': 'category_id',
            'value': selectedCategoryId
        }));

        selectedPurchases.forEach(function(id) {
            form.append($('<input>', {
                'type': 'hidden',
                'name': 'purchase_ids[]',
                'value': id
            }));
        });

        $('body').append(form);
        form.submit();

        setTimeout(function() {
            $('#loadingModal').modal('hide');
            form.remove();
        }, 2000);
    });
});
</script>
@endpush
