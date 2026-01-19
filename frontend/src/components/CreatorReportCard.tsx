import { useState, useEffect } from 'react';
import { colors, fonts, baseStyles, getLevelColor } from '../styles/theme';
import Flag from './forensics/Flag';

interface TopSponsor {
  brand_id: number;
  name: string;
  slug: string;
  count: number;
}

interface CreatorStatsData {
  creator_id: number;
  creator_name: string;
  creator_slug: string;
  channel_id: string;
  total_sponsorships: number;
  total_videos: number;
  unique_brands: number;
  sellout_score: string;
  sellout_level: string;
  sponsor_saturation: string;
  total_views: number;
  formatted_views: string;
  total_exposure_seconds: number;
  formatted_exposure: string;
  estimated_earnings: string;
  formatted_earnings: string;
  avg_script_similarity: number | null;
  forensic_rating: number | null;
  authenticity_level: string;
  undisclosed_count: number;
  disclosure_rate: string;
  compliance_level: string;
  scam_brand_count: number;
  deleted_video_count: number;
  top_sponsors: TopSponsor[] | null;
  category_breakdown: Record<string, number> | null;
  monthly_trend: Record<string, number> | null;
  calculated_at: string | null;
}

interface CreatorReportCardProps {
  creatorSlug: string;
  stats?: CreatorStatsData | null;
}

const API_URL = import.meta.env.PUBLIC_API_URL || 'http://shill-api.test/api';

