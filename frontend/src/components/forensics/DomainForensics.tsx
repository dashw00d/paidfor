import { colors, fonts } from '../../styles/theme';
import CollapsibleSection from './CollapsibleSection';
import Flag from './Flag';
import RiskMeter from './RiskMeter';

interface DomainForensicsProps {
  avgDomainRiskScore: number;
  highRiskDomainCount: number;
}

export default function DomainForensics({
  avgDomainRiskScore,
  highRiskDomainCount,
}: DomainForensicsProps) {
  const hasData = avgDomainRiskScore > 0 || highRiskDomainCount > 0;
  const riskLevel = avgDomainRiskScore >= 70 ? 'high' : avgDomainRiskScore >= 40 ? 'medium' : 'low';

  return (
    <CollapsibleSection
      title="Domain Intelligence"
      subtitle="WHOIS and DNS analysis of affiliate domains"
      badge={
        hasData ? (
          <Flag
            type={riskLevel === 'high' ? 'danger' : riskLevel === 'medium' ? 'warning' : 'success'}
            label={`${riskLevel} risk`}
          />
        ) : undefined
      }
    >
      {!hasData ? (
        <p style={{ color: colors.muted, fontStyle: 'italic', fontFamily: fonts.body }}>
          No domain intelligence data available. Domain analysis may not have been performed yet.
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
              <RiskMeter score={avgDomainRiskScore} label="Avg Domain Risk" size="small" />
            </div>
            <div style={{ textAlign: 'center' }}>
              <div
                style={{
                  fontSize: '2rem',
                  fontWeight: 'bold',
                  color: highRiskDomainCount > 0 ? colors.alert : colors.success,
                  fontFamily: fonts.header,
                }}
              >
                {highRiskDomainCount}
              </div>
              <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>High-Risk Domains</div>
            </div>
          </div>

          <div style={{ marginTop: '1rem' }}>
            <h4 style={{ margin: '0 0 0.5rem', fontSize: '0.875rem', color: colors.ink, fontFamily: fonts.header, textTransform: 'uppercase' }}>
              Risk Factors Analyzed:
            </h4>
            <ul style={{ margin: 0, paddingLeft: '1.25rem', color: colors.muted, fontSize: '0.875rem', fontFamily: fonts.body }}>
              <li>Domain age (new domains &lt;30 days = higher risk)</li>
              <li>WHOIS privacy protection (hidden registrant = suspicious)</li>
              <li>Hosting location (offshore servers = potential jurisdiction avoidance)</li>
            </ul>
          </div>

          {highRiskDomainCount > 0 && (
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
                <strong>[ALERT]</strong> {highRiskDomainCount} domain(s) associated with this brand
                show signs of being burner/disposable domains, which is common for scam operations.
              </p>
            </div>
          )}

          <p style={{ margin: '1rem 0 0', fontSize: '0.75rem', color: colors.mutedLight, fontFamily: fonts.body }}>
            Domain intelligence helps identify brands using temporary or anonymized infrastructure,
            which is a common pattern for fraudulent operations.
          </p>
        </div>
      )}
    </CollapsibleSection>
  );
}
