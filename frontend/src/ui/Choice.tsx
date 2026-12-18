import { Check, Minus } from 'lucide-react';
import {
  Checkbox as RadixCheckbox,
  RadioGroup as RadixRadio,
  Switch as RadixSwitch,
} from 'radix-ui';
import { useId } from 'react';
import { Icon } from './Icon';
import type { Option } from './Select';

interface CheckboxProps {
  label: string;
  checked: boolean | 'indeterminate';
  onChange: (checked: boolean) => void;
  hint?: string;
  disabled?: boolean;
  name?: string;
  required?: boolean;
}

export function Checkbox({
  label,
  checked,
  onChange,
  hint,
  disabled,
  name,
  required,
}: CheckboxProps) {
  const id = useId();

  return (
    <div className="ui-checkbox-row">
      <RadixCheckbox.Root
        id={id}
        className="ui-checkbox"
        checked={checked}
        onCheckedChange={(state) => {
          onChange(state === true);
        }}
        aria-describedby={hint === undefined ? undefined : `${id}-hint`}
        {...(disabled === undefined ? {} : { disabled })}
        {...(name === undefined ? {} : { name })}
        {...(required === undefined ? {} : { required })}
      >
        <RadixCheckbox.Indicator>
          <Icon icon={checked === 'indeterminate' ? Minus : Check} size="s" />
        </RadixCheckbox.Indicator>
      </RadixCheckbox.Root>
      <div className="ui-stack" data-gap="1">
        <label htmlFor={id}>{label}</label>
        {hint === undefined ? null : (
          <p id={`${id}-hint`} className="ui-field__description">
            {hint}
          </p>
        )}
      </div>
    </div>
  );
}

interface RadioGroupProps {
  legend: string;
  value: string | undefined;
  onChange: (value: string) => void;
  options: (Option & { hint?: string })[];
  name?: string;
}

/** Arrow keys move and select within the group (roving tabindex). */
export function RadioGroup({ legend, value, onChange, options, name }: RadioGroupProps) {
  const id = useId();

  return (
    <fieldset className="ui-radio-group">
      <legend className="ui-field__label">{legend}</legend>
      <RadixRadio.Root
        className="ui-radio-group"
        {...(value === undefined ? {} : { value })}
        onValueChange={onChange}
        {...(name === undefined ? {} : { name })}
      >
        {options.map((option) => (
          <div key={option.value} className="ui-checkbox-row">
            <RadixRadio.Item
              id={`${id}-${option.value}`}
              value={option.value}
              className="ui-radio"
              disabled={option.disabled ?? false}
              aria-describedby={
                option.hint === undefined ? undefined : `${id}-${option.value}-hint`
              }
            >
              <RadixRadio.Indicator className="ui-radio__dot" />
            </RadixRadio.Item>
            <div className="ui-stack" data-gap="1">
              <label htmlFor={`${id}-${option.value}`}>{option.label}</label>
              {option.hint === undefined ? null : (
                <p id={`${id}-${option.value}-hint`} className="ui-field__description">
                  {option.hint}
                </p>
              )}
            </div>
          </div>
        ))}
      </RadixRadio.Root>
    </fieldset>
  );
}

interface SwitchProps {
  label: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
  hint?: string;
  disabled?: boolean;
}

/** On/off that takes effect at once; in forms that are saved later, use Checkbox. */
export function Switch({ label, checked, onChange, hint, disabled }: SwitchProps) {
  const id = useId();

  return (
    <div className="ui-checkbox-row">
      <RadixSwitch.Root
        id={id}
        className="ui-switch"
        checked={checked}
        onCheckedChange={onChange}
        aria-describedby={hint === undefined ? undefined : `${id}-hint`}
        {...(disabled === undefined ? {} : { disabled })}
      >
        <RadixSwitch.Thumb className="ui-switch__thumb" />
      </RadixSwitch.Root>
      <div className="ui-stack" data-gap="1">
        <label htmlFor={id}>{label}</label>
        {hint === undefined ? null : (
          <p id={`${id}-hint`} className="ui-field__description">
            {hint}
          </p>
        )}
      </div>
    </div>
  );
}
