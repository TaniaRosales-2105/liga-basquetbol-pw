import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { SoloLetrasDirective } from '../../../shared/directives/solo-letras.directive';
import { SoloNumerosDirective } from '../../../shared/directives/solo-numeros.directive';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Entrenador, Equipo, Temporada } from '../../../core/models/liga.models';
import {
  correoEstrictoValidator,
  rangoFechasValidator,
  soloLetrasValidator,
  telefonoValidator,
} from '../../../shared/utils/form-validators';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-entrenadores-admin',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    SidebarComponent,
    CampoErrorComponent,
    SoloLetrasDirective,
    SoloNumerosDirective,
  ],
  templateUrl: './entrenadores.component.html',
  styleUrl: './entrenadores.component.css',
})
export class EntrenadoresAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private alerts = inject(AlertService);

  entrenadores = signal<Entrenador[]>([]);
  mostrarTabla = signal(true);
  temporadas = signal<Temporada[]>([]);
  equipos = signal<Equipo[]>([]);
  editandoId = signal<number | null>(null);
  errorServidor = signal('');
  errorAsignacion = signal('');

  form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(60), soloLetrasValidator()]],
    apellidos: ['', [Validators.required, Validators.maxLength(100), soloLetrasValidator()]],
    telefono: ['', [telefonoValidator()]],
    correo: ['', [correoEstrictoValidator()]],
  });

  formAsignar = this.fb.nonNullable.group(
    {
      temporada_id: ['', [Validators.required]],
      equipo_id: ['', [Validators.required]],
      entrenador_id: ['', [Validators.required]],
      fecha_inicio: [new Date().toISOString().slice(0, 10), [Validators.required]],
      fecha_fin: [''],
    },
    { validators: [rangoFechasValidator('fecha_inicio', 'fecha_fin')] }
  );

  ngOnInit(): void {
    this.cargar();
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.temporadas.set(lista);
        if (lista.length > 0) this.formAsignar.patchValue({ temporada_id: String(lista[0].idtemporada) });
      },
    });
    this.api.get<ApiResponse<Equipo[]>>('/equipos', { solo_activos: true }).subscribe({
      next: (r) => this.equipos.set(r.data ?? []),
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaEntrenadoresAdmin');
  }

  cargar(): void {
    this.api.get<ApiResponse<Entrenador[]>>('/entrenadores').subscribe({
      next: (res) => {
        actualizarConDataTable(
          '#tablaEntrenadoresAdmin',
          this.mostrarTabla,
          () => this.entrenadores.set(res.data ?? []),
          this.cdr
        );
      },
    });
  }

  nuevo(): void {
    this.editandoId.set(null);
    this.errorServidor.set('');
    this.form.reset({ nombre: '', apellidos: '', telefono: '', correo: '' });
    abrirModal('modalEntrenador');
  }

  confirmarEditar(e: Entrenador): void {
    this.alerts.confirmar('¿Editar entrenador?', `Se abrirá el formulario para modificar a "${e.nombre} ${e.apellidos}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editandoId.set(e.identrenador);
      this.errorServidor.set('');
      this.form.patchValue({
        nombre: e.nombre,
        apellidos: e.apellidos,
        telefono: e.telefono ?? '',
        correo: e.correo ?? '',
      });
      abrirModal('modalEntrenador');
    });
  }

  guardar(): void {
    this.errorServidor.set('');
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const id = this.editandoId();
    const raw = this.form.getRawValue();
    const payload = {
      ...raw,
      telefono: raw.telefono.trim() || null,
      correo: raw.correo.trim() || null,
    };
    const req$ = id ? this.api.put<ApiResponse>(`/entrenadores/${id}`, payload) : this.api.post<ApiResponse>('/entrenadores', payload);
    req$.subscribe({
      next: (res) => {
        cerrarModal('modalEntrenador');
        this.cargar();
        this.alerts.exito('Guardado', res.message || '');
      },
      error: (err) => this.errorServidor.set(err.error?.message || 'No se pudo guardar el entrenador.'),
    });
  }

  toggleEstado(e: Entrenador): void {
    const accion = e.activo ? 'dar de baja lógica' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} a "${e.nombre} ${e.apellidos}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/entrenadores/${e.identrenador}/estado`).subscribe({
        next: (res) => {
          this.cargar();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'Operación fallida.'),
      });
    });
  }

  asignar(): void {
    this.errorAsignacion.set('');
    if (this.formAsignar.invalid) {
      this.formAsignar.markAllAsTouched();
      return;
    }
    const v = this.formAsignar.getRawValue();
    this.api
      .post<ApiResponse>('/entrenadores/asignar', {
        temporada_id: Number(v.temporada_id),
        equipo_id: Number(v.equipo_id),
        entrenador_id: Number(v.entrenador_id),
        fecha_inicio: v.fecha_inicio,
        fecha_fin: v.fecha_fin || null,
      })
      .subscribe({
        next: (res) => {
          this.cargar();
          this.alerts.exito('Asignado', res.message || '');
        },
        error: (err) => this.errorAsignacion.set(err.error?.message || 'No se pudo asignar el entrenador.'),
      });
  }
}
