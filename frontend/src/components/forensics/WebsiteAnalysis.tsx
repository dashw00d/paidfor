import { colors, fonts } from '../../styles/theme';
import CollapsibleSection from './CollapsibleSection';
import Flag from './Flag';
import RiskMeter from './RiskMeter';

interface SocialLinksChecked {
  [platform: string]: string;
}

interface WebsiteIntel {
  homepage_url: string | null;
  platform_detected: string | null;
  is_dropshipper: boolean;
  has_broken_social_links: boolean;
  social_links_checked: SocialLinksChecked | null;
  website_risk_score: number;
  risk_level: string;
}

interface WebsiteAnalysisProps {
  websiteIntel: WebsiteIntel | null;
}

const platformLabels: Record<string, string> = {
  shopify: 'Shopify',
  woocommerce: 'WooCommerce',
  squarespace: 'Squarespace',
  bigcommerce: 'BigCommerce',
  wix: 'Wix',
  magento: 'Magento',
};

export default function WebsiteAnalysis({ websiteIntel }: WebsiteAnalysisProps) {
  if (!websiteIntel) {
    return (
      <CollapsibleSection
        title="Website Analysis"
        subtitle="Platform detection and social presence verification"
      >
        <p style={{ color: colors.muted, fontStyle: 'italic', fontFamily: fonts.body }}>
          Website analysis has not been performed yet. This data will be populated when the brand's
          website is scraped.
        </p>
      </CollapsibleSection>
    );
  }

  const {
    homepage_url,
    platform_detected,
    is_dropshipper,
    has_broken_social_links,
    social_links_checked,
    website_risk_score,
    risk_level,
  } = websiteIntel;

  return (
    <CollapsibleSection
      title="Website Analysis"
      subtitle="Platform detection and social presence verification"
      badge={
        <Flag
          type={risk_level === 'high' ? 'danger' : risk_level === 'medium' ? 'warning' : 'success'}
          label={`${risk_level} risk`}
        />
      }
    >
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
            <RiskMeter score={website_risk_score} label="Website Risk" size="small" />
          </div>
          {platform_detected && (
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.25rem', fontWeight: 'bold', color: colors.ink, fontFamily: fonts.header }}>
                {platformLabels[platform_detected] || platform_detected}
              </div>
              <div style={{ fontSize: '0.75rem', color: colors.muted, fontFamily: fonts.body, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Platform Detected</div>
            </div>
          )}
        </div>

        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '1rem' }}>
          {is_dropshipper && (
            <Flag type="danger" label="Likely Dropshipper" tooltip="Detected indicators of dropshipping operations" />
          )}
          {has_broken_social_links && (
            <Flag type="warning" label="Broken Social Links" tooltip="One or more social media links return 404 errors" />
          )}
          {platform_detected === 'shopify' && !social_links_checked && (
            <Flag type="warning" label="No Social Presence" tooltip="Shopify store with no detected social media links" />
          )}
        </div>

        {social_links_checked && Object.keys(social_links_checked).length > 0 && (
          <div>
            <h4 style={{ margin: '0 0 0.5rem', fontSize: '0.875rem', color: colors.ink, fontFamily: fonts.header, textTransform: 'uppercase' }}>
              Social Media Verification:
            </h4>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
              {Object.entries(social_links_checked).map(([platform, status]) => (
                <Flag
                  key={platform}
                  type={status === 'valid' ? 'success' : status === '404' ? 'danger' : 'warning'}
                  label={`${platform}: ${status}`}
                />
              ))}
            </div>
          </div>
        )}

        {is_dropshipper && (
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
              <strong>[DROPSHIPPER DETECTED]</strong> This website shows signs of being a dropshipping
              operation (mentions of AliExpress, long shipping times, etc.). Products may be
              significantly marked up from their actual source.
            </p>
          </div>
        )}

        {homepage_url && (
          <p style={{ margin: '1rem 0 0', fontSize: '0.75rem', color: colors.mutedLight, fontFamily: fonts.body }}>
            Analyzed: {homepage_url}
          </p>
        )}
      </div>
    </CollapsibleSection>
  );
}
