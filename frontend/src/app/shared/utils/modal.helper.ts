export function abrirModal(modalId: string): void {
  const el = document.getElementById(modalId);
  const bs = (window as any).bootstrap;
  if (!el || !bs?.Modal) return;
  const instance = bs.Modal.getOrCreateInstance(el);
  instance.show();
}

export function cerrarModal(modalId: string): void {
  const el = document.getElementById(modalId);
  const bs = (window as any).bootstrap;
  if (el && bs?.Modal) {
    const instance = bs.Modal.getInstance(el) ?? bs.Modal.getOrCreateInstance(el);
    instance.hide();
  }
}
