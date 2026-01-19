import { colors, fonts } from '../styles/theme';
import StampBadge from './StampBadge';

interface TransactionEntryProps {
  timestamp: string;
  creator: string;
  creatorSlug?: string;
  brand: string;
  brandSlug?: string;
  estimatedValue?: string;
  scriptFidelity?: number;
  isAuthentic?: boolean;
}

export default function TransactionEntry({
  timestamp,
  creator,
  creatorSlug,
  brand,
  brandSlug,
  estimatedValue,
  scriptFidelity,
  isAuthentic,
}: TransactionEntryProps) {
  const fidelityLabel = scriptFidelity !== undefined
    ? scriptFidelity < 30
      ? 'Authentic'
      : scriptFidelity > 70
        ? 'Scripted'
        : 'Mixed'
    : null;

  const fidelityType = scriptFidelity !== undefined
    ? scriptFidelity < 30
      ? 'authentic'
      : scriptFidelity > 70
        ? 'scripted'
        : 'warning'
    : null;

  return (
    <div
      style={{
        fontFamily: fonts.body,
        fontSize: '13px',
        padding: '8px 12px',
        borderBottom: `1px solid ${colors.ink}`,
        display: 'flex',
        flexDirection: 'column',
        gap: '4px',
      }}
    >
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: '8px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
          <span style={{ color: colors.muted, fontSize: '12px' }}>[{timestamp}]</span>
          {creatorSlug ? (
            <a href={`/creators/${creatorSlug}`} style={{ color: colors.ink, textDecoration: 'underline' }}>
              {creator}
            </a>
          ) : (
            <span>{creator}</span>
          )}
          <span style={{ color: colors.muted }}>accepted transaction from</span>
          {brandSlug ? (
            <a href={`/brands/${brandSlug}`} style={{ color: colors.ink, textDecoration: 'underline' }}>
              {brand}
            </a>
          ) : (
            <span>{brand}</span>
          )}
        </div>
        {fidelityType && fidelityLabel && (
          <StampBadge type={fidelityType} label={fidelityLabel} size="small" />
        )}
      </div>
      {(estimatedValue || scriptFidelity !== undefined) && (
        <div style={{ display: 'flex', gap: '16px', fontSize: '12px', color: colors.muted, marginLeft: '12px' }}>
          {estimatedValue && <span>Est. Value: {estimatedValue}</span>}
          {scriptFidelity !== undefined && <span>Script Fidelity: {scriptFidelity}%</span>}
        </div>
      )}
    </div>
  );
}
