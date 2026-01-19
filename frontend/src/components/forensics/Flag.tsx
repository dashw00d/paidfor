import { colors, fonts } from '../../styles/theme';

interface FlagProps {
  type: 'warning' | 'danger' | 'info' | 'success';
  label: string;
  tooltip?: string;
}

const flagColors = {
  warning: colors.warning,
  danger: colors.alert,
  info: colors.ink,
  success: colors.success,
};

export default function Flag({ type, label, tooltip }: FlagProps) {
  const color = flagColors[type];

  return (
    <span
      title={tooltip}
      style={{
        display: 'inline-block',
        padding: '2px 8px',
        fontSize: '12px',
        fontWeight: 700,
        fontFamily: fonts.header,
        textTransform: 'uppercase',
        letterSpacing: '0.5px',
        border: `2px solid ${color}`,
        color: color,
        cursor: tooltip ? 'help' : 'default',
        transform: 'rotate(-1deg)',
        whiteSpace: 'nowrap',
      }}
    >
      [{label}]
    </span>
  );
}
