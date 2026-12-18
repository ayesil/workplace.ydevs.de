import { currentLocaleTag } from './i18n/i18n';

/**
 * Formatting through `Intl` in the UI language (S02-F21). Times are shown in
 * the browser's time zone; the server sends UTC.
 */

type DateInput = Date | string | number;

const toDate = (value: DateInput): Date => (value instanceof Date ? value : new Date(value));

export function formatDate(
  value: DateInput,
  style: 'short' | 'medium' | 'long' = 'medium',
): string {
  return new Intl.DateTimeFormat(currentLocaleTag(), { dateStyle: style }).format(toDate(value));
}

export function formatDateTime(value: DateInput): string {
  return new Intl.DateTimeFormat(currentLocaleTag(), {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(toDate(value));
}

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
  ['year', 31_536_000],
  ['month', 2_592_000],
  ['week', 604_800],
  ['day', 86_400],
  ['hour', 3600],
  ['minute', 60],
  ['second', 1],
];

/** "vor 5 Minuten" / "in 2 days"; under 45 seconds counts as "now". */
export function formatRelative(value: DateInput, now: Date = new Date()): string {
  const seconds = Math.round((toDate(value).getTime() - now.getTime()) / 1000);
  const format = new Intl.RelativeTimeFormat(currentLocaleTag(), { numeric: 'auto' });
  if (Math.abs(seconds) < 45) {
    return format.format(0, 'second');
  }
  const [unit, size] = UNITS.find(([, length]) => Math.abs(seconds) >= length) ?? ['second', 1];

  return format.format(Math.round(seconds / size), unit);
}

export function formatNumber(value: number, options: Intl.NumberFormatOptions = {}): string {
  return new Intl.NumberFormat(currentLocaleTag(), options).format(value);
}

/** Amounts are minor units (cents) to avoid floating-point money. */
export function formatCurrency(minorUnits: number, currency = 'EUR'): string {
  return new Intl.NumberFormat(currentLocaleTag(), { style: 'currency', currency }).format(
    minorUnits / 100,
  );
}
