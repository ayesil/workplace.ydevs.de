import { Ellipsis } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { IconButton } from './Button';
import { DropdownMenu, type MenuItem } from './Menu';
import { Breadcrumbs, type Crumb } from './Navigation';
import { Heading, Text } from './Typography';

interface PageLayoutProps {
  title: string;
  description?: string;
  breadcrumbs?: Crumb[];
  /** The one primary action of the page. */
  primaryAction?: ReactNode;
  secondaryActions?: MenuItem[];
  filters?: ReactNode;
  /** reading 720 · form 640 · fluid up to 1440 (design system §3). */
  width?: 'reading' | 'form' | 'fluid';
  /** Module key for the thin colour rule under the title (S02-F26). */
  module?: string;
  children: ReactNode;
}

/**
 * Page anatomy (S02-F16): breadcrumb → title + one primary action +
 * secondary actions menu → filters → content. Sets the document title, which
 * the route announcer reads after navigation.
 */
export function PageLayout({
  title,
  description,
  breadcrumbs,
  primaryAction,
  secondaryActions,
  filters,
  width = 'fluid',
  module,
  children,
}: PageLayoutProps) {
  const { t } = useTranslation('ui');

  useEffect(() => {
    document.title = `${title} · Workplace`;
  }, [title]);

  return (
    <div className="page-layout" data-width={width} data-module={module}>
      {breadcrumbs === undefined ? null : <Breadcrumbs items={breadcrumbs} />}
      <header className="page-layout__header">
        <div className="page-layout__title">
          <Heading level={1} size="3xl" id="page-title" tabIndex={-1}>
            {title}
          </Heading>
          {module === undefined ? null : <span className="ui-module-rule" aria-hidden />}
          {description === undefined ? null : <Text tone="muted">{description}</Text>}
        </div>
        {primaryAction === undefined && secondaryActions === undefined ? null : (
          <div className="page-layout__actions">
            {secondaryActions === undefined ? null : (
              <DropdownMenu
                align="end"
                items={secondaryActions}
                trigger={<IconButton icon={Ellipsis} label={t('moreActions')} />}
              />
            )}
            {primaryAction}
          </div>
        )}
      </header>
      {filters}
      {children}
    </div>
  );
}
