import type { LucideIcon } from 'lucide-react';
import { Check, ChevronRight } from 'lucide-react';
import { ContextMenu as RadixContext, DropdownMenu as RadixMenu } from 'radix-ui';
import type { ReactElement, ReactNode } from 'react';
import { Icon } from './Icon';

export type MenuItem =
  | {
      type?: 'action';
      label: string;
      icon?: LucideIcon;
      onSelect: () => void;
      disabled?: boolean;
      tone?: 'danger';
    }
  | { type: 'separator' }
  | { type: 'label'; label: string }
  | {
      type: 'radio';
      label: string;
      value: string;
      options: { value: string; label: string }[];
      onChange: (value: string) => void;
    }
  | { type: 'submenu'; label: string; icon?: LucideIcon; items: MenuItem[] };

type Parts = typeof RadixMenu | typeof RadixContext;

function renderItem(Parts: Parts, item: MenuItem, key: string): ReactNode {
  if (item.type === 'separator') {
    return <Parts.Separator key={key} className="ui-menu__separator" />;
  }
  if (item.type === 'label') {
    return (
      <Parts.Label key={key} className="ui-menu__label">
        {item.label}
      </Parts.Label>
    );
  }
  if (item.type === 'radio') {
    return (
      <Parts.Group key={key}>
        <Parts.Label className="ui-menu__label">{item.label}</Parts.Label>
        <Parts.RadioGroup value={item.value} onValueChange={item.onChange}>
          {item.options.map((option) => (
            <Parts.RadioItem key={option.value} value={option.value} className="ui-option">
              {option.label}
              <Parts.ItemIndicator className="ui-option__check">
                <Icon icon={Check} size="s" />
              </Parts.ItemIndicator>
            </Parts.RadioItem>
          ))}
        </Parts.RadioGroup>
      </Parts.Group>
    );
  }
  if (item.type === 'submenu') {
    return (
      <Parts.Sub key={key}>
        <Parts.SubTrigger className="ui-option">
          {item.icon === undefined ? null : <Icon icon={item.icon} size="s" />}
          {item.label}
          <Icon icon={ChevronRight} size="s" className="ui-option__check" />
        </Parts.SubTrigger>
        <Parts.Portal>
          <Parts.SubContent className="ui-menu" sideOffset={4}>
            {renderItems(Parts, item.items)}
          </Parts.SubContent>
        </Parts.Portal>
      </Parts.Sub>
    );
  }

  return (
    <Parts.Item
      key={key}
      className="ui-option"
      data-tone={item.tone}
      disabled={item.disabled ?? false}
      onSelect={item.onSelect}
    >
      {item.icon === undefined ? null : <Icon icon={item.icon} size="s" />}
      {item.label}
    </Parts.Item>
  );
}

function renderItems(Parts: Parts, items: MenuItem[]): ReactNode {
  return items.map((item, index) =>
    renderItem(Parts, item, `${String(index)}-${'label' in item ? item.label : 'separator'}`),
  );
}

interface DropdownMenuProps {
  /** A button; it gets `aria-haspopup` and `aria-expanded` from the menu. */
  trigger: ReactElement;
  items: MenuItem[];
  align?: 'start' | 'end';
}

/** Arrow keys move, type-ahead jumps, Escape closes and returns focus. */
export function DropdownMenu({ trigger, items, align = 'start' }: DropdownMenuProps) {
  return (
    <RadixMenu.Root>
      <RadixMenu.Trigger asChild>{trigger}</RadixMenu.Trigger>
      <RadixMenu.Portal>
        <RadixMenu.Content className="ui-menu" align={align} sideOffset={4} collisionPadding={8}>
          {renderItems(RadixMenu, items)}
        </RadixMenu.Content>
      </RadixMenu.Portal>
    </RadixMenu.Root>
  );
}

/** Right-click or Shift+F10 / the context menu key on the wrapped area. */
export function ContextMenu({ children, items }: { children: ReactElement; items: MenuItem[] }) {
  return (
    <RadixContext.Root>
      <RadixContext.Trigger asChild>{children}</RadixContext.Trigger>
      <RadixContext.Portal>
        <RadixContext.Content className="ui-menu" collisionPadding={8}>
          {renderItems(RadixContext, items)}
        </RadixContext.Content>
      </RadixContext.Portal>
    </RadixContext.Root>
  );
}
