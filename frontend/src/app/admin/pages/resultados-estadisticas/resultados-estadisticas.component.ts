import { ChangeDetectorRef, Component, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Partido } from '../../../core/models/liga.models';

@Component({
  selector: 'app-resultados-estadisticas-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, SidebarComponent],
  templateUrl: './resultados-estadisticas.component.html',
  styleUrl: './resultados-estadisticas.component.css',
})
export class ResultadosEstadisticasAdminComponent {
  private api = inject(ApiService);
  private alerts = inject(AlertService);
  private temporadaEstado = inject(TemporadaEstadoService);
  private cdr = inject(ChangeDetectorRef);

  partidos = signal<Partido[]>([]);
  partidoSeleccionado = signal<Partido | null>(null);
  estadisticas = signal<any[]>([]);
  errorMarcador = signal('');
  errorEstadisticas = signal('');

  partidoIdSeleccionado = '';
  puntosLocal = 0;
  puntosVisitante = 0;

  constructor() {
    effect(() => {
      const tid = this.temporadaEstado.temporadaSeleccionadaId();
      if (tid) {
        this.cargarPartidos();
      }
    });
  }

  cargarPartidos(mantenerSeleccion = false): void {
    const tid = this.temporadaEstado.temporadaSeleccionadaId();
    this.api.get<ApiResponse<Partido[]>>('/partidos', tid ? { temporada_id: tid } : undefined).subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.partidos.set(lista);
        if (lista.length > 0) {
          if (!mantenerSeleccion || !this.partidoIdSeleccionado) {
            this.partidoIdSeleccionado = String(lista[0].idpartido);
          }
          this.alCambiarPartido();
        }
        this.cdr.detectChanges();
      },
    });
  }

  alCambiarPartido(): void {
    this.errorMarcador.set('');
    this.errorEstadisticas.set('');
    const id = Number(this.partidoIdSeleccionado);
    const p = this.partidos().find((x) => x.idpartido === id) ?? null;
    this.partidoSeleccionado.set(p);
    this.puntosLocal = p?.resultado?.puntos_local ?? 0;
    this.puntosVisitante = p?.resultado?.puntos_visitante ?? 0;

    if (id > 0) {
      this.api.get<any>(`/partidos/${id}/estadisticas`).subscribe({
        next: (r) => {
          this.estadisticas.set(r.data ?? []);
          this.cdr.detectChanges();
        },
      });
    }
  }

  guardarMarcador(): void {
    this.errorMarcador.set('');
    const p = this.partidoSeleccionado();
    if (!p) {
      this.errorMarcador.set('Selecciona un partido.');
      return;
    }
    if (this.puntosLocal < 0 || this.puntosVisitante < 0 || !Number.isInteger(Number(this.puntosLocal)) || !Number.isInteger(Number(this.puntosVisitante))) {
      this.errorMarcador.set('Los marcadores deben ser números enteros no negativos.');
      return;
    }
    if (Number(this.puntosLocal) === Number(this.puntosVisitante)) {
      this.errorMarcador.set('En básquetbol no existen empates: el marcador local y visitante deben ser distintos.');
      return;
    }

    this.alerts
      .confirmar('¿Guardar marcador?', `Confirmar resultado ${this.puntosLocal} - ${this.puntosVisitante}.`, 'Sí, guardar')
      .then((res) => {
        if (!res.isConfirmed) return;
        this.api
          .post<ApiResponse>('/resultados', {
            partido_id: p.idpartido,
            puntos_local: Number(this.puntosLocal),
            puntos_visitante: Number(this.puntosVisitante),
          })
          .subscribe({
            next: (r) => {
              this.cargarPartidos(true);
              this.alerts.exito('Marcador guardado', r.message || '');
            },
            error: (err) => this.errorMarcador.set(err.error?.message || 'No se pudo guardar el marcador.'),
          });
      });
  }

  guardarEstadisticas(): void {
    this.errorEstadisticas.set('');
    const p = this.partidoSeleccionado();
    if (!p || this.estadisticas().length === 0) return;

    for (const e of this.estadisticas()) {
      if (e.puntos < 0 || e.rebotes < 0 || e.asistencias < 0 || e.faltas < 0) {
        this.errorEstadisticas.set('Ninguna estadística individual puede tener valores negativos (RN-11).');
        return;
      }
    }

    this.alerts.confirmar('¿Guardar estadísticas?', 'Se actualizarán las estadísticas individuales de los jugadores del partido.', 'Sí, guardar').then((res) => {
      if (!res.isConfirmed) return;
      this.api
        .post<ApiResponse>('/estadisticas', {
          partido_id: p.idpartido,
          estadisticas: this.estadisticas().map((e) => ({
            jugador_id: e.jugador_id,
            puntos: Number(e.puntos) || 0,
            rebotes: Number(e.rebotes) || 0,
            asistencias: Number(e.asistencias) || 0,
            faltas: Number(e.faltas) || 0,
          })),
        })
        .subscribe({
          next: (r) => {
            this.alCambiarPartido();
            this.alerts.exito('Estadísticas guardadas', r.message || '');
          },
          error: (err) => this.errorEstadisticas.set(err.error?.message || 'No se pudieron guardar las estadísticas.'),
        });
    });
  }
}
