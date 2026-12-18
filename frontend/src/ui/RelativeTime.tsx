import { formatDateTime, formatRelative } from '@/lib/format';
import { Tooltip } from './Popover';

interface RelativeTimeProps {
  value: Date | string;
  /** Reference time, for stories and tests; defaults to now. */
  now?: Date;
}

/**
 * "vor 5 Minuten" with the exact time in a tooltip (S02-F21). The element is
 * focusable, so keyboard users reach the tooltip, and `datetime` carries the
 * machine-readable time for assistive technology.
 */
export function RelativeTime({ value, now }: RelativeTimeProps) {
  const date = value instanceof Date ? value : new Date(value);
  const absolute = formatDateTime(date);

  return (
    <Tooltip content={absolute}>
      <time
        className="ui-time"
        dateTime={date.toISOString()}
        // oxlint-disable-next-line jsx-a11y/no-noninteractive-tabindex -- keyboard access to the tooltip with the exact time
        tabIndex={0}
        aria-label={`${formatRelative(date, now)} (${absolute})`}
      >
        {formatRelative(date, now)}
      </time>
    </Tooltip>
  );
}
