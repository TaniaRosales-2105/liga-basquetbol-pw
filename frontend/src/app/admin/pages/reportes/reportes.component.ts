import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { ApiService } from '../../../core/services/api.service';
import { ApiResponse, Temporada } from '../../../core/models/liga.models';

@Component({
  selector: 'app-reportes-admin',
  standalone: true,
  imports: [CommonModule, FormsModule, SidebarComponent],
  templateUrl: './reportes.component.html',
  styleUrl: './reportes.component.css',
})
export class ReportesAdminComponent implements OnInit {
  private api = inject(ApiService);

  temporadas = signal<Temporada[]>([]);
  jornadas = signal<any[]>([]);
  temporadaId = '';
  jornadaId = '';

  ngOnInit(): void {
    this.api.get<ApiResponse<Temporada[]>>('/temporadas').subscribe({
      next: (r) => {
        const lista = r.data ?? [];
        this.temporadas.set(lista);
        if (lista.length > 0) {
          this.temporadaId = String(lista[0].idtemporada);
          this.cargarJornadas();
        }
      },
    });
  }

  cargarJornadas(): void {
    if (!this.temporadaId) return;
    this.api.get<ApiResponse<any[]>>('/jornadas', { temporada_id: this.temporadaId }).subscribe({
      next: (r) => this.jornadas.set(r.data ?? []),
    });
  }

  descargar(tipo: 'posicionesPdf' | 'posicionesExcel' | 'calendarioPdf' | 'estadisticasExcel' | 'playoffsPdf'): void {
    const mapa = {
      posicionesPdf: ['/reportes/posiciones/pdf', 'tabla_posiciones_fiba.pdf'],
      posicionesExcel: ['/reportes/posiciones/excel', 'tabla_posiciones_fiba.xlsx'],
      calendarioPdf: ['/reportes/calendario/pdf', 'calendario_partidos.pdf'],
      estadisticasExcel: ['/reportes/estadisticas/excel', 'estadisticas_jugadores.xlsx'],
      playoffsPdf: ['/reportes/playoffs/pdf', 'cuadro_playoffs.pdf'],
    } as const;

    const [endpoint, archivo] = mapa[tipo];
    this.api.descargarArchivo(endpoint, archivo, {
      temporada_id: this.temporadaId,
      jornada_id: tipo === 'calendarioPdf' ? this.jornadaId : null,
    });
  }
}
