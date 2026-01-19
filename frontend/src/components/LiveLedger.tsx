import { useState, useEffect } from 'react';
import { colors, fonts, baseStyles } from '../styles/theme';
import TransactionEntry from './TransactionEntry';

interface LedgerEntry {
  id: number;
  timestamp: string;
  creator_name: string;
  creator_slug: string;
  brand_name: string;
  brand_slug: string;
  estimated_value?: string;
  script_fidelity?: number;
}

interface LiveLedgerProps {
  initialEntries?: LedgerEntry[];
  limit?: number;
}

const API_URL = import.meta.env.PUBLIC_API_URL || 'http://shill-api.test/api';

export default function LiveLedger({ initialEntries, limit = 10 }: LiveLedgerProps) {
  const [entries, setEntries] = useState<LedgerEntry[]>(initialEntries || []);
  const [loading, setLoading] = useState(!initialEntries);

  useEffect(() => {
    if (initialEntries) {
      setEntries(initialEntries);
      return;
    }

    fetchEntries();
  }, [initialEntries]);

  const fetchEntries = async () => {
    try {
      setLoading(true);
      const response = await fetch(`${API_URL}/ledger/recent?limit=${limit}`);
      if (response.ok) {
        const data = await response.json();
        setEntries(data);
      }
    } catch (err) {
      // API not available, use empty state
    } finally {
      setLoading(false);
    }
  };

  return (
    <div
      style={{
        ...baseStyles.section,
        marginBottom: '2rem',
      }}
    >
      <div
        style={{
          padding: '12px 16px',
          borderBottom: `1px solid ${colors.ink}`,
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
        }}
      >
        <h2 style={{ margin: 0, fontSize: '14px', fontFamily: fonts.header, textTransform: 'uppercase', letterSpacing: '1px' }}>
          Live Transaction Ledger
        </h2>
        <span style={{ fontSize: '11px', color: colors.muted, fontFamily: fonts.body }}>
          Recent sponsorship transactions
        </span>
      </div>

      {loading ? (
        <div style={{ padding: '2rem', textAlign: 'center', fontFamily: fonts.body, color: colors.muted }}>
          <span>Pulling records</span>
          <span style={{ animation: 'blink 1s infinite' }}>_</span>
        </div>
      ) : entries.length === 0 ? (
        <div style={{ padding: '2rem', textAlign: 'center', fontFamily: fonts.body, color: colors.muted }}>
          <p style={{ margin: 0 }}>No transactions recorded yet.</p>
          <p style={{ margin: '0.5rem 0 0', fontSize: '12px' }}>
            Transaction data will appear here once the backend is connected.
          </p>
        </div>
      ) : (
        <div style={{ maxHeight: '400px', overflowY: 'auto' }}>
          {entries.map((entry) => (
            <TransactionEntry
              key={entry.id}
              timestamp={entry.timestamp}
              creator={entry.creator_name}
              creatorSlug={entry.creator_slug}
              brand={entry.brand_name}
              brandSlug={entry.brand_slug}
              estimatedValue={entry.estimated_value}
              scriptFidelity={entry.script_fidelity}
            />
          ))}
        </div>
      )}
    </div>
  );
}
