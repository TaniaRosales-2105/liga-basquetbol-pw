import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);
  private baseUrl = environment.apiUrl;

  get<T>(endpoint: string, paramsObj?: Record<string, string | number | boolean | null | undefined>): Observable<T> {
    let params = new HttpParams();
    if (paramsObj) {
      Object.entries(paramsObj).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') {
          params = params.set(k, String(v));
        }
      });
    }
    return this.http.get<T>(`${this.baseUrl}${endpoint}`, { params });
  }

  post<T>(endpoint: string, body: unknown): Observable<T> {
    return this.http.post<T>(`${this.baseUrl}${endpoint}`, body);
  }

  put<T>(endpoint: string, body: unknown): Observable<T> {
    return this.http.put<T>(`${this.baseUrl}${endpoint}`, body);
  }

  patch<T>(endpoint: string, body: unknown = {}): Observable<T> {
    return this.http.patch<T>(`${this.baseUrl}${endpoint}`, body);
  }

  delete<T>(endpoint: string): Observable<T> {
    return this.http.delete<T>(`${this.baseUrl}${endpoint}`);
  }

  descargarArchivo(endpoint: string, nombreArchivo: string, paramsObj?: Record<string, string | number | null | undefined>): void {
    let params = new HttpParams();
    if (paramsObj) {
      Object.entries(paramsObj).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') {
          params = params.set(k, String(v));
        }
      });
    }
    this.http.get(`${this.baseUrl}${endpoint}`, { params, responseType: 'blob' }).subscribe({
      next: (blob) => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = nombreArchivo;
        a.click();
        window.URL.revokeObjectURL(url);
      },
    });
  }

  logoUrl(logo?: string | null): string {
    if (!logo) {
      return 'assets/img/equipo-default.svg';
    }
    if (logo.startsWith('http://') || logo.startsWith('https://')) {
      return logo;
    }
    return `${environment.storageBaseUrl}${logo}`;
  }
}
