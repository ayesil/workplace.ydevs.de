import { useEffect, useRef, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { formatNumber } from '@/lib/format';
import { useProblemText } from '@/lib/problems/useProblemText';
import {
  accentScale,
  contrast,
  DEFAULT_ACCENT,
  isAccessible,
  isHex,
  suggestion,
  WHITE,
} from '@/lib/theme/accent';
import { readAppearance, resolvedTheme } from '@/lib/theme/theme';
import { PRESETS } from '@/styles/tokens/presets';
import { Button } from '@/ui/Button';
import { RadioGroup, Switch } from '@/ui/Choice';
import { Card } from '@/ui/Data';
import { InlineAlert } from '@/ui/Feedback';
import { FileField, TextField } from '@/ui/Field';
import { PageLayout } from '@/ui/PageLayout';
import { Heading, Text } from '@/ui/Typography';
import { toast } from '@/ui/toastStore';
import {
  suggestedColour,
  useBranding,
  useLogo,
  useUpdateBranding,
  type Branding,
} from '../api/branding';

function Preview({ colour }: { colour: string | null }) {
  const { t } = useTranslation('tenant');
  const box = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const element = box.current;
    if (element === null) {
      return;
    }
    const roles = [
      'accent',
      'accent-hover',
      'accent-subtle',
      'accent-text',
      'on-accent',
      'focus',
    ] as const;
    if (colour === null || !isHex(colour)) {
      for (const role of roles) {
        element.style.removeProperty(`--color-${role}`);
      }

      return;
    }
    const scale = accentScale(colour, resolvedTheme(readAppearance().theme));
    for (const role of roles) {
      // CSSOM, not a style attribute: allowed by the CSP.
      element.style.setProperty(`--color-${role}`, scale[role]);
    }
  }, [colour]);

  return (
    <div ref={box} className="ui-stack" data-gap="3">
      <Heading level={3} size="lg">
        {t('branding.preview.title')}
      </Heading>
      <div className="ui-stack" data-direction="row" data-align="center">
        <Button variant="primary">{t('branding.preview.button')}</Button>
        <span className="ui-link">{t('branding.preview.link')}</span>
      </div>
    </div>
  );
}

function BrandingForm({ initial }: { initial: Branding }) {
  const { t } = useTranslation('tenant');
  const update = useUpdateBranding();
  const problemText = useProblemText();
  const [preset, setPreset] = useState(initial.preset);
  const [custom, setCustom] = useState(initial.accentColour !== null);
  const [colour, setColour] = useState(initial.accentColour ?? DEFAULT_ACCENT);
  const valid = isHex(colour);
  const ratio = valid ? contrast(WHITE, colour) : 0;
  const accessible = valid && isAccessible(colour);
  const proposal =
    suggestedColour(update.error) ?? (valid && !accessible ? suggestion(colour) : undefined);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    update.mutate(
      { preset, accentColour: custom ? colour.toUpperCase() : null },
      {
        onSuccess: () => {
          toast({ tone: 'success', title: t('branding.saved') });
        },
      },
    );
  };

  return (
    <form className="ui-stack" data-gap="6" noValidate onSubmit={submit}>
      {update.error === null || suggestedColour(update.error) !== undefined ? null : (
        <InlineAlert tone="danger">{problemText(update.error)}</InlineAlert>
      )}
      <Card>
        <RadioGroup
          legend={t('branding.preset')}
          value={preset}
          onChange={(value) => {
            const next = PRESETS.find((candidate) => candidate === value);
            if (next !== undefined) {
              setPreset(next);
            }
          }}
          options={PRESETS.map((value) => ({ value, label: t(`branding.presets.${value}`) }))}
        />
      </Card>
      <Card>
        <Switch
          label={t('branding.accent.custom')}
          checked={custom}
          onChange={setCustom}
          hint={t('branding.accent.hint')}
        />
        {custom ? (
          <div className="ui-stack" data-gap="3">
            <div className="ui-stack" data-direction="row" data-align="end">
              <TextField
                label={t('branding.accent.label')}
                value={colour}
                maxLength={7}
                spellCheck={false}
                autoComplete="off"
                onChange={(event) => {
                  setColour(event.target.value.trim());
                }}
              />
              <input
                type="color"
                className="ui-input ui-colour"
                aria-label={t('branding.accent.picker')}
                value={valid ? colour : DEFAULT_ACCENT}
                onChange={(event) => {
                  setColour(event.target.value.toUpperCase());
                }}
              />
            </div>
            {valid ? (
              <InlineAlert tone={accessible ? 'success' : 'warning'}>
                {accessible
                  ? t('branding.accent.ok', {
                      ratio: formatNumber(ratio, { maximumFractionDigits: 1 }),
                    })
                  : t('branding.accent.low', {
                      ratio: formatNumber(ratio, { maximumFractionDigits: 1 }),
                    })}
              </InlineAlert>
            ) : null}
            {proposal === undefined ? null : (
              <div className="ui-stack" data-direction="row" data-align="center">
                <Text>{t('branding.accent.suggestion', { colour: proposal })}</Text>
                <Button
                  size="s"
                  onClick={() => {
                    setColour(proposal);
                    update.reset();
                  }}
                >
                  {t('branding.accent.useSuggestion')}
                </Button>
              </div>
            )}
            <Preview colour={valid ? colour : null} />
          </div>
        ) : null}
      </Card>
      <div>
        <Button
          type="submit"
          variant="primary"
          loading={update.isPending}
          disabled={custom && !accessible}
        >
          {t('branding.save')}
        </Button>
      </div>
    </form>
  );
}

