import { ChangeDetectorRef, Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { ApiService } from '../../../core/services/api.service';
import { ApiResponse, PosicionFiba, Temporada } from '../../../core/models/liga.models';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';

@Component({
  selector: 'app-posiciones-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, SidebarComponent],
  templateUrl: './posiciones-admin.component.html',
  styleUrl: './posiciones-admin.component.css',
})
export class PosicionesAdminComponent implements OnInit, OnDestroy {
  private cdr = inject(ChangeDetectorRef);
  api = inject(ApiService);

  temporadas = signal<Temporada[]>([]);
  posiciones = signal<PosicionFiba[]>([]);
  mostrarTabla = signal(true);
  temporadaId = '';

  ngOnInit(): void {
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.temporadas.set(lista);
        if (lista.length > 0) {
          this.temporadaId = String(lista[0].idtemporada);
          this.cargarPosiciones();
        }
      },
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaPosicionesAdmin');
  }

  cargarPosiciones(): void {
    const tid = Number(this.temporadaId);
    if (!tid) return;

    this.api.get<ApiResponse<PosicionFiba[]>>('/publico/posiciones', { temporada_id: tid }).subscribe({
      next: (res) => {
        actualizarConDataTable(
          '#tablaPosicionesAdmin',
          this.mostrarTabla,
          () => this.posiciones.set(res.data ?? []),
          this.cdr,
          { paging: false, info: false }
        );
      },
    });
  }

  descargarPdf(): void {
    this.api.descargarArchivo('/reportes/posiciones/pdf', 'tabla_posiciones_fiba.pdf', {
      temporada_id: this.temporadaId,
    });
  }

  descargarExcel(): void {
    this.api.descargarArchivo('/reportes/posiciones/excel', 'tabla_posiciones_fiba.xlsx', {
      temporada_id: this.temporadaId,
    });
  }
}
