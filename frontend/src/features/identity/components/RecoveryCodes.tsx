import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/ui/Button';
import { InlineAlert } from '@/ui/Feedback';
import { Heading, Text } from '@/ui/Typography';

interface RecoveryCodesProps {
  codes: readonly string[];
  onDone: () => void;
}

/** Shown once after enrolment or regeneration: copy or download as .txt (S01-F03). */
export function RecoveryCodes({ codes, onDone }: RecoveryCodesProps) {
  const { t } = useTranslation('identity');
  const [copied, setCopied] = useState(false);
  const text = codes.join('\n');
  const url = useMemo(
    () => URL.createObjectURL(new Blob([`${text}\n`], { type: 'text/plain' })),
    [text],
  );

  useEffect(
    () => () => {
      URL.revokeObjectURL(url);
    },
    [url],
  );

  return (
    <section aria-labelledby="recovery-codes-title" className="ui-stack" data-gap="4">
      <Heading level={3} size="lg" id="recovery-codes-title">
        {t('security.recovery.title')}
      </Heading>
      <Text>{t('security.recovery.intro')}</Text>
      <ol className="recovery-codes" translate="no">
        {codes.map((code) => (
          <li key={code}>
            <code>{code}</code>
          </li>
        ))}
      </ol>
      <div className="ui-stack" data-direction="row" data-gap="2" data-align="center">
        <Button
          onClick={() => {
            void navigator.clipboard.writeText(text).then(() => {
              setCopied(true);
            });
          }}
        >
          {t('security.recovery.copy')}
        </Button>
        <a
          className="ui-button"
          data-variant="secondary"
          href={url}
          download="workplace-recovery-codes.txt"
        >
          {t('security.recovery.download')}
        </a>
      </div>
      {copied ? <InlineAlert tone="success">{t('security.recovery.copied')}</InlineAlert> : null}
      <div>
        <Button variant="primary" onClick={onDone}>
          {t('security.recovery.done')}
        </Button>
      </div>
    </section>
  );
}
