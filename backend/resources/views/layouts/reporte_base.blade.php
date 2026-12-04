{{-- Plantilla Base MVC en Laravel (Vista para Reportes PDF con DomPDF) --}}
{{-- [CURSOR]: Pasar variables de temporada y fecha desde ReporteController --}}
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>@yield('titulo', 'Reporte Oficial') - Liga de Básquetbol Div. 1</title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #0f172a; margin: 20px; }
    .header { border-bottom: 3px solid #ea580c; padding-bottom: 10px; margin-bottom: 16px; }
    .header h1 { margin: 0; font-size: 18px; color: #0f172a; }
    .header p { margin: 4px 0 0; color: #475569; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background-color: #0f172a; color: #ffffff; padding: 6px 8px; text-align: left; font-size: 10px; }
    td { border-bottom: 1px solid #cbd5e1; padding: 6px 8px; }
    tr:nth-child(even) td { background-color: #f8fafc; }
    .playoff-row td { background-color: #ecfdf5 !important; }
    .text-center { text-align: center; }
    .footer { margin-top: 24px; font-size: 9px; color: #64748b; text-align: right; border-top: 1px solid #e2e8f0; padding-top: 6px; }
  </style>
</head>
<body>
  <div class="header">
    <h1>Liga de Básquetbol Varonil — División 1</h1>
    <p>@yield('subtitulo', 'Documento Oficial')</p>
  </div>

  @yield('contenido')

  <div class="footer">
    Generado el {{ date('d/m/Y H:i') }} · Sistema de Gestión de Liga de Básquetbol
  </div>
</body>
</html>
