import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from '@/app/App';
import { applyCspNonce } from '@/lib/csp';
import { i18nReady } from '@/lib/i18n/i18n';
import { applyAppearance, watchSystemTheme } from '@/lib/theme/theme';
import '@/styles/globals.css';

const container = document.getElementById('root');
if (container === null) {
  throw new Error('Root element #root is missing in index.html.');
}

applyCspNonce();
applyAppearance();
watchSystemTheme();

// English loads on demand; render once the detected language is ready.
void i18nReady.finally(() => {
  createRoot(container).render(
    <StrictMode>
      <App />
    </StrictMode>,
  );
});
