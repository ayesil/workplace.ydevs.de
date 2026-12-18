import { Check, ChevronDown } from 'lucide-react';
import { Select as RadixSelect } from 'radix-ui';
import { useTranslation } from 'react-i18next';
import { FieldShell } from './Field';
import { Icon } from './Icon';

export interface Option {
  value: string;
  label: string;
  disabled?: boolean;
}

interface SelectProps {
  label: string;
  value: string | undefined;
  onChange: (value: string) => void;
  options: Option[];
  placeholder?: string;
  hint?: string | undefined;
  error?: string | undefined;
  required?: boolean;
  disabled?: boolean;
  name?: string;
}

/** Single choice from a short list; for long lists use Combobox. Type-ahead selects. */
export function Select({
  label,
  value,
  onChange,
  options,
  placeholder,
  hint,
  error,
  required,
  disabled,
  name,
}: SelectProps) {
  const { t } = useTranslation('ui');

  return (
    <FieldShell label={label} hint={hint} error={error} required={required}>
      {({ id, describedBy, invalid }) => (
        <RadixSelect.Root
          {...(value === undefined ? {} : { value })}
          onValueChange={onChange}
          {...(disabled === undefined ? {} : { disabled })}
          {...(name === undefined ? {} : { name })}
          {...(required === undefined ? {} : { required })}
        >
          <RadixSelect.Trigger
            id={id}
            className="ui-input ui-select-trigger"
            aria-describedby={describedBy}
            aria-invalid={invalid || undefined}
          >
            <RadixSelect.Value placeholder={placeholder ?? t('select.placeholder')} />
            <RadixSelect.Icon>
              <Icon icon={ChevronDown} size="s" />
            </RadixSelect.Icon>
          </RadixSelect.Trigger>
          <RadixSelect.Portal>
            <RadixSelect.Content className="ui-listbox" position="popper" sideOffset={4}>
              <RadixSelect.Viewport>
                {options.map((option) => (
                  <RadixSelect.Item
                    key={option.value}
                    value={option.value}
                    disabled={option.disabled ?? false}
                    className="ui-option"
                  >
                    <RadixSelect.ItemText>{option.label}</RadixSelect.ItemText>
                    <RadixSelect.ItemIndicator className="ui-option__check">
                      <Icon icon={Check} size="s" />
                    </RadixSelect.ItemIndicator>
                  </RadixSelect.Item>
                ))}
              </RadixSelect.Viewport>
            </RadixSelect.Content>
          </RadixSelect.Portal>
        </RadixSelect.Root>
      )}
    </FieldShell>
  );
}
