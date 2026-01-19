import { colors, fonts } from '../../styles/theme';
import CollapsibleSection from './CollapsibleSection';
import Flag from './Flag';
import RiskMeter from './RiskMeter';

interface RiskyCosponsor {
  name: string;
  risk: number;
}

interface NetworkAnalysisProps {
  ecosystemRiskScore: number;
  ecosystemRiskLevel: string;
  riskyCosponsorCount: number;
  riskyCosponsorBrands: RiskyCosponsor[];
  totalCosponsorCount: number;
}

export default function NetworkAnalysis({
  ecosystemRiskScore,
  ecosystemRiskLevel,
  riskyCosponsorCount,
  riskyCosponsorBrands,
  totalCosponsorCount,
}: NetworkAnalysisProps) {
  const hasData = totalCosponsorCount > 0;

  return (
    <CollapsibleSection
      title="Network Analysis"
      subtitle="Brands sharing the same creators (co-sponsors)"
      badge={
        hasData ? (
          <Flag
            type={ecosystemRiskLevel === 'high' ? 'danger' : ecosystemRiskLevel === 'medium' ? 'warning' : 'success'}
            label={`${ecosystemRiskLevel} ecosystem`}
          />
        ) : undefined
      }
    >
      {!hasData ? (
        <p style={{ color: colors.muted, fontStyle: 'italic', fontFamily: fonts.body }}>
          No co-sponsor network detected. This brand may be new or have limited sponsorship data.
        </p>
      ) : (
        <div>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))',
              gap: '1rem',
              marginBottom: '1rem',
            }}
          >
            <div style={{ textAlign: 'center' }}>
              <RiskMeter score={ecosystemRiskScore} label="Ecosystem Risk" size="small" />
            </div>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '2rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
                {totalCosponsorCount}
              </div>
              <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Total Co-sponsors</div>
            </div>
            <div style={{ textAlign: 'center' }}>
              <div
                style={{
                  fontSize: '2rem',
                  fontWeight: 'bold',
                  color: riskyCosponsorCount > 0 ? colors.alert : colors.success,
                  fontFamily: fonts.header,
                }}
              >
                {riskyCosponsorCount}
              </div>
              <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Risky Co-sponsors</div>
            </div>
          </div>

          {riskyCosponsorBrands.length > 0 && (
            <div>
              <h4 style={{ margin: '1rem 0 0.5rem', fontSize: '0.875rem', color: colors.ink, fontFamily: fonts.header, textTransform: 'uppercase' }}>
                High-Risk Co-sponsors:
              </h4>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                {riskyCosponsorBrands.slice(0, 10).map((brand, i) => (
                  <Flag
                    key={i}
                    type="danger"
                    label={`${brand.name} (${brand.risk})`}
                    tooltip={`Risk score: ${brand.risk}/100`}
                  />
                ))}
                {riskyCosponsorBrands.length > 10 && (
                  <Flag type="info" label={`+${riskyCosponsorBrands.length - 10} more`} />
                )}
              </div>
            </div>
          )}

          <p style={{ margin: '1rem 0 0', fontSize: '0.75rem', color: colors.mutedLight, fontFamily: fonts.body }}>
            Brands that share creators often target similar audiences. A high concentration of risky
            co-sponsors may indicate participation in a questionable marketing network.
          </p>
        </div>
      )}
    </CollapsibleSection>
  );
}
