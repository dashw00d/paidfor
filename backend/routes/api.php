<?php

use App\Data\AffiliateLinkData;
use App\Data\BrandData;
use App\Data\BrandForensicsData;
use App\Data\BrandStatsData;
use App\Data\BrandWebsiteIntelData;
use App\Data\CosponsorData;
use App\Data\CreatorData;
use App\Data\CreatorStatsData;
use App\Data\DomainIntelData;
use App\Data\SponsorshipData;
use App\Data\VideoCommentData;
use App\Data\VideoData;
use App\Jobs\CalculateBrandForensicsJob;
use App\Jobs\CalculateCreatorStatsJob;
use App\Models\CreatorStats;
use App\Models\AffiliateLink;
use App\Models\Brand;
use App\Models\BrandForensics;
use App\Models\BrandStats;
use App\Models\Creator;
use App\Models\DomainIntel;
use App\Models\Sponsorship;
use App\Models\Video;
use App\Models\VideoComment;
use App\Services\NetworkAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Stats - Dashboard totals with forensic metrics
Route::get('/stats', function () {
    $totalSponsorships = Sponsorship::count();
    $undisclosedCount = Sponsorship::whereHas('video', fn($q) => $q->where('is_official_paid_promotion', false))
        ->count();

    return [
        'total_brands' => Brand::count(),
        'total_creators' => Creator::count(),
        'total_videos' => Video::count(),
        'total_sponsorships' => $totalSponsorships,
        'classified_sponsorships' => Sponsorship::whereNotNull('brand_id')->count(),
        'undisclosed_sponsorships' => $undisclosedCount,
        'undisclosed_ratio' => $totalSponsorships > 0 ? round($undisclosedCount / $totalSponsorships * 100, 1) : 0,
        'videos_scraped' => Video::whereNotNull('scraped_at')->count(),
        'videos_deleted' => Video::where('status', 'deleted')->count(),
        'scam_warnings_in_comments' => VideoComment::where('contains_scam_warning', true)->count(),
    ];
});

// Helper function to map sponsorship to data
if (!function_exists('mapSponsorshipToData')) {
function mapSponsorshipToData(Sponsorship $s, ?Brand $brand = null, ?Creator $creator = null): SponsorshipData {
    return new SponsorshipData(
        id: $s->id,
        uuid: $s->uuid,
        video_id: $s->video_id,
        video_title: $s->video?->title,
        start_time: (float) $s->start_time,
        end_time: (float) $s->end_time,
        votes: $s->votes,
        sb_category: $s->sb_category,
        transcript_segment: $s->transcript_segment,
        script_similarity_score: $s->script_similarity_score,
        brand_id: $s->brand_id,
        brand_name: $brand?->name ?? $s->brand?->name,
        brand_slug: $brand?->slug ?? $s->brand?->slug,
        creator_id: $s->creator_id,
        creator_name: $creator?->name ?? $s->creator?->name,
        creator_slug: $creator?->slug ?? $s->creator?->slug,
        is_undisclosed: $s->isUndisclosed(),
    );
}}

// Brands
Route::get('/brands', function () {
    return Brand::orderByDesc('total_sponsorships')
        ->get()
        ->map(fn ($brand) => BrandData::from($brand));
});

Route::get('/brands/{slug}', function (string $slug) {
    $brand = Brand::where('slug', $slug)->firstOrFail();
    return BrandData::from($brand);
});

Route::get('/brands/{slug}/sponsorships', function (string $slug) {
    $brand = Brand::where('slug', $slug)->firstOrFail();

    return $brand->sponsorships()
        ->with(['video', 'creator'])
        ->orderByDesc('votes')
        ->limit(100)
        ->get()
        ->map(fn ($s) => mapSponsorshipToData($s, $brand));
});

