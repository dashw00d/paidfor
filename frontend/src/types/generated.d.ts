declare namespace App.Data {
export type AffiliateLinkData = {
id: number;
video_id: string;
brand_id: number | null;
brand_name: string | null;
url: string;
domain: string;
path: string | null;
discount_code: string | null;
utm_source: string | null;
utm_campaign: string | null;
};
export type BrandData = {
id: number;
name: string;
slug: string;
shill_score: number;
total_sponsorships: number;
monthly_history: Array<any>;
fingerprints: Array<any> | null;
};
export type BrandStatsData = {
brand_id: number;
brand_name: string;
brand_slug: string;
total_sponsorships: number;
total_videos: number;
total_creators: number;
total_views: number;
total_exposure_seconds: number;
avg_segment_duration: number;
estimated_spend: string;
estimated_cpm: string;
avg_script_similarity: number | null;
high_similarity_count: number;
low_similarity_count: number;
undisclosed_count: number;
undisclosed_ratio: string;
scam_warning_count: number;
category_breakdown: Array<any> | null;
monthly_trend: Array<any> | null;
deleted_video_count: number;
calculated_at: string | null;
};
export type CreatorData = {
id: number;
channel_id: string;
name: string;
slug: string;
sponsorship_count: number;
};
export type SponsorshipData = {
id: number;
uuid: string | null;
video_id: string;
video_title: string | null;
start_time: number;
end_time: number;
votes: number;
sb_category: string | null;
transcript_segment: string | null;
script_similarity_score: number | null;
brand_id: number | null;
brand_name: string | null;
brand_slug: string | null;
creator_id: number | null;
creator_name: string | null;
creator_slug: string | null;
is_undisclosed: boolean;
};
export type VideoCommentData = {
id: number;
video_id: string;
comment_id: string;
author_name: string;
author_channel_id: string | null;
text: string;
like_count: number;
reply_count: number;
published_at: string | null;
contains_scam_warning: boolean;
contains_sponsor_mention: boolean;
};
export type VideoData = {
id: string;
title: string | null;
upload_date: string | null;
creator_name: string | null;
sponsorship_count: number;
view_count: number | null;
like_count: number | null;
duration_seconds: number | null;
category: string | null;
tags: Array<any> | null;
is_official_paid_promotion: boolean;
status: string;
};
}
