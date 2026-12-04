@extends('layouts.reporte_base')

@section('titulo', 'Cuadro de Playoffs')
@section('subtitulo', 'Cuadro Oficial de Playoffs (Cuadro Fijo) — ' . ($temporada->nombre ?? 'Temporada'))

@section('contenido')
  {{-- [CURSOR]: Iterar fases y cruces ($fases) + $campeon enviados por ReporteController --}}
  @forelse($fases ?? [] as $fase)
    <h3 style="margin-top: 16px; margin-bottom: 4px;">{{ $fase->nombre }}</h3>
    <table>
      <thead>
        <tr>
          <th class="text-center">Cruce</th>
          <th>Equipo Superior</th>
          <th>Equipo Inferior</th>
          <th class="text-center">Marcador</th>
          <th>Ganador</th>
        </tr>
      </thead>
      <tbody>
        @foreach($fase->enfrentamientos ?? [] as $cruce)
          <tr>
            <td class="text-center">{{ $cruce->numero_cruce }}</td>
            <td>{{ $cruce->equipoSuperior->nombre ?? 'Por definir' }}</td>
            <td>{{ $cruce->equipoInferior->nombre ?? 'Por definir' }}</td>
            <td class="text-center">
              @if($cruce->partido && $cruce->partido->resultado)
                {{ $cruce->partido->resultado->puntos_local }} - {{ $cruce->partido->resultado->puntos_visitante }}
              @else
                Pendiente
              @endif
            </td>
            <td><strong>{{ $cruce->equipoGanador->nombre ?? 'Por definir' }}</strong></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @empty
    <p>Aún no se han generado los cruces de playoffs para esta temporada.</p>
  @endforelse

  @if(!empty($campeon))
    <p style="margin-top: 18px; font-size: 13px;">
      <strong>Campeón Oficial:</strong> {{ $campeon->equipo->nombre ?? '' }} ({{ $campeon->fecha_obtencion }})
    </p>
  @endif
@endsection
