import { CircleAlert, Eye, EyeOff, Upload } from 'lucide-react';
import {
  forwardRef,
  useId,
  useRef,
  useState,
  type ClipboardEvent,
  type InputHTMLAttributes,
  type KeyboardEvent,
  type ReactElement,
  type TextareaHTMLAttributes,
} from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from './cx';
import { Icon } from './Icon';

interface ShellProps {
  label: string;
  hint?: string | undefined;
  error?: string | undefined;
  required?: boolean | undefined;
  /** Renders the control with the ids for label, hint and error. */
  children: (control: {
    id: string;
    describedBy: string | undefined;
    invalid: boolean;
  }) => ReactElement;
}

/** Label, description, error and required marker, linked by `aria-describedby` (S02-F07). */
export function FieldShell({ label, hint, error, required = false, children }: ShellProps) {
  const id = useId();
  const hintId = `${id}-hint`;
  const errorId = `${id}-error`;
  const describedBy = [hint === undefined ? null : hintId, error === undefined ? null : errorId]
    .filter((value) => value !== null)
    .join(' ');

  return (
    <div className="ui-field">
      <label htmlFor={id} className="ui-field__label" data-required={required ? '' : undefined}>
        {label}
      </label>
      {hint === undefined ? null : (
        <p id={hintId} className="ui-field__description">
          {hint}
        </p>
      )}
      {children({
        id,
        describedBy: describedBy === '' ? undefined : describedBy,
        invalid: error !== undefined,
      })}
      {error === undefined ? null : (
        <p id={errorId} className="ui-field__error">
          <Icon icon={CircleAlert} size="s" />
          {error}
        </p>
      )}
    </div>
  );
}

export interface TextFieldProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'id'> {
  label: string;
  error?: string | undefined;
  hint?: string | undefined;
}

export const TextField = forwardRef<HTMLInputElement, TextFieldProps>(function TextField(
  { label, error, hint, required, className, ...input },
  ref,
) {
  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <input
          {...input}
          ref={ref}
          id={id}
          required={required}
          className={cx('ui-input', className)}
          aria-invalid={invalid || undefined}
          aria-describedby={describedBy}
        />
      )}
    </FieldShell>
  );
});

/** Step 01 name; kept for the identity screens. */
export const Field = TextField;

interface TextAreaProps extends Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'id'> {
  label: string;
  error?: string | undefined;
  hint?: string | undefined;
}

export const TextArea = forwardRef<HTMLTextAreaElement, TextAreaProps>(function TextArea(
  { label, error, hint, required, className, ...input },
  ref,
) {
  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <textarea
          {...input}
          ref={ref}
          id={id}
          required={required}
          className={cx('ui-input', className)}
          aria-invalid={invalid || undefined}
          aria-describedby={describedBy}
        />
      )}
    </FieldShell>
  );
});

/**
 * Password with show/hide. No composition rules (NIST 800-63B); the hint
 * explains length instead.
 */
export const PasswordField = forwardRef<HTMLInputElement, Omit<TextFieldProps, 'type'>>(
  function PasswordField({ label, error, hint, required, className, ...input }, ref) {
    const { t } = useTranslation('ui');
    const [visible, setVisible] = useState(false);

    return (
      <FieldShell label={label} hint={hint} error={error} required={required}>
        {({ id, describedBy, invalid }) => (
          <div className="ui-input-group">
            <input
              {...input}
              ref={ref}
              id={id}
              type={visible ? 'text' : 'password'}
              required={required}
              spellCheck={false}
              autoCapitalize="none"
              className={cx('ui-input', className)}
              aria-invalid={invalid || undefined}
              aria-describedby={describedBy}
            />
            <button
              type="button"
              className="ui-button"
              data-variant="ghost"
              data-size="s"
              data-icon-only=""
              aria-pressed={visible}
              aria-label={visible ? t('password.hide') : t('password.show')}
              aria-controls={id}
              onClick={() => {
                setVisible(!visible);
              }}
            >
              <Icon icon={visible ? EyeOff : Eye} size="s" />
            </button>
          </div>
        )}
      </FieldShell>
    );
  },
);

interface OtpFieldProps {
  label: string;
  value: string;
  onChange: (value: string) => void;
  error?: string | undefined;
  hint?: string | undefined;
  length?: number;
  disabled?: boolean;
  /** Called when all digits are filled. */
  onComplete?: (value: string) => void;
}

