import { Injectable } from '@angular/core';
import Swal, { SweetAlertResult } from 'sweetalert2';

@Injectable({ providedIn: 'root' })
export class AlertService {
  exito(titulo: string, texto = ''): Promise<SweetAlertResult> {
    return Swal.fire({
      icon: 'success',
      title: titulo,
      text: texto,
      confirmButtonColor: '#ea580c',
      timer: 2600,
      timerProgressBar: true,
    });
  }

  error(titulo: string, texto = 'Ocurrió un error inesperado.'): Promise<SweetAlertResult> {
    return Swal.fire({
      icon: 'error',
      title: titulo,
      text: texto,
      confirmButtonColor: '#0f172a',
    });
  }

  advertencia(titulo: string, texto = ''): Promise<SweetAlertResult> {
    return Swal.fire({
      icon: 'warning',
      title: titulo,
      text: texto,
      confirmButtonColor: '#ea580c',
    });
  }

  confirmar(titulo: string, texto: string, textoConfirmar = 'Sí, continuar'): Promise<SweetAlertResult> {
    return Swal.fire({
      icon: 'question',
      title: titulo,
      text: texto,
      showCancelButton: true,
      confirmButtonText: textoConfirmar,
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#ea580c',
      cancelButtonColor: '#64748b',
    });
  }
}
