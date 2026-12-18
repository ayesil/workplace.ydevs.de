export interface ToastMessage {
  id: number;
  tone: 'info' | 'success' | 'danger';
  title: string;
  description?: string;
}

const MAX_VISIBLE = 3;
let nextId = 1;
let queue: ToastMessage[] = [];
const listeners = new Set<() => void>();

function emit(): void {
  for (const listener of listeners) {
    listener();
  }
}

/** Shows a toast from anywhere; at most three are visible, the oldest goes first. */
export function toast(message: Omit<ToastMessage, 'id'>): void {
  queue = [...queue, { ...message, id: nextId++ }].slice(-MAX_VISIBLE);
  emit();
}

export function dismissToast(id: number): void {
  queue = queue.filter((message) => message.id !== id);
  emit();
}

export const subscribeToasts = (listener: () => void) => {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
};

export const currentToasts = (): ToastMessage[] => queue;
