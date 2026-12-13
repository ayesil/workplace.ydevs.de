import { useId } from 'react';

interface ProgressBarProps {
  label: string;
  done: number;
  total: number;
}

export function ProgressBar({ label, done, total }: ProgressBarProps) {
  const id = useId();
  const value = total === 0 ? 0 : Math.round((done / total) * 100);

  return (
    <div className="cockpit-progress" data-complete={value === 100 ? 'true' : undefined}>
      <div className="cockpit-progress__label">
        <label htmlFor={id}>{label}</label>
        <span>
          {done} / {total} · {value} %
        </span>
      </div>
      <progress id={id} max={100} value={value}>
        {value} %
      </progress>
    </div>
  );
}
