// PaidFor.net Design System - "Receipt Aesthetic"
// Forensic, Immutable, Cold

export const colors = {
  ink: '#000000',        // Primary text, borders
  paper: '#F4F4F4',      // Background (receipt white)
  alert: '#FF3B30',      // [PAID FOR] stamps, high risk
  warning: '#F59E0B',    // Medium risk
  success: '#22C55E',    // [AUTHENTIC] stamps
  muted: '#6B7280',      // Secondary text
  mutedLight: '#9CA3AF', // Tertiary text
} as const;

export const fonts = {
  header: "'Space Mono', monospace",
  body: "'JetBrains Mono', monospace",
} as const;

export const baseStyles = {
  card: {
    background: colors.paper,
    border: `1px solid ${colors.ink}`,
    padding: '1rem',
    fontFamily: fonts.body,
  } as React.CSSProperties,

  cardHeader: {
    background: colors.paper,
    border: `1px solid ${colors.ink}`,
    padding: '1.5rem',
    marginBottom: '1rem',
    fontFamily: fonts.body,
  } as React.CSSProperties,

  stamp: {
    display: 'inline-block',
    padding: '2px 8px',
    border: '2px solid currentColor',
    fontWeight: 700,
    textTransform: 'uppercase' as const,
    transform: 'rotate(-2deg)',
    fontFamily: fonts.header,
    fontSize: '12px',
    letterSpacing: '0.5px',
  } as React.CSSProperties,

  section: {
    background: colors.paper,
    border: `1px solid ${colors.ink}`,
    marginBottom: '1rem',
    overflow: 'hidden',
  } as React.CSSProperties,

  ledgerEntry: {
    fontFamily: fonts.body,
    fontSize: '13px',
    padding: '8px 12px',
    borderBottom: `1px solid ${colors.ink}`,
    display: 'flex',
    justifyContent: 'space-between',
    alignItems: 'center',
  } as React.CSSProperties,

  button: {
    background: 'none',
    border: `1px solid ${colors.ink}`,
    padding: '0.5rem 1rem',
    fontFamily: fonts.body,
    cursor: 'pointer',
    color: colors.ink,
  } as React.CSSProperties,

  buttonDanger: {
    background: 'none',
    border: `2px solid ${colors.alert}`,
    padding: '0.5rem 1rem',
    fontFamily: fonts.body,
    cursor: 'pointer',
    color: colors.alert,
  } as React.CSSProperties,
} as const;

// Helper function to get stamp color based on type
export function getStampColor(type: 'scripted' | 'authentic' | 'paid-for' | 'warning' | 'danger' | 'success' | 'info'): string {
  switch (type) {
    case 'scripted':
    case 'paid-for':
    case 'danger':
      return colors.alert;
    case 'warning':
      return colors.warning;
    case 'authentic':
    case 'success':
      return colors.success;
    case 'info':
    default:
      return colors.ink;
  }
}

// Helper function to get risk color
export function getRiskColor(score: number): string {
  if (score >= 70) return colors.alert;
  if (score >= 40) return colors.warning;
  return colors.success;
}

// Helper function to get level color
export function getLevelColor(level: string): string {
  switch (level) {
    case 'high':
    case 'poor':
    case 'scripted':
      return colors.alert;
    case 'medium':
    case 'fair':
    case 'mixed':
      return colors.warning;
    case 'low':
    case 'excellent':
    case 'good':
    case 'authentic':
      return colors.success;
    default:
      return colors.muted;
  }
}
