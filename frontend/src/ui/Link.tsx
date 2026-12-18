import { Link as RouterLink, type LinkProps as RouterLinkProps } from '@tanstack/react-router';
import { ExternalLink } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from './cx';
import { Icon } from './Icon';
import { VisuallyHidden } from './Layout';

interface ExternalLinkProps {
  href: string;
  children: ReactNode;
  className?: string;
}

/** External link: new tab, no referrer leak to the opener, visible and spoken indicator. */
export function ExternalAnchor({ href, children, className }: ExternalLinkProps) {
  const { t } = useTranslation('ui');

  return (
    <a href={href} target="_blank" rel="noopener noreferrer" className={cx('ui-link', className)}>
      {children}
      <Icon icon={ExternalLink} size="s" />
      <VisuallyHidden>{t('externalLink')}</VisuallyHidden>
    </a>
  );
}

/** Internal link through the router (prefetch on intent). */
export function Link({ className, ...props }: RouterLinkProps & { className?: string }) {
  return <RouterLink {...props} className={cx('ui-link', className)} />;
}