/**
 * One box per digit, paste fills all boxes, Backspace moves back.
 * `autocomplete="one-time-code"` lets phones offer the code.
 */
export function OtpField({
  label,
  value,
  onChange,
  error,
  hint,
  length = 6,
  disabled = false,
  onComplete,
}: OtpFieldProps) {
  const { t } = useTranslation('ui');
  const groupId = useId();
  const inputs = useRef<(HTMLInputElement | null)[]>([]);
  const digits = Array.from({ length }, (_, index) => value[index] ?? '');
  const slots = Array.from({ length }, (_, index) => `${groupId}-digit-${String(index)}`);

  const update = (next: string, focusIndex: number) => {
    const clean = next.replace(/\D/g, '').slice(0, length);
    onChange(clean);
    inputs.current[Math.min(focusIndex, length - 1)]?.focus();
    if (clean.length === length) {
      onComplete?.(clean);
    }
  };

  const onKeyDown = (index: number) => (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'Backspace' && digits[index] === '' && index > 0) {
      event.preventDefault();
      update(value.slice(0, index - 1), index - 1);
    } else if (event.key === 'ArrowLeft' && index > 0) {
      inputs.current[index - 1]?.focus();
    } else if (event.key === 'ArrowRight' && index < length - 1) {
      inputs.current[index + 1]?.focus();
    }
  };

  const onPaste = (event: ClipboardEvent<HTMLInputElement>) => {
    event.preventDefault();
    update(event.clipboardData.getData('text'), length - 1);
  };

  return (
    <FieldShell label={label} hint={hint} error={error}>
      {({ id, describedBy, invalid }) => (
        <fieldset className="ui-otp" aria-describedby={describedBy}>
          <legend className="ui-visually-hidden">{label}</legend>
          {slots.map((slot, index) => (
            <input
              key={slot}
              ref={(element) => {
                inputs.current[index] = element;
              }}
              id={index === 0 ? id : undefined}
              className="ui-input"
              inputMode="numeric"
              pattern="[0-9]*"
              autoComplete={index === 0 ? 'one-time-code' : 'off'}
              maxLength={length}
              disabled={disabled}
              value={digits[index] ?? ''}
              aria-label={t('otp.digit', { index: index + 1, count: length })}
              aria-invalid={invalid || undefined}
              onPaste={onPaste}
              onKeyDown={onKeyDown(index)}
              onChange={(event) => {
                const typed = event.target.value.replace(/\D/g, '');
                if (typed.length > 1) {
                  update(value.slice(0, index) + typed, index + typed.length);
                } else {
                  update(
                    value.slice(0, index) + typed + value.slice(index + 1),
                    typed === '' ? index : index + 1,
                  );
                }
              }}
            />
          ))}
        </fieldset>
      )}
    </FieldShell>
  );
}

interface FileFieldProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'id' | 'type'> {
  label: string;
  error?: string | undefined;
  hint?: string | undefined;
}

/**
 * File picker in the UI language. The native input stays in the tab order
 * (visually hidden); its second label is the visible button, and the chosen
 * file name is announced through `aria-describedby`.
 */
export const FileField = forwardRef<HTMLInputElement, FileFieldProps>(function FileField(
  { label, error, hint, required, onChange, ...input },
  ref,
) {
  const { t } = useTranslation('ui');
  const [fileName, setFileName] = useState<string | undefined>(undefined);

  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <div className="ui-file">
          <input
            {...input}
            ref={ref}
            id={id}
            type="file"
            required={required}
            className="ui-visually-hidden"
            aria-invalid={invalid || undefined}
            aria-describedby={[describedBy, `${id}-name`].filter(Boolean).join(' ')}
            onChange={(event) => {
              setFileName(event.target.files?.[0]?.name);
              onChange?.(event);
            }}
          />
          <label htmlFor={id} className="ui-button" data-variant="secondary">
            <Icon icon={Upload} size="s" />
            {t('file.choose')}
          </label>
          <span id={`${id}-name`} className="ui-text" data-size="sm" data-tone="muted">
            {fileName ?? t('file.none')}
          </span>
        </div>
      )}
    </FieldShell>
  );
});
