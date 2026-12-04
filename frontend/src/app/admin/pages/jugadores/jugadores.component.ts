import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';
import { SoloLetrasDirective } from '../../../shared/directives/solo-letras.directive';
import { ApiService } from '../../../core/services/api.service';
import { AlertService } from '../../../core/services/alert.service';
import { ApiResponse, Equipo, Jugador, Temporada } from '../../../core/models/liga.models';
import { soloLetrasValidator } from '../../../shared/utils/form-validators';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';
import { abrirModal, cerrarModal } from '../../../shared/utils/modal.helper';

@Component({
  selector: 'app-jugadores-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, ReactiveFormsModule, SidebarComponent, CampoErrorComponent, SoloLetrasDirective],
  templateUrl: './jugadores.component.html',
  styleUrl: './jugadores.component.css',
})
export class JugadoresAdminComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private alerts = inject(AlertService);

  jugadores = signal<Jugador[]>([]);
  mostrarTabla = signal(true);
  temporadas = signal<Temporada[]>([]);
  equipos = signal<Equipo[]>([]);
  plantilla = signal<any[]>([]);
  editandoId = signal<number | null>(null);
  errorJugadorServidor = signal('');
  errorPlantillaServidor = signal('');

  form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(60), soloLetrasValidator()]],
    apellidos: ['', [Validators.required, Validators.maxLength(100), soloLetrasValidator()]],
    fecha_nacimiento: [''],
    altura_cm: [null as number | null, [Validators.min(100), Validators.max(250)]],
  });

  formPlantilla = this.fb.nonNullable.group({
    temporada_id: ['', [Validators.required]],
    equipo_id: ['', [Validators.required]],
    jugador_id: ['', [Validators.required]],
    numero_camiseta: [0, [Validators.required, Validators.min(0), Validators.max(99)]],
    posicion: ['Base'],
    fecha_alta: [new Date().toISOString().slice(0, 10), [Validators.required]],
  });

  ngOnInit(): void {
    this.cargarJugadores();
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.temporadas.set(lista);
        if (lista.length > 0) {
          this.formPlantilla.patchValue({ temporada_id: String(lista[0].idtemporada) });
          this.cargarPlantilla();
        }
      },
    });
    this.api.get<ApiResponse<Equipo[]>>('/equipos', { solo_activos: true }).subscribe({
      next: (r) => this.equipos.set(r.data ?? []),
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaJugadoresAdmin');
  }

  cargarJugadores(): void {
    this.api.get<ApiResponse<Jugador[]>>('/jugadores').subscribe({
      next: (res) => {
        actualizarConDataTable(
          '#tablaJugadoresAdmin',
          this.mostrarTabla,
          () => this.jugadores.set(res.data ?? []),
          this.cdr
        );
      },
    });
  }

  cargarPlantilla(): void {
    this.api
      .get<ApiResponse<any[]>>('/plantillas', {
        temporada_id: this.formPlantilla.value.temporada_id,
        equipo_id: this.formPlantilla.value.equipo_id,
      })
      .subscribe({ next: (res) => this.plantilla.set(res.data ?? []) });
  }

  nuevo(): void {
    this.editandoId.set(null);
    this.errorJugadorServidor.set('');
    this.form.reset({ nombre: '', apellidos: '', fecha_nacimiento: '', altura_cm: null });
    abrirModal('modalJugador');
  }

  confirmarEditar(j: Jugador): void {
    this.alerts.confirmar('¿Editar jugador?', `Se abrirá el formulario para modificar a "${j.nombre} ${j.apellidos}".`, 'Sí, editar').then((r) => {
      if (!r.isConfirmed) return;
      this.editandoId.set(j.idjugador);
      this.errorJugadorServidor.set('');
      this.form.patchValue({
        nombre: j.nombre,
        apellidos: j.apellidos,
        fecha_nacimiento: j.fecha_nacimiento ?? '',
        altura_cm: j.altura_cm ?? null,
      });
      abrirModal('modalJugador');
    });
  }

  guardarJugador(): void {
    this.errorJugadorServidor.set('');
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const id = this.editandoId();
    const payload = this.form.getRawValue();
    const req$ = id ? this.api.put<ApiResponse>(`/jugadores/${id}`, payload) : this.api.post<ApiResponse>('/jugadores', payload);
    req$.subscribe({
      next: (res) => {
        cerrarModal('modalJugador');
        this.cargarJugadores();
        this.alerts.exito('Guardado', res.message || '');
      },
      error: (err) => this.errorJugadorServidor.set(err.error?.message || 'No se pudo guardar el jugador.'),
    });
  }

  toggleEstado(j: Jugador): void {
    const accion = j.activo ? 'dar de baja lógica' : 'activar';
    this.alerts.confirmar('Confirmar acción', `¿Deseas ${accion} al jugador "${j.nombre} ${j.apellidos}"?`, 'Sí, confirmar').then((r) => {
      if (!r.isConfirmed) return;
      this.api.patch<ApiResponse>(`/jugadores/${j.idjugador}/estado`).subscribe({
        next: (res) => {
          this.cargarJugadores();
          this.alerts.exito('Actualizado', res.message || '');
        },
        error: (err) => this.alerts.error('Error', err.error?.message || 'No se pudo actualizar.'),
      });
    });
  }

  asignarAPlantilla(): void {
    this.errorPlantillaServidor.set('');
    if (this.formPlantilla.invalid) {
      this.formPlantilla.markAllAsTouched();
      return;
    }
    const raw = this.formPlantilla.getRawValue();
    this.api
      .post<ApiResponse>('/plantillas/asignar', {
        temporada_id: Number(raw.temporada_id),
        equipo_id: Number(raw.equipo_id),
        jugador_id: Number(raw.jugador_id),
        numero_camiseta: raw.numero_camiseta,
        posicion: raw.posicion,
        fecha_alta: raw.fecha_alta,
      })
      .subscribe({
        next: (res) => {
          this.cargarPlantilla();
          this.alerts.exito('Asignado', res.message || '');
        },
        error: (err) => this.errorPlantillaServidor.set(err.error?.message || 'No se pudo asignar el jugador.'),
      });
  }

  darDeBajaPlantilla(item: any): void {
    this.alerts
      .confirmar('¿Dar de baja de plantilla?', `Se dará de baja a "${item.jugador?.nombre} ${item.jugador?.apellidos}" conservando su historial.`, 'Sí, dar de baja')
      .then((r) => {
        if (!r.isConfirmed) return;
        this.api.patch<ApiResponse>(`/plantillas/${item.idjugador_equipo}/baja`).subscribe({
          next: (res) => {
            this.cargarPlantilla();
            this.alerts.exito('Baja aplicada', res.message || '');
          },
          error: (err) => this.alerts.error('Error', err.error?.message || 'No se pudo dar de baja.'),
        });
      });
  }
}
