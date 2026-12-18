import { Link, useRouterState } from '@tanstack/react-router';
import { PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { IconButton } from '@/ui/Button';
import { Icon } from '@/ui/Icon';
import { Tooltip } from '@/ui/Popover';
import { visibleGroups, type MemberAccess } from './navigation';

const STORAGE_KEY = 'workplace.sidebar';

function readCollapsed(): boolean {
  try {
    return window.localStorage.getItem(STORAGE_KEY) === 'collapsed';
  } catch {
    return false;
  }
}

function isEditable(target: EventTarget | null): boolean {
  return (
    target instanceof HTMLElement &&
    (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))
  );
}

export function NavLinks({
  access,
  collapsed = false,
  onNavigate,
}: {
  access: MemberAccess | undefined;
  collapsed?: boolean;
  onNavigate?: () => void;
}) {
  const { t } = useTranslation('shell');
  const path = useRouterState({ select: (state) => state.location.pathname });

  return (
    <nav aria-label={t('nav.label')}>
      {visibleGroups(access).map(([group, items]) => (
        <ul
          key={group}
          className="nav-group"
          aria-label={group === 'start' ? undefined : t(`nav.groups.${group}`)}
        >
          {group === 'start' ? null : (
            <li className="nav-group__title" aria-hidden>
              {t(`nav.groups.${group}`)}
            </li>
          )}
          {items.map((item) => {
            const link = (
              <Link
                to={item.to}
                className="nav-item"
                data-module={item.module}
                aria-current={path === item.to ? 'page' : undefined}
                {...(onNavigate === undefined ? {} : { onClick: onNavigate })}
              >
                <Icon icon={item.icon} />
                <span className="nav-item__label">{t(`nav.${item.label}`)}</span>
              </Link>
            );

            return (
              <li key={item.key}>
                {collapsed ? (
                  <Tooltip content={t(`nav.${item.label}`)} side="right">
                    {link}
                  </Tooltip>
                ) : (
                  link
                )}
              </li>
            );
          })}
        </ul>
      ))}
    </nav>
  );
}

/** Desktop sidebar (S02-F12): collapsible, remembered on this device, `[` toggles. */
export function Sidebar({
  access,
  brand,
}: {
  access: MemberAccess | undefined;
  brand: React.ReactNode;
}) {
  const { t } = useTranslation('shell');
  const [collapsed, setCollapsed] = useState(readCollapsed);

  const toggle = useCallback(() => {
    setCollapsed((current) => {
      const next = !current;
      try {
        window.localStorage.setItem(STORAGE_KEY, next ? 'collapsed' : 'expanded');
      } catch {
        // Only this page remembers it then.
      }

      return next;
    });
  }, []);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (
        event.key === '[' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.altKey &&
        !isEditable(event.target)
      ) {
        toggle();
      }
    };
    window.addEventListener('keydown', onKey);

    return () => {
      window.removeEventListener('keydown', onKey);
    };
  }, [toggle]);

  return (
    <aside
      className="shell__sidebar"
      data-collapsed={collapsed ? '' : undefined}
      aria-label={t('nav.label')}
    >
      {brand}
      <NavLinks access={access} collapsed={collapsed} />
      <div className="shell__sidebar-footer">
        <IconButton
          icon={collapsed ? PanelLeftOpen : PanelLeftClose}
          label={collapsed ? t('nav.expand') : t('nav.collapse')}
          aria-expanded={!collapsed}
          aria-keyshortcuts="["
          onClick={toggle}
        />
      </div>
    </aside>
  );
}
