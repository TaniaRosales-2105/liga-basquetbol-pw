import { AbstractControl, ValidationErrors, ValidatorFn } from '@angular/forms';

export const SOLO_LETRAS_REGEX = /^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s]+$/;
export const TELEFONO_REGEX = /^[0-9]{7,15}$/;
export const CORREO_ESTRICTO_REGEX = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

export function soloLetrasValidator(): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const val = String(control.value ?? '').trim();
    if (!val) return null;
    if (/[0-9]/.test(val)) {
      return { contieneNumeros: true };
    }
    return SOLO_LETRAS_REGEX.test(val) ? null : { soloLetras: true };
  };
}

export function telefonoValidator(): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const val = String(control.value ?? '').trim();
    if (!val) return null;
    if (/[^0-9]/.test(val)) {
      return { soloNumeros: true };
    }
    return TELEFONO_REGEX.test(val) ? null : { telefonoLongitud: true };
  };
}

export function correoEstrictoValidator(): ValidatorFn {
  return (control: AbstractControl): ValidationErrors | null => {
    const val = String(control.value ?? '').trim();
    if (!val) return null;
    return CORREO_ESTRICTO_REGEX.test(val) ? null : { correoInvalido: true };
  };
}

export function rangoFechasValidator(inicioKey: string, finKey: string): ValidatorFn {
  return (group: AbstractControl): ValidationErrors | null => {
    const inicio = group.get(inicioKey)?.value;
    const fin = group.get(finKey)?.value;
    if (!inicio || !fin) return null;
    return fin < inicio ? { fechaFinMenor: true } : null;
  };
}

export function distintosValidator(campoA: string, campoB: string, errorKey = 'mismosValores'): ValidatorFn {
  return (group: AbstractControl): ValidationErrors | null => {
    const a = group.get(campoA)?.value;
    const b = group.get(campoB)?.value;
    if (a === '' || a === null || a === undefined || b === '' || b === null || b === undefined) {
      return null;
    }
    return String(a) === String(b) ? { [errorKey]: true } : null;
  };
}
