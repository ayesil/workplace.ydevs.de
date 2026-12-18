import { X } from 'lucide-react';
import { useEffect, useRef, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { IconButton } from '@/ui/Button';
import { List } from '@/ui/Data';
import { Heading } from '@/ui/Typography';
import { usePanel, type PanelKey } from './panel';

const WIDTH_KEY = 'workplace.panelWidth';
const STEP = 32;

/** Token values in rem, used when the stylesheet is not loaded yet. */
const FALLBACK_REM: Record<string, number> = {
  '--size-panel-min': 20,
  '--size-panel': 24,
  '--size-panel-max': 40,
};

function remToPx(token: string): number {
  const value = Number.parseFloat(
    getComputedStyle(document.documentElement).getPropertyValue(token),
  );

  return (Number.isFinite(value) ? value : (FALLBACK_REM[token] ?? 24)) * 16;
}

function storedWidth(): number {
  const stored = Number(window.localStorage.getItem(WIDTH_KEY));

  return stored > 0 ? stored : remToPx('--size-panel');
}

function ShortcutsPanel() {
  const { t } = useTranslation('shell');

  return (
    <>
      <Heading level={2} size="lg" id="context-panel-title" tabIndex={-1}>
        {t('panel.shortcuts.title')}
      </Heading>
      <List>
        <li>{t('panel.shortcuts.skip')}</li>
        <li>{t('panel.shortcuts.sidebar')}</li>
        <li>{t('panel.shortcuts.toasts')}</li>
        <li>{t('panel.shortcuts.close')}</li>
      </List>
    </>
  );
}

const CONTENT: Record<PanelKey, () => React.ReactElement> = { shortcuts: ShortcutsPanel };

/**
 * Right context panel (S02-F15): opened through the URL, resizable on desktop
 * (pointer and arrow keys, within token bounds), a full-screen sheet on
 * mobile. Escape closes it and returns focus to the element that opened it.
 */
export function ContextPanel() {
  const { t } = useTranslation('shell');
  const { panel, set } = usePanel();
  const region = useRef<HTMLElement>(null);
  const opener = useRef<HTMLElement | null>(null);
  const [width, setWidth] = useState(storedWidth);
  const min = remToPx('--size-panel-min');
  const max = remToPx('--size-panel-max');

  useEffect(() => {
    region.current?.style.setProperty('--shell-panel-width', `${String(width)}px`);
  }, [width]);

  useEffect(() => {
    if (panel === undefined) {
      return undefined;
    }
    if (
      document.activeElement instanceof HTMLElement &&
      !region.current?.contains(document.activeElement)
    ) {
      opener.current = document.activeElement;
    }
    document.getElementById('context-panel-title')?.focus();
    const onKey = (event: globalThis.KeyboardEvent) => {
      if (event.key === 'Escape' && region.current?.contains(document.activeElement) === true) {
        set(undefined);
        window.requestAnimationFrame(() => {
          opener.current?.focus();
        });
      }
    };
    document.addEventListener('keydown', onKey);

    return () => {
      document.removeEventListener('keydown', onKey);
    };
  }, [panel, set]);

  if (panel === undefined) {
    return null;
  }

  const close = () => {
    set(undefined);
    window.requestAnimationFrame(() => {
      opener.current?.focus();
    });
  };

  const resize = (next: number) => {
    const clamped = Math.round(Math.min(Math.max(next, min), max));
    setWidth(clamped);
    window.localStorage.setItem(WIDTH_KEY, String(clamped));
  };

  const onHandleKey = (event: KeyboardEvent<HTMLDivElement>) => {
    if (event.key === 'ArrowLeft') {
      resize(width + STEP);
    } else if (event.key === 'ArrowRight') {
      resize(width - STEP);
    }
  };

  const onPointerDown = (event: React.PointerEvent<HTMLDivElement>) => {
    const startX = event.clientX;
    const startWidth = width;
    const move = (moveEvent: PointerEvent) => {
      resize(startWidth + (startX - moveEvent.clientX));
    };
    const stop = () => {
      window.removeEventListener('pointermove', move);
      window.removeEventListener('pointerup', stop);
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop);
  };

  const Content = CONTENT[panel];

  return (
    <aside
      ref={(element) => {
        region.current = element;
        // CSSOM, not a style attribute: allowed by the CSP.
        element?.style.setProperty('--shell-panel-width', `${String(width)}px`);
      }}
      className="shell__panel"
      aria-labelledby="context-panel-title"
    >
      <div
        className="shell__panel-resize"
        // oxlint-disable-next-line jsx-a11y/prefer-tag-over-role -- focusable window splitter (ARIA separator widget)
        role="separator"
        aria-orientation="vertical"
        aria-label={t('panel.resize')}
        aria-valuemin={Math.round(min)}
        aria-valuemax={Math.round(max)}
        aria-valuenow={width}
        tabIndex={0}
        onKeyDown={onHandleKey}
        onPointerDown={onPointerDown}
      />
      <div className="ui-dialog__header">
        <Content />
        <IconButton icon={X} label={t('panel.close')} onClick={close} />
      </div>
    </aside>
  );
}
