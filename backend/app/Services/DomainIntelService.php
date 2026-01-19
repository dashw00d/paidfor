<?php

namespace App\Services;

use App\Models\DomainIntel;
use Iodev\Whois\Factory;
use Iodev\Whois\Whois;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class DomainIntelService
{
    protected Whois $whois;

    private const US_EU_COUNTRIES = [
        'US', 'CA', 'GB', 'DE', 'FR', 'NL', 'IE', 'ES', 'IT', 'SE',
        'NO', 'DK', 'FI', 'BE', 'AT', 'CH', 'PL', 'PT', 'AU', 'NZ',
    ];

    private const RISK_WEIGHTS = [
        'new_domain' => 40,
        'privacy_protected' => 20,
        'offshore_hosted' => 30,
    ];

    public function __construct()
    {
        $this->whois = Factory::get()->createWhois();
    }

    /**
     * Enrich a domain with WHOIS and DNS data.
     */
    public function enrichDomain(string $domain): ?DomainIntel
    {
        $domain = $this->normalizeDomain($domain);

        if (!$domain) {
            return null;
        }

        try {
            $whoisData = $this->lookupWhois($domain);
            $dnsData = $this->lookupDns($domain);

            $data = array_merge($whoisData, $dnsData);
            $data['risk_flags'] = $this->detectRiskFlags($data);
            $data['domain_risk_score'] = $this->calculateRiskScore($data);
            $data['whois_fetched_at'] = now();

            return DomainIntel::updateOrCreate(
                ['domain' => $domain],
                $data
            );
        } catch (\Exception $e) {
            Log::warning("Failed to enrich domain {$domain}: " . $e->getMessage());

            return DomainIntel::updateOrCreate(
                ['domain' => $domain],
                [
                    'whois_fetched_at' => now(),
                    'risk_flags' => ['lookup_failed'],
                ]
            );
        }
    }

    /**
     * Lookup WHOIS information for a domain.
     */
    public function lookupWhois(string $domain): array
    {
        $data = [
            'registrar' => null,
            'creation_date' => null,
            'domain_age_days' => null,
            'is_privacy_protected' => false,
            'is_new_domain' => false,
        ];

        try {
            $info = $this->whois->loadDomainInfo($domain);

            if (!$info) {
                return $data;
            }

            $data['registrar'] = $info->registrar;

            if ($info->creationDate) {
                $creationDate = Carbon::createFromTimestamp($info->creationDate);
                $data['creation_date'] = $creationDate->toDateString();
                $data['domain_age_days'] = $creationDate->diffInDays(now());
                $data['is_new_domain'] = $data['domain_age_days'] < 30;
            }

            $data['is_privacy_protected'] = $this->detectPrivacyProtection($info);
        } catch (\Exception $e) {
            Log::debug("WHOIS lookup failed for {$domain}: " . $e->getMessage());
        }

        return $data;
    }

    /**
     * Lookup DNS information for a domain.
     */
    public function lookupDns(string $domain): array
    {
        $data = [
            'hosting_provider' => null,
            'server_country' => null,
            'is_offshore_hosted' => false,
        ];

        try {
            $records = dns_get_record($domain, DNS_A);

            if (empty($records)) {
                return $data;
            }

            $ip = $records[0]['ip'] ?? null;

            if ($ip) {
                $hostInfo = $this->lookupIpInfo($ip);
                $data['hosting_provider'] = $hostInfo['provider'] ?? null;
                $data['server_country'] = $hostInfo['country'] ?? null;
                $data['is_offshore_hosted'] = !in_array(
                    $data['server_country'],
                    self::US_EU_COUNTRIES
                );
            }
        } catch (\Exception $e) {
            Log::debug("DNS lookup failed for {$domain}: " . $e->getMessage());
        }

        return $data;
    }

    /**
     * Calculate the domain risk score (0-100).
     */
    public function calculateRiskScore(array $data): int
    {
        $score = 0;

        if (!empty($data['is_new_domain'])) {
            $score += self::RISK_WEIGHTS['new_domain'];
        }

        if (!empty($data['is_privacy_protected'])) {
            $score += self::RISK_WEIGHTS['privacy_protected'];
        }

        if (!empty($data['is_offshore_hosted'])) {
            $score += self::RISK_WEIGHTS['offshore_hosted'];
        }

        return min(100, $score);
    }

    /**
     * Detect risk flags based on domain data.
     */
    protected function detectRiskFlags(array $data): array
    {
        $flags = [];

        if (!empty($data['is_new_domain'])) {
            $flags[] = 'new_domain';
        }

        if (!empty($data['is_privacy_protected'])) {
            $flags[] = 'privacy_protected';
        }

        if (!empty($data['is_offshore_hosted'])) {
            $flags[] = 'offshore_hosted';
        }

        return $flags;
    }

    /**
     * Detect if WHOIS is privacy protected.
     */
    protected function detectPrivacyProtection($info): bool
    {
        $privacyIndicators = [
            'privacy', 'redacted', 'whoisguard', 'domains by proxy',
            'contact privacy', 'withheld', 'not disclosed',
            'data protected', 'private registration',
        ];

        $textToCheck = strtolower(implode(' ', [
            $info->owner ?? '',
            $info->registrar ?? '',
        ]));

        foreach ($privacyIndicators as $indicator) {
            if (str_contains($textToCheck, $indicator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Normalize a domain name (remove protocol, www, path).
     */
    protected function normalizeDomain(string $domain): ?string
    {
        $domain = strtolower(trim($domain));

        if (str_starts_with($domain, 'http://') || str_starts_with($domain, 'https://')) {
            $parsed = parse_url($domain);
            $domain = $parsed['host'] ?? '';
        }

        $domain = preg_replace('/^www\./', '', $domain);

        if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z]{2,})+$/', $domain)) {
            return null;
        }

        return $domain;
    }

    /**
     * Lookup IP information using ip-api.com (free tier: 45 req/min).
     */
    protected function lookupIpInfo(string $ip): array
    {
        try {
            $response = file_get_contents("http://ip-api.com/json/{$ip}?fields=country,countryCode,isp,org");
            $data = json_decode($response, true);

            if (!$data || ($data['status'] ?? '') === 'fail') {
                return [];
            }

            return [
                'country' => $data['countryCode'] ?? null,
                'provider' => $data['isp'] ?? $data['org'] ?? null,
            ];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get or create domain intel, refreshing if stale.
     */
    public function getOrEnrich(string $domain): ?DomainIntel
    {
        $domain = $this->normalizeDomain($domain);

        if (!$domain) {
            return null;
        }

        $intel = DomainIntel::where('domain', $domain)->first();

        if (!$intel || $intel->isStale()) {
            return $this->enrichDomain($domain);
        }

        return $intel;
    }
}
