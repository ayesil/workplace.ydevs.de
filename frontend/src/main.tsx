import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from '@/app/App';
import { applyCspNonce } from '@/lib/csp';
import { applyAppearance, watchSystemTheme } from '@/lib/theme/theme';
import '@/styles/globals.css';

const container = document.getElementById('root');
if (container === null) {
  throw new Error('Root element #root is missing in index.html.');
}

applyCspNonce();
applyAppearance();
watchSystemTheme();

createRoot(container).render(
  <StrictMode>
    <App />
  </StrictMode>,
);
