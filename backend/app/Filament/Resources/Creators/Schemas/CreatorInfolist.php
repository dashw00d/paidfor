<?php

namespace App\Filament\Resources\Creators\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CreatorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Creator Details')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Overview')
                            ->icon(Heroicon::MiniInformationCircle)
                            ->schema([
                                Section::make('Identity')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('name'),
                                        TextEntry::make('slug'),
                                        TextEntry::make('channel_id')
                                            ->label('Channel ID')
                                            ->copyable(),
                                        TextEntry::make('created_at')
                                            ->dateTime(),
                                        TextEntry::make('updated_at')
                                            ->dateTime(),
                                    ]),
                            ]),
                        Tab::make('Stats')
                            ->icon(Heroicon::MiniChartBar)
                            ->schema([
                                Section::make('Overview')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('stats.total_sponsorships')
                                            ->label('Total Sponsorships')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.total_videos')
                                            ->label('Videos')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.unique_brands')
                                            ->label('Unique Brands')
                                            ->numeric()
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Engagement')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('stats.total_views')
                                            ->label('Total Views')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.total_exposure_seconds')
                                            ->label('Exposure (seconds)')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.estimated_earnings')
                                            ->label('Estimated Earnings')
                                            ->money('USD')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Sellout Metrics')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('stats.sellout_score')
                                            ->label('Sellout Score')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (float) $state >= 50 => 'danger',
                                                (float) $state >= 20 => 'warning',
                                                default => 'success',
                                            })
                                            ->placeholder('-'),
                                        TextEntry::make('stats.sponsor_saturation')
                                            ->label('Sponsor Saturation')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Content Analysis')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('stats.avg_script_similarity')
                                            ->label('Avg Script Similarity')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('stats.forensic_rating')
                                            ->label('Authenticity Rating')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state >= 70 => 'success',
                                                (int) $state >= 40 => 'warning',
                                                default => 'danger',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Compliance')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('stats.disclosure_rate')
                                            ->label('Disclosure Rate')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (float) $state >= 90 => 'success',
                                                (float) $state >= 70 => 'info',
                                                (float) $state >= 50 => 'warning',
                                                default => 'danger',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('stats.undisclosed_count')
                                            ->label('Undisclosed')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.scam_brand_count')
                                            ->label('Scam Brands')
                                            ->numeric()
                                            ->color(fn ($state): string => $state > 0 ? 'danger' : 'success')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Content Removal')
                                    ->columns(1)
                                    ->schema([
                                        TextEntry::make('stats.deleted_video_count')
                                            ->label('Deleted Videos')
                                            ->numeric()
                                            ->placeholder('-'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
