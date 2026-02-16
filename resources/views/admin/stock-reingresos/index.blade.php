{{-- resources/views/admin/stock-reingresos/index.blade.php --}}

@extends('admin.layouts.app')

<x-assets.datatables />

@push('page-css')
<style>
    .stats-card {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .reingreso-badge {
        background: #28a745;
        color: white;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.85em;
    }
</style>
@endpush

@push('page-header')
<div class="col-sm-7 col-auto">
    <h3 class="page-title">Reingresos de Stock</h3>
    <ul class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{route('dashboard')}}">Inicio</a></li>
        <li class="breadcrumb-item active">Reingresos</li>
    </ul>
</div>
<div class="col-sm-5 col">
    <a href="{{route('stock-reingresos.create')}}" class="btn btn-success float-right mt-2">
        <i class="fas fa-plus-circle"></i> Nuevo Reingreso
    </a>
</div>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        
        <!-- Información -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Reingresos de Stock:</strong> Utiliza esta función para agregar cantidad adicional a productos existentes. 
            El stock se sumará automáticamente al inventario disponible.
        </div>

        <!-- Tabla de Reingresos -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="fas fa-history"></i> Historial de Reingresos
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="reingresos-table" class="datatable table table-hover table-center mb-0">
                        <thead>
                            <tr>
                                <th>Lote</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Cantidad</th>
                                <th>Precio Costo</th>
                                <th>Motivo</th>
                                <th>Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Datos cargados por AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    </div>
</div>
@endsection

@push('page-js')
<script>
$(document).ready(function() {
    var table = $('#reingresos-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{route('stock-reingresos.index')}}",
        columns: [
            {data: 'batch_number', name: 'batch_number'},
            {data: 'product', name: 'product'},
            {data: 'category', name: 'category'},
            {data: 'quantity', name: 'quantity'},
            {data: 'cost_price', name: 'cost_price'},
            {data: 'reason', name: 'reason'},
            {data: 'date', name: 'date'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ],
        order: [[6, 'desc']], // Ordenar por fecha descendente
        language: {
            processing: "Procesando...",
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
            infoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
            infoFiltered: "(filtrado de un total de _MAX_ registros)",
            loadingRecords: "Cargando...",
            zeroRecords: "No se encontraron resultados",
            emptyTable: "No hay reingresos registrados",
            paginate: {
                first: "Primero",
                previous: "Anterior",
                next: "Siguiente",
                last: "Último"
            }
        }
    });

    // Eliminar reingreso
    $(document).on('click', '.delete-reingreso', function(e) {
        e.preventDefault();
        
        var id = $(this).data('id');
        var route = $(this).data('route');
        
        Swal.fire({
            title: '¿Está seguro?',
            text: "Esta acción eliminará el reingreso del historial",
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
                        '_token': $('meta[name="csrf-token"]').attr('content')
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Eliminando...',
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
                        let errorMessage = 'No se pudo eliminar el reingreso';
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
</script>
@endpush
