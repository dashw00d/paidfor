import { colors, fonts, getRiskColor } from '../../styles/theme';

interface RiskMeterProps {
  score: number;
  label?: string;
  size?: 'small' | 'medium' | 'large';
}

function getRiskLabel(score: number): string {
  if (score >= 70) return 'HIGH RISK';
  if (score >= 40) return 'MEDIUM RISK';
  return 'LOW RISK';
}

export default function RiskMeter({ score, label, size = 'medium' }: RiskMeterProps) {
  const color = getRiskColor(score);
  const riskLabel = getRiskLabel(score);

  const sizes = {
    small: { width: 60, height: 60, fontSize: '14px', labelSize: '10px' },
    medium: { width: 100, height: 100, fontSize: '24px', labelSize: '12px' },
    large: { width: 140, height: 140, fontSize: '32px', labelSize: '14px' },
  };

  const s = sizes[size];
  const strokeWidth = size === 'small' ? 4 : 6;
  const radius = (s.width - strokeWidth) / 2;
  const circumference = radius * Math.PI;
  const progress = (score / 100) * circumference;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '4px' }}>
      <div style={{ position: 'relative', width: s.width, height: s.height / 2 + 10 }}>
        <svg width={s.width} height={s.height / 2 + 10} style={{ overflow: 'visible' }}>
          <path
            d={`M ${strokeWidth / 2} ${s.height / 2} A ${radius} ${radius} 0 0 1 ${s.width - strokeWidth / 2} ${s.height / 2}`}
            fill="none"
            stroke={colors.ink}
            strokeWidth={strokeWidth}
            strokeLinecap="square"
            opacity={0.2}
          />
          <path
            d={`M ${strokeWidth / 2} ${s.height / 2} A ${radius} ${radius} 0 0 1 ${s.width - strokeWidth / 2} ${s.height / 2}`}
            fill="none"
            stroke={color}
            strokeWidth={strokeWidth}
            strokeLinecap="square"
            strokeDasharray={`${progress} ${circumference}`}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            bottom: 0,
            left: '50%',
            transform: 'translateX(-50%)',
            textAlign: 'center',
          }}
        >
          <div style={{ fontSize: s.fontSize, fontWeight: 'bold', color, fontFamily: fonts.header }}>{score}</div>
        </div>
      </div>
      <div style={{ fontSize: s.labelSize, color: colors.muted, textAlign: 'center', fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
        {label || riskLabel}
      </div>
    </div>
  );
}
