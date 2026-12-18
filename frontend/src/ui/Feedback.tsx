import { CircleAlert, CircleCheck, Info, TriangleAlert, X } from 'lucide-react';
import { Progress as RadixProgress } from 'radix-ui';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from './Button';
import { cx } from './cx';
import { Heading, Text } from './Typography';
import { Icon } from './Icon';
import { Illustration, type IllustrationName } from './Illustration';

export type Tone = 'info' | 'success' | 'warning' | 'danger';

const TONE_ICON = {
  info: Info,
  success: CircleCheck,
  warning: TriangleAlert,
  danger: CircleAlert,
} as const;

interface InlineAlertProps {
  tone: Tone;
  title?: string;
  children: ReactNode;
  action?: ReactNode;
  onDismiss?: () => void;
  className?: string;
}

/**
 * Feedback next to the content it is about. The tone is shown by icon and
 * text, never by colour alone. Danger and warning interrupt screen readers
 * (`role="alert"`); the others are polite (`role="status"`).
 */
export function InlineAlert({
  tone,
  title,
  children,
  action,
  onDismiss,
  className,
}: InlineAlertProps) {
  const { t } = useTranslation('ui');

  return (
    <div
      className={cx('ui-alert alert', className)}
      data-tone={tone}
      role={tone === 'danger' || tone === 'warning' ? 'alert' : 'status'}
    >
      <Icon icon={TONE_ICON[tone]} />
      <div className="ui-alert__body">
        {title === undefined ? null : <span className="ui-alert__title">{title}</span>}
        <div>{children}</div>
        {action}
      </div>
      {onDismiss === undefined ? null : (
        <button
          type="button"
          className="ui-button"
          data-variant="ghost"
          data-size="s"
          data-icon-only=""
          aria-label={t('dismiss')}
          onClick={onDismiss}
        >
          <Icon icon={X} size="s" />
        </button>
      )}
    </div>
  );
}

/** Step 01 API: `error` maps to the danger tone. */
export function Alert({
  tone,
  children,
}: {
  tone: 'error' | 'success' | 'info';
  children: ReactNode;
}) {
  return <InlineAlert tone={tone === 'error' ? 'danger' : tone}>{children}</InlineAlert>;
}

/** Page-wide message at the top of the content (maintenance, offline, read-only access). */
export function Banner(props: InlineAlertProps) {
  return <InlineAlert {...props} className="ui-banner" />;
}

interface ProgressProps {
  label: string;
  value: number;
  max?: number;
}

export function Progress({ label, value, max = 100 }: ProgressProps) {
  const ratio = Math.min(Math.max(value / max, 0), 1);

  return (
    <RadixProgress.Root className="ui-progress" value={value} max={max} aria-label={label}>
      <RadixProgress.Indicator
        className="ui-progress__bar"
        data-ratio={ratio}
        ref={(element) => {
          // A CSSOM property, not a style attribute: allowed by the CSP.
          element?.style.setProperty('transform', `scaleX(${String(ratio)})`);
        }}
      />
    </RadixProgress.Root>
  );
}

/** Placeholder with the shape of the content that is loading (no spinners). */
export function Skeleton({ shape = 'line' }: { shape?: 'line' | 'title' | 'avatar' | 'card' }) {
  return <span className="ui-skeleton" data-shape={shape} aria-hidden />;
}

/** A labelled group of skeletons that announces "loading" once. */
export function SkeletonGroup({ children }: { children: ReactNode }) {
  const { t } = useTranslation('ui');

  return (
    <output className="ui-stack" data-gap="3" aria-busy="true" aria-label={t('loading')}>
      {children}
    </output>
  );
}

interface StateProps {
  illustration: IllustrationName;
  title: string;
  text: string;
  action?: ReactNode;
  headingLevel?: 1 | 2 | 3;
}

/** Teaching empty state: one sentence and one primary action. */
export function EmptyState({ illustration, title, text, action, headingLevel = 2 }: StateProps) {
  return (
    <div className="ui-state">
      <Illustration name={illustration} />
      <Heading level={headingLevel} size="xl">
        {title}
      </Heading>
      <Text tone="muted">{text}</Text>
      {action}
    </div>
  );
}

interface ErrorStateProps {
  title?: string;
  text?: string;
  onRetry?: () => void;
  requestId?: string | undefined;
  headingLevel?: 1 | 2 | 3;
}

/** Recoverable error with retry and the request ID for support. */
export function ErrorState({ title, text, onRetry, requestId, headingLevel = 2 }: ErrorStateProps) {
  const { t } = useTranslation('ui');

  return (
    <div className="ui-state" role="alert">
      <Illustration name="error" />
      <Heading level={headingLevel} size="xl">
        {title ?? t('error.title')}
      </Heading>
      <Text tone="muted">{text ?? t('error.text')}</Text>
      {requestId === undefined ? null : (
        <Text size="sm" tone="muted" numeric>
          {t('error.requestId', { id: requestId })}
        </Text>
      )}
      {onRetry === undefined ? null : (
        <Button variant="primary" onClick={onRetry}>
          {t('retry')}
        </Button>
      )}
    </div>
  );
}

/** Shown instead of content the user may not see (G41). */
export function PermissionNotice({
  action,
  headingLevel = 2,
}: {
  action?: ReactNode;
  headingLevel?: 1 | 2 | 3;
}) {
  const { t } = useTranslation('ui');

  return (
    <div className="ui-state">
      <Illustration name="no-permission" />
      <Heading level={headingLevel} size="xl">
        {t('permission.title')}
      </Heading>
      <Text tone="muted">{t('permission.text')}</Text>
      {action}
    </div>
  );
}
