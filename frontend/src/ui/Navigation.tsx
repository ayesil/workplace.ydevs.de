import { Check, ChevronLeft, ChevronRight } from 'lucide-react';
import { Tabs as RadixTabs, ToggleGroup } from 'radix-ui';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Icon } from './Icon';
import { VisuallyHidden } from './Layout';

export interface TabItem {
  value: string;
  label: string;
  content: ReactNode;
}

/** Arrow keys move between tabs (roving tabindex); Tab moves into the panel. */
export function Tabs({
  label,
  items,
  value,
  onChange,
}: {
  label: string;
  items: TabItem[];
  value?: string;
  onChange?: (value: string) => void;
}) {
  return (
    <RadixTabs.Root
      {...(value === undefined ? { defaultValue: items[0]?.value ?? '' } : { value })}
      {...(onChange === undefined ? {} : { onValueChange: onChange })}
    >
      <RadixTabs.List className="ui-tabs__list" aria-label={label}>
        {items.map((item) => (
          <RadixTabs.Trigger key={item.value} value={item.value} className="ui-tabs__tab">
            {item.label}
          </RadixTabs.Trigger>
        ))}
      </RadixTabs.List>
      {items.map((item) => (
        <RadixTabs.Content key={item.value} value={item.value} className="ui-tabs__panel">
          {item.content}
        </RadixTabs.Content>
      ))}
    </RadixTabs.Root>
  );
}

interface SegmentedControlProps {
  label: string;
  value: string;
  onChange: (value: string) => void;
  options: { value: string; label: string }[];
}

/** A small set of exclusive views or modes; one is always selected. */
export function SegmentedControl({ label, value, onChange, options }: SegmentedControlProps) {
  return (
    <ToggleGroup.Root
      type="single"
      className="ui-segmented"
      aria-label={label}
      value={value}
      onValueChange={(next) => {
        if (next !== '') {
          onChange(next);
        }
      }}
    >
      {options.map((option) => (
        <ToggleGroup.Item key={option.value} value={option.value} className="ui-segmented__item">
          {option.label}
        </ToggleGroup.Item>
      ))}
    </ToggleGroup.Root>
  );
}

export interface Crumb {
  label: string;
  /** Rendered link; the last crumb is the current page and has none. */
  link?: ReactNode;
}

export function Breadcrumbs({ items }: { items: Crumb[] }) {
  const { t } = useTranslation('ui');

  return (
    <nav aria-label={t('breadcrumbs')} className="ui-breadcrumbs">
      <ol>
        {items.map((item, index) => (
          <li key={item.label}>
            {index > 0 ? <Icon icon={ChevronRight} size="s" /> : null}
            {index === items.length - 1 ? (
              <span aria-current="page">{item.label}</span>
            ) : (
              (item.link ?? item.label)
            )}
          </li>
        ))}
      </ol>
    </nav>
  );
}

interface PaginationProps {
  page: number;
  pageCount: number;
  onChange: (page: number) => void;
}

/** Pages around the current one, with first and last; previous/next at the ends. */
export function Pagination({ page, pageCount, onChange }: PaginationProps) {
  const { t } = useTranslation('ui');
  const pages = [...new Set([1, page - 1, page, page + 1, pageCount])]
    .filter((value) => value >= 1 && value <= pageCount)
    .toSorted((a, b) => a - b);

  return (
    <nav aria-label={t('pagination.label')} className="ui-pagination">
      <button
        type="button"
        className="ui-button"
        data-variant="ghost"
        data-icon-only=""
        aria-label={t('pagination.previous')}
        disabled={page <= 1}
        onClick={() => {
          onChange(page - 1);
        }}
      >
        <Icon icon={ChevronLeft} size="s" />
      </button>
      {pages.map((value, index) => (
        <span
          key={value}
          className="ui-stack"
          data-direction="row"
          data-gap="1"
          data-align="center"
        >
          {index > 0 && value - (pages[index - 1] ?? value) > 1 ? <span aria-hidden>…</span> : null}
          <button
            type="button"
            className="ui-button"
            data-variant="ghost"
            aria-current={value === page ? 'page' : undefined}
            aria-label={t('pagination.page', { page: value })}
            onClick={() => {
              onChange(value);
            }}
          >
            {value}
          </button>
        </span>
      ))}
      <button
        type="button"
        className="ui-button"
        data-variant="ghost"
        data-icon-only=""
        aria-label={t('pagination.next')}
        disabled={page >= pageCount}
        onClick={() => {
          onChange(page + 1);
        }}
      >
        <Icon icon={ChevronRight} size="s" />
      </button>
    </nav>
  );
}

/** Progress through a multi-step task; read as "Step 2 of 4: Name (current)". */
export function Stepper({ steps, current }: { steps: string[]; current: number }) {
  const { t } = useTranslation('ui');

  return (
    <ol className="ui-stepper" aria-label={t('stepper.label')}>
      {steps.map((label, index) => {
        const state = index < current ? 'done' : index === current ? 'current' : 'upcoming';

        return (
          <li
            key={label}
            className="ui-stepper__step"
            data-state={state}
            aria-current={state === 'current' ? 'step' : undefined}
          >
            <span className="ui-stepper__index" aria-hidden>
              {state === 'done' ? <Icon icon={Check} size="s" /> : index + 1}
            </span>
            <span aria-hidden>{label}</span>
            <VisuallyHidden>
              {t('stepper.step', { index: index + 1, count: steps.length, label })}
              {state === 'upcoming'
                ? ''
                : ` (${state === 'done' ? t('stepper.done') : t('stepper.current')})`}
            </VisuallyHidden>
          </li>
        );
      })}
    </ol>
  );
}