Route::get('/brands/{slug}/stats', function (string $slug) {
    $brand = Brand::where('slug', $slug)->with('stats')->firstOrFail();

    if (!$brand->stats) {
        return response()->json(['error' => 'Stats not calculated yet'], 404);
    }

    $stats = $brand->stats;

    return new BrandStatsData(
        brand_id: $brand->id,
        brand_name: $brand->name,
        brand_slug: $brand->slug,
        total_sponsorships: $stats->total_sponsorships,
        total_videos: $stats->total_videos,
        total_creators: $stats->total_creators,
        total_views: $stats->total_views,
        total_exposure_seconds: $stats->total_exposure_seconds,
        avg_segment_duration: $stats->avg_segment_duration,
        estimated_spend: number_format($stats->estimated_spend, 2),
        estimated_cpm: number_format($stats->estimated_cpm, 2),
        avg_script_similarity: $stats->avg_script_similarity,
        high_similarity_count: $stats->high_similarity_count,
        low_similarity_count: $stats->low_similarity_count,
        undisclosed_count: $stats->undisclosed_count,
        undisclosed_ratio: number_format($stats->undisclosed_ratio, 2),
        scam_warning_count: $stats->scam_warning_count,
        category_breakdown: $stats->category_breakdown,
        monthly_trend: $stats->monthly_trend,
        deleted_video_count: $stats->deleted_video_count,
        calculated_at: $stats->calculated_at?->toIso8601String(),
    );
});

// Brand leaderboard with stats
Route::get('/brands/leaderboard', function () {
    return Brand::whereHas('stats')
        ->with('stats')
        ->orderByDesc(BrandStats::select('total_views')->whereColumn('brand_id', 'brands.id'))
        ->limit(50)
        ->get()
        ->map(fn ($brand) => [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'total_sponsorships' => $brand->stats->total_sponsorships,
            'total_views' => $brand->stats->total_views,
            'estimated_spend' => $brand->stats->formattedSpend(),
            'undisclosed_ratio' => $brand->stats->undisclosed_ratio,
            'avg_script_similarity' => $brand->stats->avg_script_similarity,
        ]);
});

// Creators
Route::get('/creators', function () {
    return Creator::withCount('sponsorships')
        ->orderByDesc('sponsorships_count')
        ->limit(100)
        ->get()
        ->map(fn ($c) => new CreatorData(
            id: $c->id,
            channel_id: $c->channel_id,
            name: $c->name,
            slug: $c->slug,
            sponsorship_count: $c->sponsorships_count,
        ));
});

// Creator leaderboard by metric (must be before {slug} route)
Route::get('/creators/leaderboard/{metric}', function (string $metric) {
    $validMetrics = ['sellout_score', 'disclosure_rate', 'forensic_rating', 'total_sponsorships', 'estimated_earnings'];

    if (!in_array($metric, $validMetrics)) {
        return response()->json(['error' => 'Invalid metric. Valid metrics: ' . implode(', ', $validMetrics)], 400);
    }

    return Creator::whereHas('stats')
        ->with('stats')
        ->join('creator_stats', 'creators.id', '=', 'creator_stats.creator_id')
        ->orderBy("creator_stats.{$metric}", 'desc')
        ->select('creators.*')
        ->limit(50)
        ->get()
        ->map(fn ($creator) => [
            'id' => $creator->id,
            'name' => $creator->name,
            'slug' => $creator->slug,
            'channel_id' => $creator->channel_id,
            $metric => $creator->stats->{$metric},
            'total_sponsorships' => $creator->stats->total_sponsorships,
            'unique_brands' => $creator->stats->unique_brands,
            'formatted_earnings' => $creator->stats->formattedEarnings(),
        ]);
})->where('metric', '[a-z_]+');

Route::get('/creators/{slug}', function (string $slug) {
    $creator = Creator::withCount('sponsorships')
        ->where('slug', $slug)
        ->firstOrFail();

    return new CreatorData(
        id: $creator->id,
        channel_id: $creator->channel_id,
        name: $creator->name,
        slug: $creator->slug,
        sponsorship_count: $creator->sponsorships_count,
    );
});

