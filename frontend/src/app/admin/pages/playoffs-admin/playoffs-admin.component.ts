import { ChangeDetectorRef, Component, OnInit, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Cancha } from '../../../core/models/liga.models';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-playoffs-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, SidebarComponent],
  templateUrl: './playoffs-admin.component.html',
  styleUrl: './playoffs-admin.component.css',
})
export class PlayoffsAdminComponent implements OnInit {
  private api = inject(ApiService);
  private alerts = inject(AlertService);
  private temporadaEstado = inject(TemporadaEstadoService);
  private cdr = inject(ChangeDetectorRef);

  fases = signal<any[]>([]);
  campeon = signal<any>(null);
  canchas = signal<Cancha[]>([]);
  errorModal = signal('');
  intentoModal = signal(false);

  cruceSeleccionadoId = 0;
  canchaId = '';
  fechaHora = '';

  constructor() {
    effect(() => {
      const tid = this.temporadaEstado.temporadaSeleccionadaId();
      if (tid) {
        this.cargar();
      }
    });
  }

  ngOnInit(): void {
    this.api.get<ApiResponse<Cancha[]>>('/canchas', { solo_activos: true }).subscribe({
      next: (r) => this.canchas.set(r.data ?? []),
    });
  }

  cargar(): void {
    const tid = this.temporadaEstado.temporadaSeleccionadaId();
    if (!tid) return;
    this.api.get<any>('/playoffs', { temporada_id: tid }).subscribe({
      next: (r) => {
        this.fases.set(r.fases ?? []);
        this.campeon.set(r.campeon ?? null);
        this.cdr.detectChanges();
      },
    });
  }

  crucesDeFase(orden: number): any[] {
    return this.fases().find((f) => f.orden === orden)?.enfrentamientos ?? [];
  }

  generarCuartos(): void {
    const tid = this.temporadaEstado.temporadaSeleccionadaId();
    if (!tid) return;

    this.alerts
      .confirmar('¿Generar Playoffs?', 'Se tomarán los 8 mejores equipos según la tabla FIBA actual en cuadro fijo.')
      .then((res) => {
        if (!res.isConfirmed) return;
        this.api.post<any>('/playoffs/generar', { temporada_id: tid }).subscribe({
          next: (r) => {
            this.cargar();
            this.alerts.exito('Playoffs generados', r.message || '');
          },
          error: (err) => this.alerts.error('No permitido', err.error?.message || 'Error al generar.'),
        });
      });
  }

  confirmarProgramar(cruce: any): void {
    this.alerts.confirmar('¿Programar partido de playoff?', `Se configurará cancha y horario del cruce #${cruce.numero_cruce}.`, 'Sí, programar').then((r) => {
      if (!r.isConfirmed) return;
      this.cruceSeleccionadoId = cruce.idenfrentamiento_playoff;
      this.canchaId = String(cruce.partido?.CANCHA_idcancha || this.canchas()[0]?.idcancha || '');
      this.fechaHora = cruce.partido?.fecha_hora ? cruce.partido.fecha_hora.replace(' ', 'T').slice(0, 16) : '';
      this.errorModal.set('');
      this.intentoModal.set(false);
      abrirModal('modalPartidoPlayoff');
    });
  }

  guardarPartidoPlayoff(): void {
    this.intentoModal.set(true);
    this.errorModal.set('');
    if (!this.cruceSeleccionadoId || !this.canchaId || !this.fechaHora) return;

    this.api
      .post<ApiResponse>('/playoffs/programar-partido', {
        enfrentamiento_id: this.cruceSeleccionadoId,
        cancha_id: Number(this.canchaId),
        fecha_hora: this.fechaHora.replace('T', ' '),
      })
      .subscribe({
        next: (r) => {
          cerrarModal('modalPartidoPlayoff');
          this.cargar();
          this.alerts.exito('Cruce programado', r.message || '');
        },
        error: (err) => this.errorModal.set(err.error?.message || 'No se pudo programar el cruce.'),
      });
  }

  oficializarCampeon(): void {
    const tid = this.temporadaEstado.temporadaSeleccionadaId();
    if (!tid) return;
    this.alerts.confirmar('¿Oficializar Campeón?', 'Se registrará al ganador de la Gran Final como campeón único de la temporada.', 'Sí, oficializar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.post<ApiResponse>('/campeonatos', { temporada_id: tid }).subscribe({
        next: (res) => {
          this.cargar();
          this.alerts.exito('¡Campeón oficializado!', res.message || '');
        },
        error: (err) => this.alerts.error('Pendiente', err.error?.message || 'No se pudo registrar campeón.'),
      });
    });
  }
}