function LogoCard({ branding, tenantName }: { branding: Branding; tenantName: string }) {
  const { t } = useTranslation('tenant');
  const { upload, remove } = useLogo();
  const problemText = useProblemText();
  const input = useRef<HTMLInputElement>(null);
  const error = upload.error ?? remove.error;

  return (
    <Card>
      <Heading level={2} size="lg">
        {t('branding.logo.title')}
      </Heading>
      <Text tone="muted" size="sm">
        {t('branding.logo.hint')}
      </Text>
      {branding.logoUrl === null ? null : (
        <img
          className="shell__logo"
          src={branding.logoUrl}
          alt={t('branding.logo.alt', { name: tenantName })}
        />
      )}
      {error === null ? null : <InlineAlert tone="danger">{problemText(error)}</InlineAlert>}
      <FileField ref={input} accept="image/png,image/svg+xml" label={t('branding.logo.file')} />
      <div className="ui-stack" data-direction="row" data-gap="2">
        <Button
          variant="primary"
          loading={upload.isPending}
          onClick={() => {
            const file = input.current?.files?.[0];
            if (file !== undefined) {
              upload.mutate(file, {
                onSuccess: () => {
                  toast({ tone: 'success', title: t('branding.logo.uploaded') });
                },
              });
            }
          }}
        >
          {t('branding.logo.upload')}
        </Button>
        {branding.logoUrl === null ? null : (
          <Button
            variant="ghost"
            loading={remove.isPending}
            onClick={() => {
              remove.mutate(undefined, {
                onSuccess: () => {
                  toast({ tone: 'success', title: t('branding.logo.removed') });
                },
              });
            }}
          >
            {t('branding.logo.remove')}
          </Button>
        )}
      </div>
    </Card>
  );
}

/** `/admin/branding` (S02-B01, S02-F03): default preset, accent colour with live contrast check, logo. */
export function BrandingPage({ tenantName }: { tenantName: string }) {
  const { t } = useTranslation('tenant');
  const branding = useBranding();

  return (
    <PageLayout
      title={t('branding.title')}
      description={t('branding.description')}
      width="form"
      module="admin"
    >
      {branding.data === undefined ? null : (
        <>
          <BrandingForm initial={branding.data} />
          <LogoCard branding={branding.data} tenantName={tenantName} />
        </>
      )}
    </PageLayout>
  );
}
