import { colors, fonts } from '../../styles/theme';
import CollapsibleSection from './CollapsibleSection';
import Flag from './Flag';
import RiskMeter from './RiskMeter';

interface DiscountAnalysisProps {
  avgDiscountPercentage: string | null;
  maxDiscountPercentage: string | null;
  discountAggressivenessScore: number;
  discountAggressivenessLevel: string;
  fomoKeywordCount: number;
  fomoKeywordsFound: string[];
}

export default function DiscountAnalysis({
  avgDiscountPercentage,
  maxDiscountPercentage,
  discountAggressivenessScore,
  discountAggressivenessLevel,
  fomoKeywordCount,
  fomoKeywordsFound,
}: DiscountAnalysisProps) {
  const hasData = avgDiscountPercentage !== null || fomoKeywordCount > 0;

  return (
    <CollapsibleSection
      title="Discount Forensics"
      subtitle="Analysis of pricing tactics and urgency language"
      badge={
        hasData ? (
          <Flag
            type={discountAggressivenessLevel === 'high' ? 'danger' : discountAggressivenessLevel === 'medium' ? 'warning' : 'success'}
            label={discountAggressivenessLevel === 'high' ? 'Aggressive' : discountAggressivenessLevel === 'medium' ? 'Moderate' : 'Normal'}
          />
        ) : undefined
      }
    >
      {!hasData ? (
        <p style={{ color: colors.muted, fontStyle: 'italic', fontFamily: fonts.body }}>
          No discount or FOMO language detected in sponsorship transcripts.
        </p>
      ) : (
        <div>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(120px, 1fr))',
              gap: '1rem',
              marginBottom: '1rem',
            }}
          >
            <div style={{ textAlign: 'center' }}>
              <RiskMeter score={discountAggressivenessScore} label="Aggressiveness" size="small" />
            </div>
            {avgDiscountPercentage && (
              <div style={{ textAlign: 'center' }}>
                <div style={{ fontSize: '1.5rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
                  {avgDiscountPercentage}
                </div>
                <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Avg Discount</div>
              </div>
            )}
            {maxDiscountPercentage && (
              <div style={{ textAlign: 'center' }}>
                <div
                  style={{
                    fontSize: '1.5rem',
                    fontWeight: 'bold',
                    color: parseFloat(maxDiscountPercentage) > 50 ? colors.alert : colors.ink,
                    fontFamily: fonts.header,
                  }}
                >
                  {maxDiscountPercentage}
                </div>
                <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Max Discount</div>
              </div>
            )}
            <div style={{ textAlign: 'center' }}>
              <div
                style={{
                  fontSize: '1.5rem',
                  fontWeight: 'bold',
                  color: fomoKeywordCount > 5 ? colors.alert : colors.ink,
                  fontFamily: fonts.header,
                }}
              >
                {fomoKeywordCount}
              </div>
              <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>FOMO Triggers</div>
            </div>
          </div>

          {fomoKeywordsFound.length > 0 && (
            <div>
              <h4 style={{ margin: '1rem 0 0.5rem', fontSize: '0.875rem', color: colors.ink, fontFamily: fonts.header, textTransform: 'uppercase' }}>
                Urgency Language Detected:
              </h4>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                {fomoKeywordsFound.map((keyword, i) => (
                  <Flag key={i} type="warning" label={keyword} />
                ))}
              </div>
            </div>
          )}

          {maxDiscountPercentage && parseFloat(maxDiscountPercentage) > 50 && (
            <div
              style={{
                marginTop: '1rem',
                padding: '0.75rem',
                background: colors.paper,
                border: `2px solid ${colors.alert}`,
                borderLeft: `4px solid ${colors.alert}`,
              }}
            >
              <p style={{ margin: 0, fontSize: '0.875rem', color: colors.alert, fontFamily: fonts.body }}>
                <strong>[WARNING]</strong> Discounts over 50% are often used by dropshippers or
                brands with inflated base prices. Legitimate brands rarely offer such steep
                discounts.
              </p>
            </div>
          )}

          <p style={{ margin: '1rem 0 0', fontSize: '0.75rem', color: colors.mutedLight, fontFamily: fonts.body }}>
            High aggressiveness scores indicate heavy use of pressure tactics and urgency language
            in sponsorships.
          </p>
        </div>
      )}
    </CollapsibleSection>
  );
}
