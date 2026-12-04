import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { SoloLetrasDirective } from '../../../shared/directives/solo-letras.directive';
import { SoloNumerosDirective } from '../../../shared/directives/solo-numeros.directive';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Arbitro, Cancha } from '../../../core/models/liga.models';
import { correoEstrictoValidator, soloLetrasValidator, telefonoValidator } from '../../../shared/utils/form-validators';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-canchas-arbitros-admin',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    SidebarComponent,
    CampoErrorComponent,
    SoloLetrasDirective,
    SoloNumerosDirective,
  ],
  templateUrl: './canchas-arbitros.component.html',
  styleUrl: './canchas-arbitros.component.css',
})
export class CanchasArbitrosAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private alerts = inject(AlertService);

  canchas = signal<Cancha[]>([]);
  arbitros = signal<Arbitro[]>([]);
  mostrarCanchas = signal(true);
  mostrarArbitros = signal(true);
  editCanchaId = signal<number | null>(null);
  editArbitroId = signal<number | null>(null);
  errorCanchaServidor = signal('');
  errorArbitroServidor = signal('');

  formCancha = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(100)]],
    direccion: ['', [Validators.required, Validators.maxLength(200)]],
    localidad: ['', [Validators.maxLength(100)]],
    capacidad: [null as number | null, [Validators.min(0)]],
  });

  formArbitro = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(60), soloLetrasValidator()]],
    apellidos: ['', [Validators.required, Validators.maxLength(100), soloLetrasValidator()]],
    telefono: ['', [telefonoValidator()]],
    correo: ['', [correoEstrictoValidator()]],
  });

  ngOnInit(): void {
    this.cargarCanchas();
    this.cargarArbitros();
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaCanchasAdmin');
    destruirDataTable('#tablaArbitrosAdmin');
  }

  cargarCanchas(): void {
    this.api.get<ApiResponse<Cancha[]>>('/canchas').subscribe({
      next: (res) => {
        actualizarConDataTable('#tablaCanchasAdmin', this.mostrarCanchas, () => this.canchas.set(res.data ?? []), this.cdr);
      },
    });
  }

  cargarArbitros(): void {
    this.api.get<ApiResponse<Arbitro[]>>('/arbitros').subscribe({
      next: (res) => {
        actualizarConDataTable('#tablaArbitrosAdmin', this.mostrarArbitros, () => this.arbitros.set(res.data ?? []), this.cdr);
      },
    });
  }

  nuevaCancha(): void {
    this.editCanchaId.set(null);
    this.errorCanchaServidor.set('');
    this.formCancha.reset({ nombre: '', direccion: '', localidad: '', capacidad: null });
    abrirModal('modalCancha');
  }

  confirmarEditarCancha(c: Cancha): void {
    this.alerts.confirmar('¿Editar cancha?', `Se abrirá el formulario para modificar "${c.nombre}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editCanchaId.set(c.idcancha);
      this.errorCanchaServidor.set('');
      this.formCancha.patchValue({
        nombre: c.nombre,
        direccion: c.direccion,
        localidad: c.localidad ?? '',
        capacidad: c.capacidad ?? null,
      });
      abrirModal('modalCancha');
    });
  }

  guardarCancha(): void {
    this.errorCanchaServidor.set('');
    if (this.formCancha.invalid) {
      this.formCancha.markAllAsTouched();
      return;
    }
    const id = this.editCanchaId();
    const req$ = id
      ? this.api.put<ApiResponse>(`/canchas/${id}`, this.formCancha.getRawValue())
      : this.api.post<ApiResponse>('/canchas', this.formCancha.getRawValue());
    req$.subscribe({
      next: (res) => {
        cerrarModal('modalCancha');
        this.cargarCanchas();
        this.alerts.exito('Guardado', res.message || '');
      },
      error: (err) => this.errorCanchaServidor.set(err.error?.message || 'No se pudo guardar la cancha.'),
    });
  }

  toggleCancha(c: Cancha): void {
    const accion = c.activo ? 'dar de baja lógica' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} la cancha "${c.nombre}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/canchas/${c.idcancha}/estado`).subscribe({
        next: (res) => {
          this.cargarCanchas();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'Operación fallida.'),
      });
    });
  }

  nuevoArbitro(): void {
    this.editArbitroId.set(null);
    this.errorArbitroServidor.set('');
    this.formArbitro.reset({ nombre: '', apellidos: '', telefono: '', correo: '' });
    abrirModal('modalArbitro');
  }

  confirmarEditarArbitro(a: Arbitro): void {
    this.alerts.confirmar('¿Editar árbitro?', `Se abrirá el formulario para modificar a "${a.nombre} ${a.apellidos}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editArbitroId.set(a.idarbitro);
      this.errorArbitroServidor.set('');
      this.formArbitro.patchValue({
        nombre: a.nombre,
        apellidos: a.apellidos,
        telefono: a.telefono ?? '',
        correo: a.correo ?? '',
      });
      abrirModal('modalArbitro');
    });
  }

  guardarArbitro(): void {
    this.errorArbitroServidor.set('');
    if (this.formArbitro.invalid) {
      this.formArbitro.markAllAsTouched();
      return;
    }
    const id = this.editArbitroId();
    const raw = this.formArbitro.getRawValue();
    const payload = {
      ...raw,
      telefono: raw.telefono.trim() || null,
      correo: raw.correo.trim() || null,
    };
    const req$ = id ? this.api.put<ApiResponse>(`/arbitros/${id}`, payload) : this.api.post<ApiResponse>('/arbitros', payload);
    req$.subscribe({
      next: (res) => {
        cerrarModal('modalArbitro');
        this.cargarArbitros();
        this.alerts.exito('Guardado', res.message || '');
      },
      error: (err) => this.errorArbitroServidor.set(err.error?.message || 'No se pudo guardar el árbitro.'),
    });
  }

  toggleArbitro(a: Arbitro): void {
    const accion = a.activo ? 'dar de baja lógica' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} a "${a.nombre} ${a.apellidos}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/arbitros/${a.idarbitro}/estado`).subscribe({
        next: (res) => {
          this.cargarArbitros();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'Operación fallida.'),
      });
    });
  }
}
