import { Check, X } from 'lucide-react';
import { useId, useMemo, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Badge } from './Data';
import { FieldShell } from './Field';
import { Icon } from './Icon';
import type { Option } from './Select';

interface ListProps {
  label: string;
  options: Option[];
  hint?: string | undefined;
  error?: string | undefined;
  required?: boolean;
  placeholder?: string;
}

function matching(options: Option[], query: string): Option[] {
  const needle = query.trim().toLocaleLowerCase();

  return needle === ''
    ? options
    : options.filter((option) => option.label.toLocaleLowerCase().includes(needle));
}

interface ListboxState {
  query: string;
  setQuery: (query: string) => void;
  open: boolean;
  setOpen: (open: boolean) => void;
  active: number;
  results: Option[];
  pick: (option: Option) => void;
  onKeyDown: (event: KeyboardEvent<HTMLInputElement>) => void;
}

/**
 * ARIA 1.2 combobox: the input keeps focus and `aria-activedescendant`
 * moves through the list. Arrow keys move, Enter picks, Escape closes.
 */
function useListbox(
  options: Option[],
  onPick: (option: Option) => void,
  closeOnPick: boolean,
): ListboxState {
  const [query, setQueryState] = useState('');
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const results = useMemo(
    () => matching(options, query).filter((option) => option.disabled !== true),
    [options, query],
  );

  const pick = (option: Option) => {
    onPick(option);
    if (closeOnPick) {
      setOpen(false);
    }
  };

  const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      setOpen(true);
      setActive((current) => Math.min(current + 1, results.length - 1));
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      setActive((current) => Math.max(current - 1, 0));
    } else if (event.key === 'Enter' && open) {
      const option = results[active];
      if (option !== undefined) {
        event.preventDefault();
        pick(option);
      }
    } else if (event.key === 'Escape') {
      setOpen(false);
    }
  };

  return {
    query,
    setQuery: (next) => {
      setQueryState(next);
      setActive(0);
      setOpen(true);
    },
    open,
    setOpen,
    active,
    results,
    pick,
    onKeyDown,
  };
}

function Listbox({
  id,
  state,
  isSelected,
}: {
  id: string;
  state: ListboxState;
  isSelected: (option: Option) => boolean;
}) {
  const { t } = useTranslation('ui');
  if (!state.open) {
    return null;
  }
  if (state.results.length === 0) {
    return (
      <p id={id} className="ui-listbox ui-option">
        {t('combobox.empty')}
      </p>
    );
  }

  return (
    // oxlint-disable-next-line jsx-a11y/prefer-tag-over-role -- ARIA 1.2 combobox popup; <select> cannot filter
    <div id={id} role="listbox" className="ui-listbox">
      {state.results.map((option, index) => (
        <div
          key={option.value}
          id={`${id}-${option.value}`}
          // oxlint-disable-next-line jsx-a11y/prefer-tag-over-role -- option of the ARIA combobox popup above
          role="option"
          aria-selected={isSelected(option)}
          tabIndex={-1}
          className="ui-option"
          data-active={index === state.active ? '' : undefined}
          onMouseDown={(event) => {
            event.preventDefault();
            state.pick(option);
          }}
        >
          {option.label}
          {isSelected(option) ? <Icon icon={Check} size="s" className="ui-option__check" /> : null}
        </div>
      ))}
    </div>
  );
}

function activeId(listId: string, state: ListboxState): string | undefined {
  const option = state.results[state.active];

  return state.open && option !== undefined ? `${listId}-${option.value}` : undefined;
}

/** Single choice with search, for long lists. */
export function Combobox({
  label,
  options,
  value,
  onChange,
  hint,
  error,
  required,
  placeholder,
}: ListProps & { value: string | undefined; onChange: (value: string) => void }) {
  const listId = useId();
  const selected = options.find((option) => option.value === value);
  const state = useListbox(
    options,
    (option) => {
      onChange(option.value);
    },
    true,
  );

  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <div className="ui-combobox">
          <input
            id={id}
            className="ui-input"
            role="combobox"
            aria-expanded={state.open}
            aria-controls={listId}
            aria-autocomplete="list"
            aria-activedescendant={activeId(listId, state)}
            aria-describedby={describedBy}
            aria-invalid={invalid || undefined}
            autoComplete="off"
            placeholder={placeholder}
            value={state.open ? state.query : (selected?.label ?? '')}
            onChange={(event) => {
              state.setQuery(event.target.value);
            }}
            onFocus={() => {
              state.setQuery('');
            }}
            onBlur={() => {
              state.setOpen(false);
            }}
            onKeyDown={state.onKeyDown}
          />
          <Listbox id={listId} state={state} isSelected={(option) => option.value === value} />
        </div>
      )}
    </FieldShell>
  );
}

/** Several choices with search; chosen items show as removable chips. */
export function MultiSelect({
  label,
  options,
  values,
  onChange,
  hint,
  error,
  required,
  placeholder,
}: ListProps & { values: string[]; onChange: (values: string[]) => void }) {
  const { t } = useTranslation('ui');
  const listId = useId();
  const toggle = (option: Option) => {
    onChange(
      values.includes(option.value)
        ? values.filter((value) => value !== option.value)
        : [...values, option.value],
    );
  };
  const state = useListbox(options, toggle, false);
  const chosen = options.filter((option) => values.includes(option.value));

  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <div className="ui-stack" data-gap="2">
          {chosen.length === 0 ? null : (
            <ul className="ui-chips" aria-label={t('combobox.selected', { count: chosen.length })}>
              {chosen.map((option) => (
                <li key={option.value}>
                  <Badge>
                    {option.label}
                    <button
                      type="button"
                      className="ui-button"
                      data-variant="ghost"
                      data-size="s"
                      data-icon-only=""
                      aria-label={t('combobox.remove', { label: option.label })}
                      onClick={() => {
                        toggle(option);
                      }}
                    >
                      <Icon icon={X} size="s" />
                    </button>
                  </Badge>
                </li>
              ))}
            </ul>
          )}
          <div className="ui-combobox">
            <input
              id={id}
              className="ui-input"
              role="combobox"
              aria-expanded={state.open}
              aria-controls={listId}
              aria-autocomplete="list"
              aria-activedescendant={activeId(listId, state)}
              aria-describedby={describedBy}
              aria-invalid={invalid || undefined}
              autoComplete="off"
              placeholder={placeholder}
              value={state.query}
              onChange={(event) => {
                state.setQuery(event.target.value);
              }}
              onFocus={() => {
                state.setOpen(true);
              }}
              onBlur={() => {
                state.setOpen(false);
              }}
              onKeyDown={state.onKeyDown}
            />
            <Listbox
              id={listId}
              state={state}
              isSelected={(option) => values.includes(option.value)}
            />
          </div>
        </div>
      )}
    </FieldShell>
  );
}
