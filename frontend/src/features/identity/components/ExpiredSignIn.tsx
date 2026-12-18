import { rememberedTenant } from '../rememberedTenant';
import type { LoginStatus } from '../api/identity';
import { LoginForm } from './LoginForm';
import { MfaChallengeForm } from './MfaChallengeForm';

interface ExpiredSignInProps {
  step: 'login' | 'mfa';
  onSignedIn: (status: LoginStatus) => void;
  onVerified: () => void;
  onRestart: () => void;
}

/** The forms inside the session-expired dialog; loaded on the first 401 only. */
export function ExpiredSignIn({ step, onSignedIn, onVerified, onRestart }: ExpiredSignInProps) {
  return step === 'login' ? (
    <LoginForm fallbackTenant={rememberedTenant()} onSignedIn={onSignedIn} />
  ) : (
    <MfaChallengeForm onVerified={onVerified} onRestart={onRestart} />
  );
}
