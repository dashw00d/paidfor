import { useState, useEffect } from 'react';
import { colors, fonts, baseStyles } from '../styles/theme';
import DossierHeader from './forensics/DossierHeader';
import NetworkAnalysis from './forensics/NetworkAnalysis';
import DiscountAnalysis from './forensics/DiscountAnalysis';
import DomainForensics from './forensics/DomainForensics';
import WebsiteAnalysis from './forensics/WebsiteAnalysis';

interface WebsiteIntel {
  brand_id: number;
  homepage_url: string | null;
  platform_detected: string | null;
  is_dropshipper: boolean;
  has_broken_social_links: boolean;
  social_links_checked: Record<string, string> | null;
  website_risk_score: number;
  risk_level: string;
  last_scraped_at: string | null;
}

interface RiskyCosponsor {
  name: string;
  risk: number;
}

interface BrandForensicsData {
  brand_id: number;
  brand_name: string;
  brand_slug: string;
  ecosystem_risk_score: number;
  ecosystem_risk_level: string;
  risky_cosponsor_count: number;
  risky_cosponsor_brands: RiskyCosponsor[];
  total_cosponsor_count: number;
  avg_discount_percentage: string | null;
  max_discount_percentage: string | null;
  discount_aggressiveness_score: number;
  discount_aggressiveness_level: string;
  fomo_keyword_count: number;
  fomo_keywords_found: string[];
  avg_domain_risk_score: number;
  high_risk_domain_count: number;
  website_intel: WebsiteIntel | null;
  dossier_completeness: number;
  overall_forensic_risk: number;
  overall_risk_level: string;
  calculated_at: string | null;
}

interface ForensicDossierProps {
  brandSlug: string;
  forensics?: BrandForensicsData | null;
}

const API_URL = import.meta.env.PUBLIC_API_URL || 'http://shill-api.test/api';

export default function ForensicDossier({ brandSlug, forensics: initialForensics }: ForensicDossierProps) {
  const [forensics, setForensics] = useState<BrandForensicsData | null>(initialForensics || null);
  const [loading, setLoading] = useState(!initialForensics);
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  useEffect(() => {
    if (initialForensics) {
      setForensics(initialForensics);
      setLoading(false);
      return;
    }

    fetchForensics();
  }, [brandSlug, initialForensics]);

  const fetchForensics = async () => {
    try {
      setLoading(true);
      setError(null);

      const response = await fetch(`${API_URL}/brands/${brandSlug}/forensics`);

      if (response.status === 202) {
        setPending(true);
        setLoading(false);
        setTimeout(fetchForensics, 5000);
        return;
      }

      if (!response.ok) {
        throw new Error('Failed to fetch forensics data');
      }

      const data = await response.json();
      setForensics(data);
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
          [FORENSIC ANALYSIS IN PROGRESS]
        </h3>
        <p style={{ margin: 0, color: colors.muted, fontFamily: fonts.body }}>
          Gathering data on this brand. This page will automatically update when ready.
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
          onClick={fetchForensics}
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

  if (!forensics) {
    return (
      <div
        style={{
          ...baseStyles.card,
          padding: '2rem',
          textAlign: 'center',
          color: colors.muted,
        }}
      >
        <p style={{ margin: 0, fontFamily: fonts.body }}>No forensic data available for this brand yet.</p>
      </div>
    );
  }

  return (
    <div style={{ marginTop: '2rem' }}>
      <DossierHeader
        overallRisk={forensics.overall_forensic_risk}
        riskLevel={forensics.overall_risk_level}
        completeness={forensics.dossier_completeness}
        brandName={forensics.brand_name}
      />

      <NetworkAnalysis
        ecosystemRiskScore={forensics.ecosystem_risk_score}
        ecosystemRiskLevel={forensics.ecosystem_risk_level}
        riskyCosponsorCount={forensics.risky_cosponsor_count}
        riskyCosponsorBrands={forensics.risky_cosponsor_brands}
        totalCosponsorCount={forensics.total_cosponsor_count}
      />

      <DiscountAnalysis
        avgDiscountPercentage={forensics.avg_discount_percentage}
        maxDiscountPercentage={forensics.max_discount_percentage}
        discountAggressivenessScore={forensics.discount_aggressiveness_score}
        discountAggressivenessLevel={forensics.discount_aggressiveness_level}
        fomoKeywordCount={forensics.fomo_keyword_count}
        fomoKeywordsFound={forensics.fomo_keywords_found}
      />

      <DomainForensics
        avgDomainRiskScore={forensics.avg_domain_risk_score}
        highRiskDomainCount={forensics.high_risk_domain_count}
      />

      <WebsiteAnalysis websiteIntel={forensics.website_intel} />

      {forensics.calculated_at && (
        <p style={{ textAlign: 'center', fontSize: '0.75rem', color: colors.mutedLight, marginTop: '1rem', fontFamily: fonts.body }}>
          Last updated: {new Date(forensics.calculated_at).toLocaleString()}
        </p>
      )}
    </div>
  );
}
