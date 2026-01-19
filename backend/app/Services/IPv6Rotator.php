<?php

namespace App\Services;

class IPv6Rotator
{
    protected string $subnetPrefix;
    protected bool $enabled;

    public function __construct()
    {
        $this->subnetPrefix = config('scraper.ipv6_subnet_prefix', '');
        $this->enabled = config('scraper.ipv6_rotation_enabled', false);
    }

    /**
     * Generate a random IPv6 address from the configured /64 subnet.
     *
     * A /64 subnet provides 18 quintillion possible addresses.
     * We generate 4 random 16-bit blocks to complete the address.
     */
    public function getRandomIp(): ?string
    {
        if (!$this->enabled || empty($this->subnetPrefix)) {
            return null;
        }

        // Generate 4 random hex blocks to complete the /64 address
        $blocks = [];
        for ($i = 0; $i < 4; $i++) {
            $blocks[] = str_pad(dechex(random_int(0, 65535)), 4, '0', STR_PAD_LEFT);
        }

        return $this->subnetPrefix . ':' . implode(':', $blocks);
    }

    /**
     * Check if IPv6 rotation is enabled and properly configured.
     */
    public function isEnabled(): bool
    {
        return $this->enabled && !empty($this->subnetPrefix);
    }

    /**
     * Get the configured subnet prefix for debugging.
     */
    public function getSubnetPrefix(): string
    {
        return $this->subnetPrefix;
    }
}