Route::get('/creators/{slug}/sponsorships', function (string $slug) {
    $creator = Creator::where('slug', $slug)->firstOrFail();

    return $creator->sponsorships()
        ->with(['video', 'brand'])
        ->orderByDesc('votes')
        ->limit(100)
        ->get()
        ->map(fn ($s) => mapSponsorshipToData($s, null, $creator));
});

Route::get('/creators/{slug}/stats', function (string $slug) {
    $creator = Creator::where('slug', $slug)->with('stats')->firstOrFail();

    if (!$creator->stats) {
        // Dispatch job to calculate stats and return 202
        CalculateCreatorStatsJob::dispatch($creator->id);
        return response()->json([
            'status' => 'pending',
            'message' => 'Creator stats calculation in progress',
        ], 202);
    }

    $stats = $creator->stats;

    return new CreatorStatsData(
        creator_id: $creator->id,
        creator_name: $creator->name,
        creator_slug: $creator->slug,
        channel_id: $creator->channel_id,
        total_sponsorships: $stats->total_sponsorships,
        total_videos: $stats->total_videos,
        unique_brands: $stats->unique_brands,
        sellout_score: number_format($stats->sellout_score, 2),
        sellout_level: $stats->selloutLevel(),
        sponsor_saturation: number_format($stats->sponsor_saturation, 2),
        total_views: $stats->total_views,
        formatted_views: $stats->formattedViews(),
        total_exposure_seconds: $stats->total_exposure_seconds,
        formatted_exposure: $stats->formattedExposure(),
        estimated_earnings: number_format($stats->estimated_earnings, 2),
        formatted_earnings: $stats->formattedEarnings(),
        avg_script_similarity: $stats->avg_script_similarity,
        forensic_rating: $stats->forensic_rating,
        authenticity_level: $stats->authenticityLevel(),
        undisclosed_count: $stats->undisclosed_count,
        disclosure_rate: number_format($stats->disclosure_rate, 2),
        compliance_level: $stats->complianceLevel(),
        scam_brand_count: $stats->scam_brand_count,
        deleted_video_count: $stats->deleted_video_count,
        top_sponsors: $stats->top_sponsors,
        category_breakdown: $stats->category_breakdown,
        monthly_trend: $stats->monthly_trend,
        calculated_at: $stats->calculated_at?->toIso8601String(),
    );
});

// Videos
Route::get('/videos/{id}', function (string $id) {
    $video = Video::withCount('sponsorships')
        ->with('creator')
        ->findOrFail($id);

    return new VideoData(
        id: $video->id,
        title: $video->title,
        upload_date: $video->upload_date?->toDateString(),
        creator_name: $video->creator?->name,
        sponsorship_count: $video->sponsorships_count,
        view_count: $video->view_count,
        like_count: $video->like_count,
        duration_seconds: $video->duration_seconds,
        category: $video->category,
        tags: $video->tags,
        is_official_paid_promotion: $video->is_official_paid_promotion,
        status: $video->status,
    );
});

Route::get('/videos/{id}/comments', function (string $id) {
    $video = Video::findOrFail($id);

    return $video->comments()
        ->orderByDesc('like_count')
        ->limit(10)
        ->get()
        ->map(fn ($c) => new VideoCommentData(
            id: $c->id,
            video_id: $c->video_id,
            comment_id: $c->comment_id,
            author_name: $c->author_name,
            author_channel_id: $c->author_channel_id,
            text: $c->text,
            like_count: $c->like_count,
            reply_count: $c->reply_count,
            published_at: $c->published_at?->toIso8601String(),
            contains_scam_warning: $c->contains_scam_warning,
            contains_sponsor_mention: $c->contains_sponsor_mention,
        ));
});

Route::get('/videos/{id}/affiliate-links', function (string $id) {
    $video = Video::findOrFail($id);

    return $video->affiliateLinks()
        ->with('brand')
        ->orderBy('link_position_index')
        ->get()
        ->map(fn ($l) => new AffiliateLinkData(
            id: $l->id,
            video_id: $l->video_id,
            brand_id: $l->brand_id,
            brand_name: $l->brand?->name,
            raw_text: $l->raw_text,
            url: $l->url,
            domain: $l->domain,
            path: $l->path,
            discount_code: $l->discount_code,
            discount_info: $l->discount_info,
            utm_source: $l->utm_source,
            utm_campaign: $l->utm_campaign,
            is_hidden_redirect: $l->is_hidden_redirect,
            resolved_domain: $l->resolved_domain,
            link_position_index: $l->link_position_index,
            formatted_discount: $l->formattedDiscount(),
            is_high_priority: $l->isHighPriority(),
        ));
});

