<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class VideoCommentData extends Data
{
    public function __construct(
        public int $id,
        public string $video_id,
        public string $comment_id,
        public string $author_name,
        public ?string $author_channel_id,
        public string $text,
        public int $like_count,
        public int $reply_count,
        public ?string $published_at,
        public bool $contains_scam_warning,
        public bool $contains_sponsor_mention,
    ) {}
}
