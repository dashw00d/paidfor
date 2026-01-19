import { colors, fonts, baseStyles, getRiskColor } from '../styles/theme';

interface ShillChartProps {
  history: Array<{ month: string; score: number }>;
}

export default function ShillChart({ history }: ShillChartProps) {
  if (!history || history.length === 0) {
    return (
      <div style={baseStyles.card}>
        <p style={{ margin: 0, color: colors.muted, fontFamily: fonts.body }}>No history data available</p>
      </div>
    );
  }

  const maxScore = Math.max(...history.map(h => h.score), 100);

  return (
    <div style={{ ...baseStyles.card, marginTop: '2rem' }}>
      <h3 style={{ margin: '0 0 1rem', fontFamily: fonts.header, color: colors.ink }}>
        MONTHLY SCORE HISTORY
      </h3>
      <div style={{ display: 'flex', alignItems: 'flex-end', gap: '4px', height: '200px' }}>
        {history.map((item, index) => (
          <div key={index} style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
            <div
              style={{
                width: '30px',
                height: `${(item.score / maxScore) * 180}px`,
                backgroundColor: getRiskColor(item.score),
                border: `1px solid ${colors.ink}`,
              }}
              title={`${item.month}: ${item.score}`}
            />
            <span style={{ fontSize: '10px', marginTop: '4px', fontFamily: fonts.body, color: colors.muted }}>{item.month}</span>
          </div>
        ))}
      </div>
    </div>
  );
}
