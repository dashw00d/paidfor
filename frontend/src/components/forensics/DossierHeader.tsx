import { colors, fonts, baseStyles } from '../../styles/theme';
import RiskMeter from './RiskMeter';
import Flag from './Flag';

interface DossierHeaderProps {
  overallRisk: number;
  riskLevel: string;
  completeness: number;
  brandName: string;
}

export default function DossierHeader({
  overallRisk,
  riskLevel,
  completeness,
  brandName,
}: DossierHeaderProps) {
  return (
    <div style={baseStyles.cardHeader}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start' }}>
        <div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '8px' }}>
            <h2 style={{ margin: 0, fontSize: '1.25rem', color: colors.ink, fontFamily: fonts.header }}>
              FORENSIC DOSSIER
            </h2>
            <Flag
              type={riskLevel === 'high' ? 'danger' : riskLevel === 'medium' ? 'warning' : 'success'}
              label={`${riskLevel.toUpperCase()} RISK`}
            />
          </div>
          <p style={{ margin: 0, color: colors.muted, fontSize: '0.875rem', fontFamily: fonts.body }}>
            Financial forensics on {brandName}'s digital footprint
          </p>
        </div>
        <RiskMeter score={overallRisk} size="medium" />
      </div>

      <div style={{ marginTop: '1.5rem' }}>
        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            marginBottom: '4px',
            fontSize: '0.875rem',
            fontFamily: fonts.body,
          }}
        >
          <span style={{ color: colors.muted, textTransform: 'uppercase', letterSpacing: '0.5px', fontSize: '0.75rem' }}>Dossier Completeness</span>
          <span style={{ fontWeight: 700 }}>{completeness}%</span>
        </div>
        <div
          style={{
            height: '8px',
            background: colors.ink,
            opacity: 0.1,
            overflow: 'hidden',
            border: `1px solid ${colors.ink}`,
          }}
        >
          <div
            style={{
              height: '100%',
              width: `${completeness}%`,
              background: completeness >= 75 ? colors.success : completeness >= 50 ? colors.warning : colors.alert,
              transition: 'width 0.3s ease',
            }}
          />
        </div>
        <p style={{ margin: '8px 0 0', fontSize: '0.75rem', color: colors.mutedLight, fontFamily: fonts.body }}>
          {completeness < 50
            ? 'Limited data available. More analysis needed.'
            : completeness < 75
              ? 'Partial data collected. Some sections may be incomplete.'
              : 'Comprehensive data collected across all forensic categories.'}
        </p>
      </div>
    </div>
  );
}
