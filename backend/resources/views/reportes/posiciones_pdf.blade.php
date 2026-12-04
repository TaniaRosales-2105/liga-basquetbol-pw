@extends('layouts.reporte_base')

@section('titulo', 'Tabla de Posiciones FIBA')
@section('subtitulo', 'Tabla de Posiciones Oficial (Estándar FIBA) — ' . ($temporada->nombre ?? 'Temporada'))

@section('contenido')
  {{-- [CURSOR]: Iterar colección $posiciones enviada por ReporteController --}}
  <table>
    <thead>
      <tr>
        <th class="text-center">#</th>
        <th>Equipo</th>
        <th class="text-center">PJ</th>
        <th class="text-center">PG</th>
        <th class="text-center">PP</th>
        <th class="text-center">PF</th>
        <th class="text-center">PC</th>
        <th class="text-center">DIF</th>
        <th class="text-center">PTS</th>
      </tr>
    </thead>
    <tbody>
      @forelse($posiciones ?? [] as $index => $fila)
        <tr class="{{ $index < 8 ? 'playoff-row' : '' }}">
          <td class="text-center">{{ $index + 1 }}</td>
          <td>{{ $fila['equipo'] ?? '' }}</td>
          <td class="text-center">{{ $fila['pj'] ?? 0 }}</td>
          <td class="text-center">{{ $fila['pg'] ?? 0 }}</td>
          <td class="text-center">{{ $fila['pp'] ?? 0 }}</td>
          <td class="text-center">{{ $fila['pf'] ?? 0 }}</td>
          <td class="text-center">{{ $fila['pc'] ?? 0 }}</td>
          <td class="text-center">{{ $fila['dif'] ?? 0 }}</td>
          <td class="text-center"><strong>{{ $fila['puntos'] ?? 0 }}</strong></td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-center">Sin datos registrados para esta temporada.</td></tr>
      @endforelse
    </tbody>
  </table>
@endsection
