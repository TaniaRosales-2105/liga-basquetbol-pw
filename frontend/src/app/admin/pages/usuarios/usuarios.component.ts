import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { SoloLetrasDirective } from '../../../shared/directives/solo-letras.directive';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Usuario } from '../../../core/models/liga.models';
import { correoEstrictoValidator, soloLetrasValidator } from '../../../shared/utils/form-validators';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-usuarios-admin',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, SidebarComponent, CampoErrorComponent, SoloLetrasDirective],
  templateUrl: './usuarios.component.html',
  styleUrl: './usuarios.component.css',
})
export class UsuariosAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private alerts = inject(AlertService);

  usuarios = signal<Usuario[]>([]);
  mostrarTabla = signal(true);
  editandoId = signal<number | null>(null);
  errorServidor = signal('');

  form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(100), soloLetrasValidator()]],
    usuario: ['', [Validators.required, Validators.maxLength(50)]],
    rol: ['admin' as 'admin' | 'superadmin', [Validators.required]],
    correo: ['', [correoEstrictoValidator()]],
    contrasena: ['', [Validators.minLength(8)]],
  });

  ngOnInit(): void {
    this.cargar();
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaUsuariosAdmin');
  }

  cargar(): void {
    this.api.get<ApiResponse<Usuario[]>>('/usuarios').subscribe({
      next: (r) => {
        actualizarConDataTable('#tablaUsuariosAdmin', this.mostrarTabla, () => this.usuarios.set(r.data ?? []), this.cdr);
      },
    });
  }

  nuevo(): void {
    this.editandoId.set(null);
    this.errorServidor.set('');
    this.form.controls.contrasena.setValidators([Validators.required, Validators.minLength(8)]);
    this.form.controls.contrasena.updateValueAndValidity();
    this.form.reset({ nombre: '', usuario: '', rol: 'admin', correo: '', contrasena: '' });
    abrirModal('modalUsuario');
  }

  confirmarEditar(u: Usuario): void {
    this.alerts.confirmar('¿Editar usuario?', `Se abrirá el formulario para modificar a "${u.usuario}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editandoId.set(u.idusuario);
      this.errorServidor.set('');
      this.form.controls.contrasena.setValidators([Validators.minLength(8)]);
      this.form.controls.contrasena.updateValueAndValidity();
      this.form.patchValue({
        nombre: u.nombre,
        usuario: u.usuario,
        rol: u.rol,
        correo: u.correo ?? '',
        contrasena: '',
      });
      abrirModal('modalUsuario');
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
      correo: raw.correo.trim() || null,
    };
    const req$ = id ? this.api.put<ApiResponse>(`/usuarios/${id}`, payload) : this.api.post<ApiResponse>('/usuarios', payload);

    req$.subscribe({
      next: (r) => {
        cerrarModal('modalUsuario');
        this.cargar();
        this.alerts.exito('Guardado', r.message || '');
      },
      error: (err) => this.errorServidor.set(err.error?.message || 'No se pudo guardar el usuario.'),
    });
  }

  toggleEstado(u: Usuario): void {
    const accion = u.activo ? 'desactivar' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} la cuenta "${u.usuario}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/usuarios/${u.idusuario}/estado`).subscribe({
        next: (res) => {
          this.cargar();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('No permitido', err.error?.message || 'No se pudo cambiar estado.'),
      });
    });
  }
}
