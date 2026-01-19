import { useState, type ReactNode } from 'react';
import { colors, fonts, baseStyles } from '../../styles/theme';

interface CollapsibleSectionProps {
  title: string;
  subtitle?: string;
  defaultOpen?: boolean;
  badge?: ReactNode;
  children: ReactNode;
}

export default function CollapsibleSection({
  title,
  subtitle,
  defaultOpen = true,
  badge,
  children,
}: CollapsibleSectionProps) {
  const [isOpen, setIsOpen] = useState(defaultOpen);

  return (
    <div style={baseStyles.section}>
      <button
        onClick={() => setIsOpen(!isOpen)}
        style={{
          width: '100%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          padding: '1rem 1.5rem',
          background: 'none',
          border: 'none',
          borderBottom: isOpen ? `1px solid ${colors.ink}` : 'none',
          cursor: 'pointer',
          textAlign: 'left',
          fontFamily: fonts.body,
        }}
      >
        <div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <h3 style={{ margin: 0, fontSize: '1rem', fontWeight: 700, color: colors.ink, fontFamily: fonts.header }}>
              {title}
            </h3>
            {badge}
          </div>
          {subtitle && (
            <p style={{ margin: '4px 0 0', fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body }}>{subtitle}</p>
          )}
        </div>
        <span
          style={{
            transform: isOpen ? 'rotate(180deg)' : 'rotate(0deg)',
            transition: 'transform 0.2s',
            fontSize: '1rem',
            color: colors.ink,
            fontFamily: fonts.body,
          }}
        >
          [v]
        </span>
      </button>
      {isOpen && <div style={{ padding: '1rem 1.5rem' }}>{children}</div>}
    </div>
  );
}
