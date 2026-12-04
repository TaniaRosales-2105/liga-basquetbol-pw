import { ChangeDetectorRef, WritableSignal } from '@angular/core';

declare const $: any;

const timersPendientes = new Map<string, ReturnType<typeof setTimeout>>();

function cancelarTimer(selector: string): void {
  const timer = timersPendientes.get(selector);
  if (timer !== undefined) {
    clearTimeout(timer);
    timersPendientes.delete(selector);
  }
}

export function destruirDataTable(selector: string): void {
  cancelarTimer(selector);
  if (typeof $ === 'undefined' || !$.fn?.DataTable) {
    return;
  }
  const tabla = $(selector);
  if (tabla.length && $.fn.DataTable.isDataTable(tabla)) {
    tabla.DataTable().destroy(false);
  }
}

export function reiniciarDataTable(
  selector: string,
  opcionesExtra: Record<string, unknown> = {},
  cdr?: ChangeDetectorRef
): void {
  cancelarTimer(selector);

  if (cdr) {
    cdr.detectChanges();
  }

  if (typeof $ === 'undefined' || !$.fn?.DataTable) {
    return;
  }

  const timer = setTimeout(() => {
    timersPendientes.delete(selector);
    const tabla = $(selector);
    if (!tabla.length) {
      return;
    }

    if ($.fn.DataTable.isDataTable(tabla)) {
      tabla.DataTable().destroy(false);
    }

    tabla.DataTable({
      pageLength: 10,
      language: {
        search: 'Buscar:',
        lengthMenu: 'Mostrar _MENU_ registros',
        info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty: 'Sin registros disponibles',
        zeroRecords: 'No se encontraron coincidencias',
        paginate: {
          first: 'Primero',
          last: 'Último',
          next: 'Siguiente',
          previous: 'Anterior',
        },
      },
      ...opcionesExtra,
    });
  }, 0);

  timersPendientes.set(selector, timer);
}

/**
 * Desmonta temporalmente la tabla del DOM de Angular para que DataTables
 * nunca corrompa los marcadores @for al crear, editar o dar de baja filas.
 */
export function actualizarConDataTable(
  selector: string,
  visibleSignal: WritableSignal<boolean>,
  actualizarDatos: () => void,
  cdr: ChangeDetectorRef,
  opcionesExtra: Record<string, unknown> = {}
): void {
  destruirDataTable(selector);
  visibleSignal.set(false);
  cdr.detectChanges();

  actualizarDatos();
  visibleSignal.set(true);
  cdr.detectChanges();

  reiniciarDataTable(selector, opcionesExtra);
}
