@extends('layouts.reporte_base')

@section('titulo', 'Calendario de Partidos')
@section('subtitulo', 'Calendario Oficial y Resultados — ' . ($temporada->nombre ?? 'Temporada'))

@section('contenido')
  {{-- [CURSOR]: Iterar colección $partidos enviada por ReporteController --}}
  <table>
    <thead>
      <tr>
        <th>Jornada</th>
        <th>Fecha y Hora</th>
        <th>Cancha</th>
        <th>Local</th>
        <th class="text-center">Marcador</th>
        <th>Visitante</th>
        <th class="text-center">Estado</th>
      </tr>
    </thead>
    <tbody>
      @forelse($partidos ?? [] as $p)
        <tr>
          <td>{{ $p->jornada->numero_jornada ?? 'Playoff' }}</td>
          <td>{{ $p->fecha_hora }}</td>
          <td>{{ $p->cancha->nombre ?? '' }}</td>
          <td>{{ $p->equipoLocal->nombre ?? '' }}</td>
          <td class="text-center">
            {{ $p->resultado ? ($p->resultado->puntos_local . ' - ' . $p->resultado->puntos_visitante) : 'VS' }}
          </td>
          <td>{{ $p->equipoVisitante->nombre ?? '' }}</td>
          <td class="text-center">{{ ucfirst($p->estado) }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center">No hay partidos programados.</td></tr>
      @endforelse
    </tbody>
  </table>
@endsection
