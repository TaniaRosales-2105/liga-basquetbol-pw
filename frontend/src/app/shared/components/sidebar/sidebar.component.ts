import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { AlertService } from '../../../core/services/alert.service';

@Component({
  selector: 'app-sidebar',
  standalone: true,
  imports: [CommonModule, RouterLink, RouterLinkActive],
  templateUrl: './sidebar.component.html',
  styleUrl: './sidebar.component.css',
})
export class SidebarComponent {
  auth = inject(AuthService);
  private alerts = inject(AlertService);

  cerrarSesion(): void {
    this.alerts.confirmar('¿Cerrar sesión?', 'Saldrás del panel administrativo.', 'Sí, salir').then((res) => {
      if (res.isConfirmed) {
        this.auth.logout();
      }
    });
  }
}
