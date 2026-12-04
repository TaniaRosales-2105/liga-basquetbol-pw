import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';

@Component({
  selector: 'app-navbar',
  standalone: true,
  imports: [CommonModule, RouterLink, RouterLinkActive],
  templateUrl: './navbar.component.html',
  styleUrl: './navbar.component.css',
})
export class NavbarComponent implements OnInit {
  auth = inject(AuthService);
  temporadaEstado = inject(TemporadaEstadoService);

  ngOnInit(): void {
    this.temporadaEstado.cargarTemporadas();
  }

  onCambiarTemporada(event: Event): void {
    const id = Number((event.target as HTMLSelectElement).value);
    if (id > 0) {
      this.temporadaEstado.seleccionarTemporada(id);
    }
  }
}
