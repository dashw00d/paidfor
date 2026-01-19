import { colors, fonts, getStampColor } from '../styles/theme';

type StampType = 'scripted' | 'authentic' | 'paid-for' | 'warning' | 'danger' | 'success' | 'info';

interface StampBadgeProps {
  type: StampType;
  label: string;
  tooltip?: string;
  size?: 'small' | 'medium';
}

export default function StampBadge({ type, label, tooltip, size = 'medium' }: StampBadgeProps) {
  const color = getStampColor(type);

  const fontSize = size === 'small' ? '10px' : '12px';
  const padding = size === 'small' ? '1px 6px' : '2px 8px';

  return (
    <span
      title={tooltip}
      style={{
        display: 'inline-block',
        padding,
        border: `2px solid ${color}`,
        fontWeight: 700,
        textTransform: 'uppercase',
        transform: 'rotate(-2deg)',
        fontFamily: fonts.header,
        fontSize,
        letterSpacing: '0.5px',
        color,
        cursor: tooltip ? 'help' : 'default',
        whiteSpace: 'nowrap',
      }}
    >
      [{label}]
    </span>
  );
}