export default function CreatorReportCard({ creatorSlug, stats: initialStats }: CreatorReportCardProps) {
  const [stats, setStats] = useState<CreatorStatsData | null>(initialStats || null);
  const [loading, setLoading] = useState(!initialStats);
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  useEffect(() => {
    if (initialStats) {
      setStats(initialStats);
      setLoading(false);
      return;
    }

    fetchStats();
  }, [creatorSlug, initialStats]);

  const fetchStats = async () => {
    try {
      setLoading(true);
      setError(null);

      const response = await fetch(`${API_URL}/creators/${creatorSlug}/stats`);

      if (response.status === 202) {
        setPending(true);
        setLoading(false);
        setTimeout(fetchStats, 5000);
        return;
      }

      if (!response.ok) {
        throw new Error('Failed to fetch creator stats');
      }

      const data = await response.json();
      setStats(data);
      setPending(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'An error occurred');
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return (
      <div
        style={{
          ...baseStyles.card,
          padding: '2rem',
          textAlign: 'center',
          color: colors.muted,
        }}
      >
        <p style={{ margin: 0, fontFamily: fonts.body }}>
          Pulling records<span style={{ animation: 'blink 1s infinite' }}>_</span>
        </p>
      </div>
    );
  }

  if (pending) {
    return (
      <div
        style={{
          ...baseStyles.card,
          padding: '2rem',
          textAlign: 'center',
          borderColor: colors.warning,
          borderWidth: '2px',
        }}
      >
        <h3 style={{ margin: '0 0 0.5rem', color: colors.warning, fontFamily: fonts.header }}>
          [CALCULATING STATS]
        </h3>
        <p style={{ margin: 0, color: colors.muted, fontFamily: fonts.body }}>
          Crunching the numbers. This page will automatically update when ready.
        </p>
      </div>
    );
  }

  if (error) {
    return (
      <div
        style={{
          ...baseStyles.card,
          padding: '2rem',
          textAlign: 'center',
          borderColor: colors.alert,
          borderWidth: '2px',
        }}
      >
        <h3 style={{ margin: '0 0 0.5rem', color: colors.alert, fontFamily: fonts.header }}>
          [ERROR]
        </h3>
        <p style={{ margin: 0, color: colors.alert, fontFamily: fonts.body }}>{error}</p>
        <button
          onClick={fetchStats}
          style={{
            ...baseStyles.buttonDanger,
            marginTop: '1rem',
          }}
        >
          RETRY
        </button>
      </div>
    );
  }

  if (!stats) {
    return (
      <div
        style={{
          ...baseStyles.card,
          padding: '2rem',
          textAlign: 'center',
          color: colors.muted,
        }}
      >
        <p style={{ margin: 0, fontFamily: fonts.body }}>No stats available for this creator yet.</p>
      </div>
    );
  }

  return (
    <div style={{ marginTop: '2rem' }}>
      {/* Header Section */}
      <div style={baseStyles.cardHeader}>
        <h2 style={{ margin: '0 0 1rem', color: colors.ink, fontFamily: fonts.header }}>
          CREATOR REPORT CARD
        </h2>

        {/* Key Metrics Grid */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))',
            gap: '1rem',
          }}
        >
          {/* Sellout Score */}
          <div
            style={{
              border: `1px solid ${colors.ink}`,
              padding: '1rem',
              textAlign: 'center',
            }}
          >
            <div style={{ fontSize: '0.75rem', color: colors.muted, marginBottom: '0.25rem', fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Sellout Ratio
            </div>
            <div
              style={{
                fontSize: '1.5rem',
                fontWeight: 'bold',
                color: getLevelColor(stats.sellout_level),
                fontFamily: fonts.header,
              }}
            >
              {stats.sellout_score}%
            </div>
            <Flag
              type={stats.sellout_level === 'high' ? 'danger' : stats.sellout_level === 'medium' ? 'warning' : 'success'}
              label={stats.sellout_level}
            />
          </div>

          {/* Forensic Rating */}
          <div
            style={{
              border: `1px solid ${colors.ink}`,
              padding: '1rem',
              textAlign: 'center',
            }}
          >
            <div style={{ fontSize: '0.75rem', color: colors.muted, marginBottom: '0.25rem', fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Risk Score
            </div>
            <div
              style={{
                fontSize: '1.5rem',
                fontWeight: 'bold',
                color: getLevelColor(stats.authenticity_level),
                fontFamily: fonts.header,
              }}
            >
              {stats.forensic_rating !== null ? `${stats.forensic_rating}/100` : 'N/A'}
            </div>
            <Flag
              type={stats.authenticity_level === 'scripted' ? 'danger' : stats.authenticity_level === 'mixed' ? 'warning' : 'success'}
              label={stats.authenticity_level}
            />
          </div>

          {/* Disclosure Rate */}
          <div
            style={{
              border: `1px solid ${colors.ink}`,
              padding: '1rem',
              textAlign: 'center',
            }}
          >
            <div style={{ fontSize: '0.75rem', color: colors.muted, marginBottom: '0.25rem', fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Disclosure Rate
            </div>
            <div
              style={{
                fontSize: '1.5rem',
                fontWeight: 'bold',
                color: getLevelColor(stats.compliance_level),
                fontFamily: fonts.header,
              }}
            >
              {stats.disclosure_rate}%
            </div>
            <Flag
              type={stats.compliance_level === 'poor' ? 'danger' : stats.compliance_level === 'fair' ? 'warning' : 'success'}
              label={stats.compliance_level}
            />
          </div>

          {/* Estimated Earnings */}
          <div
            style={{
              border: `1px solid ${colors.ink}`,
              padding: '1rem',
              textAlign: 'center',
            }}
          >
            <div style={{ fontSize: '0.75rem', color: colors.muted, marginBottom: '0.25rem', fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Est. Earnings
            </div>
            <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.success, fontFamily: fonts.header }}>
              {stats.formatted_earnings}
            </div>
            <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body }}>from sponsors</div>
          </div>
        </div>
      </div>

      {/* Stats Overview */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
          gap: '1rem',
          marginBottom: '1rem',
        }}
      >
        <div style={baseStyles.card}>
          <div style={{ fontSize: '0.875rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Total Sponsorships</div>
          <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
            {stats.total_sponsorships}
          </div>
        </div>

        <div style={baseStyles.card}>
          <div style={{ fontSize: '0.875rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Unique Brands</div>
          <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
            {stats.unique_brands}
          </div>
        </div>

        <div style={baseStyles.card}>
          <div style={{ fontSize: '0.875rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Sponsor Saturation</div>
          <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
            {stats.sponsor_saturation}%
          </div>
        </div>

        <div style={baseStyles.card}>
          <div style={{ fontSize: '0.875rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Total Views</div>
          <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
            {stats.formatted_views}
          </div>
        </div>
      </div>

      {/* Risk Flags */}
      {(stats.scam_brand_count > 0 || stats.undisclosed_count > 0 || stats.deleted_video_count > 0) && (
        <div
          style={{
            ...baseStyles.card,
            marginBottom: '1rem',
            borderColor: colors.alert,
            borderWidth: '2px',
          }}
        >
          <h3 style={{ margin: '0 0 0.75rem', color: colors.alert, fontSize: '1rem', fontFamily: fonts.header }}>
            [RISK FLAGS]
          </h3>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.5rem' }}>
            {stats.scam_brand_count > 0 && (
              <Flag type="danger" label={`${stats.scam_brand_count} RISKY BRAND${stats.scam_brand_count > 1 ? 'S' : ''}`} />
            )}
            {stats.undisclosed_count > 0 && (
              <Flag type="warning" label={`${stats.undisclosed_count} UNDISCLOSED`} />
            )}
            {stats.deleted_video_count > 0 && (
              <Flag type="info" label={`${stats.deleted_video_count} DELETED VIDEO${stats.deleted_video_count > 1 ? 'S' : ''}`} />
            )}
          </div>
        </div>
      )}

      {/* Top Patrons */}
      {stats.top_sponsors && stats.top_sponsors.length > 0 && (
        <div
          style={{
            ...baseStyles.card,
            marginBottom: '1rem',
          }}
        >
          <h3 style={{ margin: '0 0 0.75rem', color: colors.ink, fontSize: '1rem', fontFamily: fonts.header }}>
            TOP PATRONS
          </h3>
          <div style={{ display: 'flex', flexDirection: 'column' }}>
            {stats.top_sponsors.slice(0, 5).map((sponsor, index) => (
              <a
                key={sponsor.brand_id}
                href={`/brands/${sponsor.slug}`}
                style={{
                  ...baseStyles.ledgerEntry,
                  textDecoration: 'none',
                  color: 'inherit',
                  borderBottom: index < 4 ? `1px solid ${colors.ink}` : 'none',
                }}
              >
                <span style={{ color: colors.ink, fontFamily: fonts.body }}>{sponsor.name}</span>
                <span
                  style={{
                    border: `1px solid ${colors.ink}`,
                    color: colors.ink,
                    padding: '2px 8px',
                    fontSize: '0.875rem',
                    fontFamily: fonts.body,
                  }}
                >
                  {sponsor.count} sponsorship{sponsor.count > 1 ? 's' : ''}
                </span>
              </a>
            ))}
          </div>
        </div>
      )}

      {/* Category Breakdown */}
      {stats.category_breakdown && Object.keys(stats.category_breakdown).length > 0 && (
        <div
          style={{
            ...baseStyles.card,
            marginBottom: '1rem',
          }}
        >
          <h3 style={{ margin: '0 0 0.75rem', color: colors.ink, fontSize: '1rem', fontFamily: fonts.header }}>
            CONTENT CATEGORIES
          </h3>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.5rem' }}>
            {Object.entries(stats.category_breakdown)
              .slice(0, 6)
              .map(([category, count]) => (
                <span
                  key={category}
                  style={{
                    border: `1px solid ${colors.ink}`,
                    color: colors.ink,
                    padding: '4px 12px',
                    fontSize: '0.875rem',
                    fontFamily: fonts.body,
                  }}
                >
                  {category}: {count}
                </span>
              ))}
          </div>
        </div>
      )}

      {stats.calculated_at && (
        <p style={{ textAlign: 'center', fontSize: '0.75rem', color: colors.mutedLight, marginTop: '1rem', fontFamily: fonts.body }}>
          Last updated: {new Date(stats.calculated_at).toLocaleString()}
        </p>
      )}
    </div>
  );
}
