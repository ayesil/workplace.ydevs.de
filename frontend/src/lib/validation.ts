import { z } from 'zod';

// The CSP forbids eval. Without `jitless`, zod probes `new Function` once and
// the browser reports a CSP violation even though zod catches the error.
z.config({ jitless: true });

export { z };
