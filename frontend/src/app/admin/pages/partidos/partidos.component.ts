import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Arbitro, Cancha, Equipo, Partido, Temporada } from '../../../core/models/liga.models';
import { distintosValidator } from '../../../shared/utils/form-validators';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-partidos-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, ReactiveFormsModule, SidebarComponent, CampoErrorComponent],
  templateUrl: './partidos.component.html',
  styleUrl: './partidos.component.css',
})
export class PartidosAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private alerts = inject(AlertService);

  temporadas = signal<Temporada[]>([]);
  jornadas = signal<any[]>([]);
  equipos = signal<Equipo[]>([]);
  canchas = signal<Cancha[]>([]);
  arbitros = signal<Arbitro[]>([]);
  partidos = signal<Partido[]>([]);
  mostrarTabla = signal(true);
  partidoArbitros = signal<Partido | null>(null);
  errorPartidoServidor = signal('');
  errorArbitroServidor = signal('');
  arbitroIntentado = signal(false);

  temporadaId = '';
  arbitroId = '';
  arbitroFuncion = 'Principal';

  formPartido = this.fb.nonNullable.group(
    {
      temporada_id: ['', [Validators.required]],
      jornada_id: ['', [Validators.required]],
      local_id: ['', [Validators.required]],
      visitante_id: ['', [Validators.required]],
      cancha_id: ['', [Validators.required]],
      fecha_hora: ['', [Validators.required]],
    },
    { validators: [distintosValidator('local_id', 'visitante_id', 'mismosEquipos')] }
  );

  ngOnInit(): void {
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.temporadas.set(lista);
        if (lista.length > 0) {
          this.temporadaId = String(lista[0].idtemporada);
          this.formPartido.patchValue({ temporada_id: this.temporadaId });
          this.cargarDatosTemporada();
        }
      },
    });
    this.api.get<ApiResponse<Cancha[]>>('/canchas', { solo_activos: true }).subscribe({
      next: (r) => this.canchas.set(r.data ?? []),
    });
    this.api.get<ApiResponse<Arbitro[]>>('/arbitros', { solo_activos: true }).subscribe({
      next: (r) => this.arbitros.set(r.data ?? []),
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaPartidosAdmin');
  }

  cargarDatosTemporada(): void {
    const tid = Number(this.temporadaId);
    if (!tid) return;

    this.api.get<ApiResponse<any[]>>('/jornadas', { temporada_id: tid }).subscribe({
      next: (r) => this.jornadas.set(r.data ?? []),
    });

    this.api.get<ApiResponse<any[]>>('/inscripciones', { temporada_id: tid }).subscribe({
      next: (r) => {
        const eqs = (r.data ?? []).filter((i) => i.estado === 'inscrito').map((i) => i.equipo).filter(Boolean);
        this.equipos.set(eqs);
      },
    });

    this.api.get<ApiResponse<Partido[]>>('/partidos', { temporada_id: tid }).subscribe({
      next: (r) => {
        actualizarConDataTable('#tablaPartidosAdmin', this.mostrarTabla, () => this.partidos.set(r.data ?? []), this.cdr);
      },
    });
  }

  nuevoPartido(): void {
    this.errorPartidoServidor.set('');
    this.formPartido.reset({
      temporada_id: this.temporadaId,
      jornada_id: '',
      local_id: '',
      visitante_id: '',
      cancha_id: '',
      fecha_hora: '',
    });
    abrirModal('modalPartido');
  }

  generarRoundRobin(): void {
    const tid = Number(this.temporadaId);
    const canchaId = this.canchas()[0]?.idcancha;
    if (!tid || !canchaId) {
      this.alerts.advertencia('Faltan datos', 'Debe existir una temporada y al menos una cancha activa.');
      return;
    }

    this.alerts
      .confirmar('¿Generar calendario Round-Robin?', 'Se crearán todas las jornadas y cruces a una vuelta para los equipos inscritos.', 'Generar rol')
      .then((res) => {
        if (!res.isConfirmed) return;
        this.api
          .post<ApiResponse>('/partidos/generar-calendario', {
            temporada_id: tid,
            cancha_id: canchaId,
            fecha_inicio: new Date().toISOString().slice(0, 10),
          })
          .subscribe({
            next: (r) => {
              this.cargarDatosTemporada();
              this.alerts.exito('Calendario generado', r.message || '');
            },
            error: (err) => this.alerts.error('No permitido', err.error?.message || 'Error al generar calendario.'),
          });
      });
  }

  guardarPartido(): void {
    this.errorPartidoServidor.set('');
    if (this.formPartido.invalid) {
      this.formPartido.markAllAsTouched();
      return;
    }
    const v = this.formPartido.getRawValue();
    this.api
      .post<ApiResponse>('/partidos', {
        temporada_id: Number(v.temporada_id),
        jornada_id: Number(v.jornada_id),
        local_id: Number(v.local_id),
        visitante_id: Number(v.visitante_id),
        cancha_id: Number(v.cancha_id),
        fecha_hora: v.fecha_hora.replace('T', ' '),
      })
      .subscribe({
        next: (r) => {
          cerrarModal('modalPartido');
          this.cargarDatosTemporada();
          this.alerts.exito('Partido programado', r.message || '');
        },
        error: (err) => this.errorPartidoServidor.set(err.error?.message || 'No se pudo programar el partido.'),
      });
  }

  confirmarAbrirArbitros(p: Partido): void {
    this.alerts
      .confirmar('¿Gestionar árbitros?', `Abrir asignación arbitral para "${p.equipo_local?.nombre} vs ${p.equipo_visitante?.nombre}".`, 'Sí, abrir')
      .then((r) => {
        if (!r.isConfirmed) return;
        this.partidoArbitros.set(p);
        this.arbitroId = '';
        this.arbitroIntentado.set(false);
        this.errorArbitroServidor.set('');
        abrirModal('modalAsignarArbitro');
      });
  }

  asignarArbitro(): void {
    this.arbitroIntentado.set(true);
    this.errorArbitroServidor.set('');
    const p = this.partidoArbitros();
    if (!p || !this.arbitroId) return;

    this.api
      .post<ApiResponse>(`/partidos/${p.idpartido}/arbitros`, {
        arbitro_id: Number(this.arbitroId),
        funcion: this.arbitroFuncion,
      })
      .subscribe({
        next: (r) => {
          this.arbitroId = '';
          this.arbitroIntentado.set(false);
          const actualizado = [...(p.arbitros_asignados ?? []), r.data];
          this.partidoArbitros.set({ ...p, arbitros_asignados: actualizado });
          this.cargarDatosTemporada();
          this.alerts.exito('Árbitro asignado', r.message || '');
        },
        error: (err) => this.errorArbitroServidor.set(err.error?.message || 'No se pudo asignar el árbitro.'),
      });
  }

  quitarArbitro(arbitroId: number): void {
    const p = this.partidoArbitros();
    if (!p) return;
    this.alerts.confirmar('¿Retirar árbitro?', 'Se quitará la designación arbitral de este encuentro.', 'Sí, retirar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.delete<ApiResponse>(`/partidos/${p.idpartido}/arbitros/${arbitroId}`).subscribe({
        next: () => {
          const filtrados = (p.arbitros_asignados ?? []).filter((a) => a.ARBITRO_idarbitro !== arbitroId);
          this.partidoArbitros.set({ ...p, arbitros_asignados: filtrados });
          this.cargarDatosTemporada();
          this.alerts.exito('Árbitro retirado');
        },
      });
    });
  }
}
