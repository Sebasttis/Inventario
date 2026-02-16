{{-- resources/views/admin/purchases/qr-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Códigos QR - {{ $category->name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            size: A4;
            margin: 8mm 5mm; /* Márgenes más pequeños */
        }
        
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8pt;
            color: #1e293b;
            background: #f8fafc;
        }
        
        /* ========== HEADER ========== */
        .header {
            text-align: center;
            margin-bottom: 6px;
            padding: 6px 8px;
            background: #1e40af;
            border-radius: 3px;
            color: white;
        }
        
        .header h1 {
            font-size: 11pt;
            margin-bottom: 2px;
            font-weight: 700;
        }
        
        .header-info {
            font-size: 6pt;
            margin-top: 2px;
            opacity: 0.95;
        }
        
        .header-info span {
            margin: 0 5px;
        }
        
        /* ========== GRID 4 COLUMNAS ========== */
        .qr-container {
            width: 100%;
            margin: 0 auto;
        }
        
        .qr-row {
            width: 100%;
            margin-bottom: 3px;
            display: table;
            table-layout: fixed;
        }
        
        .qr-cell {
            display: table-cell;
            width: 25%; /* 4 columnas = 25% cada una */
            padding: 0 1px;
            vertical-align: top;
        }
        
        /* ========== CARD DESIGN - COMPACTA PARA 4 COLUMNAS ========== */
        .qr-card {
            background: white;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 4px;
            height: auto;
            min-height: 50px;
            position: relative;
            overflow: hidden;
        }
        
        /* ========== CARD BODY: QR + TEXTOS AL LADO ========== */
        .card-body {
            display: table;
            width: 100%;
        }
        
        .qr-column {
            display: table-cell;
            width: 38px; /* QR más pequeño */
            vertical-align: middle;
            text-align: center;
            padding-right: 3px;
        }
        
        .qr-image {
            width: 35px; /* Reducido de 45px a 35px */
            height: 35px;
            border: 1px solid #e2e8f0;
            border-radius: 2px;
            padding: 1px;
            background: white;
        }
        
        .info-column {
            display: table-cell;
            vertical-align: middle;
            padding-right: 2px;
        }
        
        .batch-number {
            font-size: 7.5pt; /* Reducido */
            font-weight: 800;
            color: #1e40af;
            margin-bottom: 1px;
            letter-spacing: 0.1px;
            line-height: 1.1;
        }
        
        .product-name {
            font-size: 5.5pt; /* Reducido */
            font-weight: 600;
            color: #334155;
            line-height: 1.15;
            margin-bottom: 1px;
            max-height: 18px;
            overflow: hidden;
        }
        
        .marca {
            font-size: 5pt; /* Reducido */
            color: #64748b;
            font-weight: 500;
            line-height: 1.1;
        }
        
        /* ========== PAGE FOOTER ========== */
        .page-footer {
            position: fixed;
            bottom: 4mm;
            left: 5mm;
            right: 5mm;
            text-align: center;
            font-size: 5.5pt;
            color: #64748b;
            padding-top: 2px;
            border-top: 1px solid #e2e8f0;
        }
        
        /* ========== PAGE BREAK ========== */
        .page-break {
            page-break-after: always;
        }
        
        /* ========== PRINT OPTIMIZATION ========== */
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    {{-- ========== HEADER ========== --}}
    <div class="header">
        <h1>Códigos QR - {{ $category->name }}</h1>
        <div class="header-info">
            <span><strong>Total:</strong> {{ $purchases->count() }} lotes</span>
            <span>|</span>
            <span><strong>Generado:</strong> {{ $generated_at }}</span>
        </div>
    </div>

    {{-- ========== QR CARDS GRID (4 COLUMNAS) ========== --}}
    <div class="qr-container">
        @foreach($purchases->chunk(4) as $rowIndex => $row)
            {{-- Page break cada 14 filas (56 items) --}}
            @if($rowIndex > 0 && $rowIndex % 14 === 0)
                <div class="page-break"></div>
            @endif

            <div class="qr-row">
                @foreach($row as $purchase)
                    <div class="qr-cell">
                        <div class="qr-card">
                            {{-- CARD BODY: QR + TEXTOS AL LADO --}}
                            <div class="card-body">
                                {{-- QR COLUMN --}}
                                <div class="qr-column">
                                    <img class="qr-image" 
                                         src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode(route('qr.lote.show', $purchase->batch_number)) }}" 
                                         alt="QR">
                                </div>

                                {{-- INFO COLUMN: TEXTOS AL LADO DEL QR --}}
                                <div class="info-column">
                                    <div class="batch-number">{{ $purchase->batch_number }}</div>
                                    <div class="product-name">{{ $purchase->product }}</div>
                                    @if($purchase->marca)
                                        <div class="marca">{{ $purchase->marca }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                
                {{-- Rellenar celdas vacías si la fila tiene menos de 4 items --}}
                @for($i = count($row); $i < 4; $i++)
                    <div class="qr-cell"></div>
                @endfor
            </div>
        @endforeach
    </div>

    {{-- ========== PAGE FOOTER ========== --}}
    <div class="page-footer">
        <p><strong>Sistema de Gestión Farmacéutica</strong> | {{ $generated_at }} | © {{ date('Y') }}</p>
    </div>
</body>
</html>
