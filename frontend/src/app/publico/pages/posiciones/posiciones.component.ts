import { ChangeDetectorRef, Component, OnDestroy, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, PosicionFiba } from '../../../core/models/liga.models';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';

@Component({
  selector: 'app-posiciones-publico',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './posiciones.component.html',
  styleUrl: './posiciones.component.css',
})
export class PosicionesPublicoComponent implements OnDestroy {
  private cdr = inject(ChangeDetectorRef);
  api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  posiciones = signal<PosicionFiba[]>([]);
  mostrarTabla = signal(true);

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarPosiciones(id);
      }
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaPosicionesPublico');
  }

  cargarPosiciones(temporadaId: number): void {
    this.api.get<ApiResponse<PosicionFiba[]>>('/publico/posiciones', { temporada_id: temporadaId }).subscribe({
      next: (res) => {
        actualizarConDataTable(
          '#tablaPosicionesPublico',
          this.mostrarTabla,
          () => this.posiciones.set(res.data ?? []),
          this.cdr,
          { paging: false, info: false }
        );
      },
    });
  }
}