// Forensic endpoints
Route::get('/forensics/undisclosed', function () {
    // Get sponsorships where video exists but is_official_paid_promotion is false
    return Sponsorship::whereHas('video', fn($q) => $q->where('is_official_paid_promotion', false)->where('status', 'available'))
        ->with(['video', 'brand', 'creator'])
        ->whereNotNull('brand_id')
        ->orderByDesc('votes')
        ->limit(100)
        ->get()
        ->map(fn ($s) => mapSponsorshipToData($s));
});

Route::get('/forensics/scam-warnings', function () {
    // Get videos with comments containing scam warnings
    return VideoComment::where('contains_scam_warning', true)
        ->with('video')
        ->orderByDesc('like_count')
        ->limit(50)
        ->get()
        ->map(fn ($c) => new VideoCommentData(
            id: $c->id,
            video_id: $c->video_id,
            comment_id: $c->comment_id,
            author_name: $c->author_name,
            author_channel_id: $c->author_channel_id,
            text: $c->text,
            like_count: $c->like_count,
            reply_count: $c->reply_count,
            published_at: $c->published_at?->toIso8601String(),
            contains_scam_warning: $c->contains_scam_warning,
            contains_sponsor_mention: $c->contains_sponsor_mention,
        ));
});

Route::get('/forensics/deleted-videos', function () {
    // Get sponsorships for deleted videos (evidence of hidden ads)
    return Sponsorship::whereHas('video', fn($q) => $q->where('status', 'deleted'))
        ->with(['video', 'brand', 'creator'])
        ->orderByDesc('votes')
        ->limit(100)
        ->get()
        ->map(fn ($s) => mapSponsorshipToData($s));
});

// Brand Forensics endpoints
Route::get('/brands/{slug}/forensics', function (string $slug) {
    $brand = Brand::where('slug', $slug)
        ->with(['forensics', 'websiteIntel'])
        ->firstOrFail();

    $forensics = $brand->forensics;

    if (!$forensics) {
        // Dispatch job to calculate forensics and return 202
        CalculateBrandForensicsJob::dispatch($brand->id);
        return response()->json([
            'status' => 'pending',
            'message' => 'Forensics calculation in progress',
        ], 202);
    }

    $websiteIntel = $brand->websiteIntel ? new BrandWebsiteIntelData(
        brand_id: $brand->websiteIntel->brand_id,
        homepage_url: $brand->websiteIntel->homepage_url,
        platform_detected: $brand->websiteIntel->platform_detected,
        is_dropshipper: $brand->websiteIntel->is_dropshipper,
        has_broken_social_links: $brand->websiteIntel->has_broken_social_links,
        social_links_checked: $brand->websiteIntel->social_links_checked,
        website_risk_score: $brand->websiteIntel->website_risk_score,
        risk_level: $brand->websiteIntel->riskLevel(),
        last_scraped_at: $brand->websiteIntel->last_scraped_at?->toIso8601String(),
    ) : null;

    return new BrandForensicsData(
        brand_id: $brand->id,
        brand_name: $brand->name,
        brand_slug: $brand->slug,
        ecosystem_risk_score: $forensics->ecosystem_risk_score,
        ecosystem_risk_level: $forensics->ecosystemRiskLevel(),
        risky_cosponsor_count: $forensics->risky_cosponsor_count,
        risky_cosponsor_brands: $forensics->risky_cosponsor_brands ?? [],
        total_cosponsor_count: $forensics->total_cosponsor_count,
        avg_discount_percentage: $forensics->avg_discount_percentage ? number_format($forensics->avg_discount_percentage, 1) . '%' : null,
        max_discount_percentage: $forensics->max_discount_percentage ? number_format($forensics->max_discount_percentage, 1) . '%' : null,
        discount_aggressiveness_score: $forensics->discount_aggressiveness_score,
        discount_aggressiveness_level: $forensics->discountAggressivenessLevel(),
        fomo_keyword_count: $forensics->fomo_keyword_count,
        fomo_keywords_found: $forensics->fomo_keywords_found ?? [],
        avg_domain_risk_score: $forensics->avg_domain_risk_score,
        high_risk_domain_count: $forensics->high_risk_domain_count,
        website_intel: $websiteIntel,
        dossier_completeness: $forensics->dossier_completeness,
        overall_forensic_risk: $forensics->overall_forensic_risk,
        overall_risk_level: $forensics->riskLevel(),
        calculated_at: $forensics->calculated_at?->toIso8601String(),
    );
});

