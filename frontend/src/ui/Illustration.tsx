import type { ReactElement } from 'react';

/**
 * In-house illustration set (design system §7): monoline, 1.5 stroke,
 * 24-unit grid, neutral line (`currentColor`) plus one accent stroke.
 * Decorative: always next to text that says the same.
 */
export type IllustrationName =
  'empty' | 'not-found' | 'no-permission' | 'error' | 'offline' | 'success';

const ART: Record<IllustrationName, ReactElement> = {
  empty: (
    <>
      <rect x="4" y="6" width="16" height="13" rx="2" />
      <path d="M4 12h4l1.5 2.5h5L16 12h4" />
      <path className="ui-art-accent" d="M9 3.5 12 5l3-1.5" />
    </>
  ),
  'not-found': (
    <>
      <circle cx="10.5" cy="10.5" r="5.5" />
      <path d="m15 15 5 5" />
      <path
        className="ui-art-accent"
        d="M8.5 9.5c.4-1 1.2-1.5 2.1-1.5 1.1 0 1.9.8 1.9 1.7 0 1.3-1.9 1.4-1.9 2.6M10.6 14h.01"
      />
    </>
  ),
  'no-permission': (
    <>
      <rect x="5" y="10.5" width="14" height="9.5" rx="2" />
      <path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" />
      <path className="ui-art-accent" d="M12 14v2.5" />
    </>
  ),
  error: (
    <>
      <path d="M10.3 4.2 3.4 16.5A2 2 0 0 0 5.1 19.5h13.8a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z" />
      <path className="ui-art-accent" d="M12 9.5v4M12 16.5h.01" />
    </>
  ),
  offline: (
    <>
      <path d="M2.5 9a14 14 0 0 1 19 0M5.5 12.5a9.5 9.5 0 0 1 13 0M8.5 16a5 5 0 0 1 7 0" />
      <path className="ui-art-accent" d="m4 4 16 16" />
    </>
  ),
  success: (
    <>
      <circle cx="12" cy="12" r="8.5" />
      <path className="ui-art-accent" d="m8.5 12.2 2.4 2.3 4.6-4.8" />
    </>
  ),
};

export function Illustration({ name }: { name: IllustrationName }) {
  return (
    <svg
      className="ui-state__art"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.5"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden
      focusable={false}
      data-illustration={name}
    >
      {ART[name]}
    </svg>
  );
}
