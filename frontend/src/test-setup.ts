import '@testing-library/jest-dom/vitest';
import { resetCsrfToken } from '@/lib/api/client';

// jsdom has no object URLs; the recovery code download needs one.
URL.createObjectURL = () => 'blob:test';
URL.revokeObjectURL = () => undefined;

// Browser APIs the UI primitives (Radix) use and jsdom lacks.
class ResizeObserverStub {
  observe(): void {}
  unobserve(): void {}
  disconnect(): void {}
}
globalThis.ResizeObserver ??= ResizeObserverStub;
Object.assign(Element.prototype, {
  hasPointerCapture: () => false,
  releasePointerCapture: () => undefined,
  scrollIntoView: () => undefined,
});

// jsdom does not scroll; the router calls scrollTo on navigation.
window.scrollTo = () => undefined;

// jsdom has no modal dialog API.
HTMLDialogElement.prototype.showModal = function showModal(this: HTMLDialogElement) {
  this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close = function close(this: HTMLDialogElement) {
  this.removeAttribute('open');
  this.dispatchEvent(new Event('close'));
};

afterEach(() => {
  vi.unstubAllGlobals();
  resetCsrfToken();
  window.localStorage.clear();
});
