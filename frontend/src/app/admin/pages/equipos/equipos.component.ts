import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Equipo } from '../../../core/models/liga.models';
import { destruirDataTable, actualizarConDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-equipos-admin',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, SidebarComponent, CampoErrorComponent],
  templateUrl: './equipos.component.html',
  styleUrl: './equipos.component.css',
})
export class EquiposAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  api = inject(ApiService);
  private alerts = inject(AlertService);

  equipos = signal<Equipo[]>([]);
  mostrarTabla = signal(true);
  editandoId = signal<number | null>(null);
  previewLogo = signal<string>('assets/img/equipo-default.svg');
  errorArchivo = signal('');
  errorServidor = signal('');
  archivoLogo: File | null = null;

  form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(100)]],
    nombre_corto: ['', [Validators.maxLength(30)]],
    localidad: ['', [Validators.maxLength(100)]],
  });

  ngOnInit(): void {
    this.cargar();
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaEquiposAdmin');
  }

  cargar(): void {
    this.api.get<ApiResponse<Equipo[]>>('/equipos').subscribe({
      next: (res) => {
        actualizarConDataTable(
          '#tablaEquiposAdmin',
          this.mostrarTabla,
          () => this.equipos.set(res.data ?? []),
          this.cdr
        );
      },
    });
  }

  nuevo(): void {
    this.editandoId.set(null);
    this.archivoLogo = null;
    this.errorArchivo.set('');
    this.errorServidor.set('');
    this.previewLogo.set('assets/img/equipo-default.svg');
    this.form.reset({ nombre: '', nombre_corto: '', localidad: '' });
    abrirModal('modalEquipo');
  }

  confirmarEditar(eq: Equipo): void {
    this.alerts.confirmar('¿Editar equipo?', `Se abrirá el formulario para modificar "${eq.nombre}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editandoId.set(eq.idequipo);
      this.archivoLogo = null;
      this.errorArchivo.set('');
      this.errorServidor.set('');
      this.previewLogo.set(this.api.logoUrl(eq.logo));
      this.form.patchValue({
        nombre: eq.nombre,
        nombre_corto: eq.nombre_corto ?? '',
        localidad: eq.localidad ?? '',
      });
      abrirModal('modalEquipo');
    });
  }

  onArchivoSeleccionado(event: Event): void {
    this.errorArchivo.set('');
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const tiposPermitidos = ['image/png', 'image/jpeg', 'image/webp'];
    if (!tiposPermitidos.includes(file.type)) {
      this.errorArchivo.set('Formato no permitido. Solo se aceptan imágenes PNG, JPG o WEBP.');
      input.value = '';
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      this.errorArchivo.set('La imagen supera el tamaño máximo permitido de 2 MB.');
      input.value = '';
      return;
    }

    this.archivoLogo = file;
    const reader = new FileReader();
    reader.onload = () => this.previewLogo.set(String(reader.result));
    reader.readAsDataURL(file);
  }

  guardar(): void {
    this.errorServidor.set('');
    if (this.form.invalid || this.errorArchivo()) {
      this.form.markAllAsTouched();
      return;
    }

    const fd = new FormData();
    const { nombre, nombre_corto, localidad } = this.form.getRawValue();
    fd.append('nombre', nombre.trim());
    fd.append('nombre_corto', nombre_corto.trim());
    fd.append('localidad', localidad.trim());
    if (this.archivoLogo) {
      fd.append('logo', this.archivoLogo);
    }

    const id = this.editandoId();
    const req$ = id ? this.api.post<ApiResponse>(`/equipos/${id}`, fd) : this.api.post<ApiResponse>('/equipos', fd);
    req$.subscribe({
      next: (res) => {
        cerrarModal('modalEquipo');
        this.cargar();
        this.alerts.exito('Guardado', res.message || '');
      },
      error: (err) => this.errorServidor.set(err.error?.message || 'No se pudo guardar el equipo.'),
    });
  }

  toggleEstado(eq: Equipo): void {
    const accion = eq.activo ? 'dar de baja lógica' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} a "${eq.nombre}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/equipos/${eq.idequipo}/estado`).subscribe({
        next: (res) => {
          this.cargar();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'Operación fallida.'),
      });
    });
  }
}
