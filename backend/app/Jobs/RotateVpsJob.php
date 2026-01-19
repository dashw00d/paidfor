<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Nuclear Option: Auto VPS Rotation
 *
 * When max consecutive 429s are reached, this job destroys the current
 * Vultr VPS instance and creates a fresh one with a new /64 IPv6 subnet.
 *
 * This gives us 18 quintillion fresh IPs to rotate through.
 */
class RotateVpsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    public function handle(): void
    {
        $apiKey = config('scraper.vultr_api_key');
        $instanceId = config('scraper.vultr_instance_id');

        if (empty($apiKey) || empty($instanceId)) {
            Log::error('RotateVps: Missing Vultr API key or instance ID', [
                'has_api_key' => !empty($apiKey),
                'has_instance_id' => !empty($instanceId),
            ]);
            Cache::forget('scraper:rotating');
            return;
        }

        $baseUrl = 'https://api.vultr.com/v2';
        $headers = [
            'Authorization' => "Bearer {$apiKey}",
            'Content-Type' => 'application/json',
        ];

        // 1. Destroy current worker
        Log::warning("RotateVps: Destroying instance {$instanceId}");

        $deleteResponse = Http::withHeaders($headers)
            ->timeout(60)
            ->delete("{$baseUrl}/instances/{$instanceId}");

        if (!$deleteResponse->successful() && $deleteResponse->status() !== 404) {
            Log::error('RotateVps: Failed to destroy instance', [
                'status' => $deleteResponse->status(),
                'body' => $deleteResponse->body(),
            ]);
            // Continue anyway - instance might already be gone
        }

        // Wait for destruction
        Log::info('RotateVps: Waiting for instance destruction...');
        sleep(30);

        // 2. Create new worker
        $region = config('scraper.vultr_region', 'ewr');
        $startupScriptId = config('scraper.vultr_startup_script_id');

        $createPayload = [
            'region' => $region,
            'plan' => 'vc2-1c-1gb', // $6/mo plan
            'os_id' => 2284, // Ubuntu 24.04 LTS x64
            'enable_ipv6' => true,
            'label' => 'mercenary-' . now()->timestamp,
            'backups' => 'disabled',
            'ddos_protection' => false,
            'activation_email' => false,
        ];

        if (!empty($startupScriptId)) {
            $createPayload['script_id'] = $startupScriptId;
        }

        Log::info('RotateVps: Creating new instance', ['region' => $region]);

        $createResponse = Http::withHeaders($headers)
            ->timeout(60)
            ->post("{$baseUrl}/instances", $createPayload);

        if (!$createResponse->successful()) {
            Log::error('RotateVps: Failed to create new instance', [
                'status' => $createResponse->status(),
                'body' => $createResponse->body(),
            ]);
            Cache::forget('scraper:rotating');
            return;
        }

        $newInstance = $createResponse->json('instance');

        // 3. Log new instance details
        Log::info('RotateVps: New instance created', [
            'id' => $newInstance['id'] ?? 'unknown',
            'main_ip' => $newInstance['main_ip'] ?? 'pending',
            'v6_network' => $newInstance['v6_network'] ?? 'pending',
        ]);

        // 4. Reset 429 counter
        Cache::forget('scraper:consecutive_429s');

        // 5. Keep rotation flag for a bit longer to allow instance to boot
        Cache::put('scraper:rotating', true, 300); // 5 more minutes

        // 6. Alert admin - they need to:
        //    - Update firewall rules on Mission Control
        //    - Update VULTR_INSTANCE_ID in .env
        //    - Update SCRAPER_IPV6_PREFIX with new subnet
        Log::critical('RotateVps: ACTION REQUIRED - New Vultr instance created', [
            'new_instance_id' => $newInstance['id'] ?? 'unknown',
            'new_main_ip' => $newInstance['main_ip'] ?? 'pending',
            'action_items' => [
                '1. Wait for instance to boot (~2-3 minutes)',
                '2. Get new IPv6 prefix from Vultr dashboard',
                '3. Update VULTR_INSTANCE_ID in .env on Mission Control',
                '4. Update SCRAPER_IPV6_PREFIX in .env on Mercenary',
                '5. Update firewall rules: ufw allow from NEW_IP to any port 6379',
                '6. Deploy code to new Mercenary instance',
                '7. Clear rotation flag: Cache::forget("scraper:rotating")',
            ],
        ]);

        // Optional: Send notification (Slack, Discord, email, etc.)
        // You can add notification logic here
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('RotateVps: Job failed', [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);

        // Clear the rotation flag so scraping can resume
        Cache::forget('scraper:rotating');
    }
}
