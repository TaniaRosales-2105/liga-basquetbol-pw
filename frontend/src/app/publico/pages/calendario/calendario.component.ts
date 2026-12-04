import { ChangeDetectorRef, Component, OnDestroy, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Equipo, Partido } from '../../../core/models/liga.models';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';

@Component({
  selector: 'app-calendario-publico',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './calendario.component.html',
  styleUrl: './calendario.component.css',
})
export class CalendarioPublicoComponent implements OnDestroy {
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  partidos = signal<Partido[]>([]);
  mostrarTabla = signal(true);
  jornadas = signal<any[]>([]);
  equipos = signal<Equipo[]>([]);

  filtroJornada = '';
  filtroEquipo = '';
  filtroEstado = '';

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarEquipos(id);
        this.cargarPartidos();
      }
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaCalendarioPublico');
  }

  cargarEquipos(temporadaId: number): void {
    this.api.get<ApiResponse<Equipo[]>>('/publico/equipos', { temporada_id: temporadaId }).subscribe({
      next: (res) => this.equipos.set(res.data ?? []),
    });
  }

  cargarPartidos(): void {
    const tempId = this.temporadaEstado.temporadaSeleccionadaId();
    if (!tempId) return;

    this.api
      .get<any>('/publico/partidos', {
        temporada_id: tempId,
        jornada_id: this.filtroJornada,
        equipo_id: this.filtroEquipo,
        estado: this.filtroEstado,
      })
      .subscribe({
        next: (res) => {
          actualizarConDataTable(
            '#tablaCalendarioPublico',
            this.mostrarTabla,
            () => {
              this.jornadas.set(res.jornadas ?? []);
              this.partidos.set(res.data ?? []);
            },
            this.cdr
          );
        },
      });
  }
}
