import { ChangeDetectorRef, Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Equipo, Temporada } from '../../../core/models/liga.models';
import { rangoFechasValidator } from '../../../shared/utils/form-validators';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-temporadas-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, ReactiveFormsModule, SidebarComponent, CampoErrorComponent],
  templateUrl: './temporadas.component.html',
  styleUrl: './temporadas.component.css',
})
export class TemporadasAdminComponent implements OnInit {
  private fb = inject(FormBuilder);
  private api = inject(ApiService);
  private alerts = inject(AlertService);
  private temporadaEstado = inject(TemporadaEstadoService);
  private cdr = inject(ChangeDetectorRef);

  temporadas = signal<Temporada[]>([]);
  equipos = signal<Equipo[]>([]);
  inscripciones = signal<any[]>([]);
  temporadaActiva = signal<Temporada | null>(null);
  editandoId = signal<number | null>(null);
  errorServidor = signal('');
  errorInscripcion = signal('');
  inscripcionIntentada = signal(false);
  equipoAInscribir = '';

  form = this.fb.nonNullable.group(
    {
      nombre: ['', [Validators.required, Validators.maxLength(100)]],
      division: ['Varonil División 1', [Validators.required, Validators.maxLength(60)]],
      cupo_equipos: [19, [Validators.required, Validators.min(2), Validators.max(50)]],
      puntos_victoria: [2, [Validators.required, Validators.min(1)]],
      puntos_derrota: [1, [Validators.required, Validators.min(0)]],
      fecha_inicio: ['', [Validators.required]],
      fecha_fin: ['', [Validators.required]],
    },
    { validators: [rangoFechasValidator('fecha_inicio', 'fecha_fin')] }
  );

  ngOnInit(): void {
    this.cargarTemporadas();
    this.cargarEquipos();
  }

  cargarTemporadas(): void {
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (res) => {
        const lista = res.data ?? [];
        this.temporadas.set(lista);
        this.temporadaEstado.cargarTemporadas();
        if (lista.length > 0 && !this.temporadaActiva()) {
          this.seleccionarTemporada(lista[0]);
        } else if (this.temporadaActiva()) {
          const act = lista.find((t) => t.idtemporada === this.temporadaActiva()!.idtemporada);
          if (act) this.seleccionarTemporada(act);
        }
        this.cdr.detectChanges();
      },
    });
  }

  cargarEquipos(): void {
    this.api.get<ApiResponse<Equipo[]>>('/equipos', { solo_activos: true }).subscribe({
      next: (res) => {
        this.equipos.set(res.data ?? []);
        this.cdr.detectChanges();
      },
    });
  }

  seleccionarTemporada(t: Temporada): void {
    this.temporadaActiva.set(t);
    this.api.get<ApiResponse<any[]>>('/inscripciones', { temporada_id: t.idtemporada }).subscribe({
      next: (res) => {
        this.inscripciones.set((res.data ?? []).filter((i) => i.estado === 'inscrito'));
        this.cdr.detectChanges();
      },
    });
  }

  nuevaTemporada(): void {
    this.editandoId.set(null);
    this.errorServidor.set('');
    this.form.reset({
      nombre: '',
      division: 'Varonil División 1',
      cupo_equipos: 19,
      puntos_victoria: 2,
      puntos_derrota: 1,
      fecha_inicio: '',
      fecha_fin: '',
    });
    abrirModal('modalTemporada');
  }

  confirmarEditarTemporada(t: Temporada): void {
    this.alerts
      .confirmar('¿Editar temporada?', `Se abrirá el formulario para modificar "${t.nombre}".`, 'Sí, editar')
      .then((r) => {
        if (!r.isConfirmed) return;
        this.editandoId.set(t.idtemporada);
        this.errorServidor.set('');
        this.form.patchValue({
          nombre: t.nombre,
          division: t.division,
          cupo_equipos: t.cupo_equipos,
          puntos_victoria: t.puntos_victoria,
          puntos_derrota: t.puntos_derrota,
          fecha_inicio: t.fecha_inicio,
          fecha_fin: t.fecha_fin,
        });
        abrirModal('modalTemporada');
      });
  }

  guardarTemporada(): void {
    this.errorServidor.set('');
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const payload = this.form.getRawValue();
    const id = this.editandoId();
    const req$ = id ? this.api.put<ApiResponse>(`/temporadas/${id}`, payload) : this.api.post<ApiResponse>('/temporadas', payload);

    req$.subscribe({
      next: (res) => {
        cerrarModal('modalTemporada');
        this.cargarTemporadas();
        this.alerts.exito('Guardado', res.message || 'Temporada guardada.');
      },
      error: (err) => this.errorServidor.set(err.error?.message || 'No se pudo guardar la temporada.'),
    });
  }

  cerrarTemporada(t: Temporada): void {
    this.alerts
      .confirmar('¿Cerrar temporada?', `Al finalizar "${t.nombre}" su historial quedará protegido en solo lectura.`, 'Sí, cerrar temporada')
      .then((res) => {
        if (!res.isConfirmed) return;
        this.api.patch<ApiResponse>(`/temporadas/${t.idtemporada}/cerrar`).subscribe({
          next: (r) => {
            this.cargarTemporadas();
            this.alerts.exito('Temporada cerrada', r.message || '');
          },
          error: (err) => this.alerts.error('Error', err.error?.message || 'No se pudo cerrar.'),
        });
      });
  }

  inscribirEquipo(): void {
    this.inscripcionIntentada.set(true);
    this.errorInscripcion.set('');
    const temp = this.temporadaActiva();
    if (!temp || !this.equipoAInscribir) {
      return;
    }

    this.api
      .post<ApiResponse>('/inscripciones', {
        temporada_id: temp.idtemporada,
        equipo_id: Number(this.equipoAInscribir),
      })
      .subscribe({
        next: (res) => {
          this.equipoAInscribir = '';
          this.inscripcionIntentada.set(false);
          this.cargarTemporadas();
          this.alerts.exito('Inscrito', res.message || '');
        },
        error: (err) => this.errorInscripcion.set(err.error?.message || 'No se pudo inscribir el equipo.'),
      });
  }

  retirarInscripcion(ins: any): void {
    this.alerts.confirmar('¿Retirar equipo?', `Se marcará a "${ins.equipo?.nombre}" como retirado de la temporada.`, 'Sí, retirar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/inscripciones/${ins.idinscripcion}/retirar`).subscribe({
        next: (res) => {
          this.cargarTemporadas();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'No se pudo retirar.'),
      });
    });
  }

  porcentajeCupo(): number {
    const t = this.temporadaActiva();
    if (!t || !t.cupo_equipos) return 0;
    return Math.min(100, Math.round((this.inscripciones().length / t.cupo_equipos) * 100));
  }
}
