import { Injectable, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';
import { ApiService } from './api.service';
import { Usuario } from '../models/liga.models';

interface LoginResponse {
  success: boolean;
  message: string;
  token: string;
  usuario: Usuario;
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private api = inject(ApiService);
  private router = inject(Router);

  private readonly TOKEN_KEY = 'liga_admin_token';
  private readonly USER_KEY = 'liga_admin_user';

  usuarioActual = signal<Usuario | null>(this.cargarUsuarioGuardado());

  login(usuario: string, contrasena: string): Observable<LoginResponse> {
    return this.api.post<LoginResponse>('/auth/login', { usuario, contrasena }).pipe(
      tap((res) => {
        if (res.success && res.token) {
          localStorage.setItem(this.TOKEN_KEY, res.token);
          localStorage.setItem(this.USER_KEY, JSON.stringify(res.usuario));
          this.usuarioActual.set(res.usuario);
        }
      })
    );
  }

  logout(): void {
    if (this.obtenerToken()) {
      this.api.post('/auth/logout', {}).subscribe({
        complete: () => this.limpiarSesion(),
        error: () => this.limpiarSesion(),
      });
    } else {
      this.limpiarSesion();
    }
  }

  limpiarSesion(): void {
    localStorage.removeItem(this.TOKEN_KEY);
    localStorage.removeItem(this.USER_KEY);
    this.usuarioActual.set(null);
    this.router.navigate(['/admin/login']);
  }

  obtenerToken(): string | null {
    return localStorage.getItem(this.TOKEN_KEY);
  }

  estaAutenticado(): boolean {
    return !!this.obtenerToken();
  }

  esSuperadmin(): boolean {
    return this.usuarioActual()?.rol === 'superadmin';
  }

  private cargarUsuarioGuardado(): Usuario | null {
    const raw = localStorage.getItem(this.USER_KEY);
    if (!raw) return null;
    try {
      return JSON.parse(raw) as Usuario;
    } catch {
      return null;
    }
  }
}