Route::get('/brands/{slug}/cosponsors', function (string $slug, NetworkAnalysisService $networkService) {
    $brand = Brand::where('slug', $slug)->firstOrFail();
    $network = $networkService->calculateCoSponsorNetwork($brand);

    return collect($network['cosponsors'])->map(fn ($c) => new CosponsorData(
        id: $c['id'],
        name: $c['name'],
        slug: $c['slug'],
        shill_score: $c['shill_score'] ?? 0,
        forensic_risk: $c['forensic_risk'] ?? null,
        shared_creators: $c['shared_creators'] ?? 0,
        risk_level: ($c['forensic_risk'] ?? 0) >= 70 ? 'high' : (($c['forensic_risk'] ?? 0) >= 40 ? 'medium' : 'low'),
    ));
});

Route::get('/forensics/domain/{domain}', function (string $domain) {
    $intel = DomainIntel::where('domain', $domain)->first();

    if (!$intel) {
        return response()->json(['error' => 'Domain not found'], 404);
    }

    return new DomainIntelData(
        id: $intel->id,
        domain: $intel->domain,
        registrar: $intel->registrar,
        creation_date: $intel->creation_date?->toDateString(),
        domain_age_days: $intel->domain_age_days,
        is_privacy_protected: $intel->is_privacy_protected,
        is_new_domain: $intel->is_new_domain,
        hosting_provider: $intel->hosting_provider,
        server_country: $intel->server_country,
        is_offshore_hosted: $intel->is_offshore_hosted,
        domain_risk_score: $intel->domain_risk_score,
        risk_flags: $intel->risk_flags ?? [],
        risk_level: $intel->riskLevel(),
        formatted_age: $intel->formattedAge(),
        whois_fetched_at: $intel->whois_fetched_at?->toIso8601String(),
    );
});

Route::get('/forensics/risky-brands', function () {
    return BrandForensics::with('brand')
        ->where('overall_forensic_risk', '>=', 40)
        ->orderByDesc('overall_forensic_risk')
        ->limit(50)
        ->get()
        ->map(fn ($f) => [
            'brand_id' => $f->brand_id,
            'brand_name' => $f->brand->name,
            'brand_slug' => $f->brand->slug,
            'overall_forensic_risk' => $f->overall_forensic_risk,
            'risk_level' => $f->riskLevel(),
            'ecosystem_risk_score' => $f->ecosystem_risk_score,
            'discount_aggressiveness_score' => $f->discount_aggressiveness_score,
            'avg_domain_risk_score' => $f->avg_domain_risk_score,
            'dossier_completeness' => $f->dossier_completeness,
        ]);
});

// B2B Intel APIs (requires API key)
Route::prefix('intel')->middleware('api.key')->group(function () {
    Route::get('/brand/{slug}/competitors', [App\Http\Controllers\IntelApiController::class, 'brandCompetitors'])
        ->middleware('api.key:competitor-intel');
    Route::get('/creator/{slug}/safety', [App\Http\Controllers\IntelApiController::class, 'creatorSafety'])
        ->middleware('api.key:brand-safety');
});
