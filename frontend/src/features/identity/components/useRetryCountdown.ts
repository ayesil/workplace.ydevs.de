import { useEffect, useState } from 'react';
import { ApiProblem } from '@/lib/api/problem';

/**
 * Seconds until a rate-limited request may be repeated (S02-F18): starts from
 * the `Retry-After` of a 429 answer and counts down once per second. The
 * counter belongs to one error; a new error starts again.
 */
export function useRetryCountdown(error: unknown): number {
  const total = error instanceof ApiProblem && error.status === 429 ? (error.retryAfter ?? 0) : 0;
  const [tick, setTick] = useState<{ error: unknown; elapsed: number }>({ error, elapsed: 0 });
  const elapsed = tick.error === error ? tick.elapsed : 0;

  useEffect(() => {
    if (total <= 0) {
      return undefined;
    }
    const timer = window.setInterval(() => {
      setTick((previous) => ({
        error,
        elapsed: (previous.error === error ? previous.elapsed : 0) + 1,
      }));
    }, 1000);

    return () => {
      window.clearInterval(timer);
    };
  }, [error, total]);

  return Math.max(0, total - elapsed);
}
