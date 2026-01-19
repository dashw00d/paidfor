<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BrandInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Brand Details')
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
                                        TextEntry::make('shill_score')
                                            ->label('Risk Score')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%'),
                                        TextEntry::make('total_sponsorships')
                                            ->numeric(),
                                        TextEntry::make('created_at')
                                            ->dateTime(),
                                        TextEntry::make('updated_at')
                                            ->dateTime(),
                                    ]),
                                Section::make('Fingerprints')
                                    ->schema([
                                        TextEntry::make('fingerprints')
                                            ->label(false)
                                            ->listWithLineBreaks()
                                            ->bulleted()
                                            ->placeholder('No fingerprints configured'),
                                    ]),
                            ]),
                        Tab::make('Stats')
                            ->icon(Heroicon::MiniChartBar)
                            ->schema([
                                Section::make('Reach & Engagement')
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
                                        TextEntry::make('stats.total_creators')
                                            ->label('Creators')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.total_views')
                                            ->label('Total Views')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.total_exposure_seconds')
                                            ->label('Exposure (seconds)')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.avg_segment_duration')
                                            ->label('Avg Segment Duration')
                                            ->numeric()
                                            ->suffix(' sec')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Financials')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('stats.estimated_spend')
                                            ->label('Estimated Spend')
                                            ->money('USD')
                                            ->placeholder('-'),
                                        TextEntry::make('stats.estimated_cpm')
                                            ->label('Estimated CPM')
                                            ->money('USD')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Script Analysis')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('stats.avg_script_similarity')
                                            ->label('Avg Script Similarity')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('stats.high_similarity_count')
                                            ->label('High Similarity')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.low_similarity_count')
                                            ->label('Low Similarity')
                                            ->numeric()
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Compliance')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('stats.undisclosed_count')
                                            ->label('Undisclosed')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('stats.undisclosed_ratio')
                                            ->label('Undisclosed Ratio')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('stats.scam_warning_count')
                                            ->label('Scam Warnings')
                                            ->numeric()
                                            ->color(fn ($state): string => $state > 0 ? 'danger' : 'success')
                                            ->placeholder('-'),
                                    ]),
                            ]),
                        Tab::make('Forensics')
                            ->icon(Heroicon::MiniMagnifyingGlass)
                            ->schema([
                                Section::make('Risk Assessment')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('forensics.overall_forensic_risk')
                                            ->label('Overall Forensic Risk')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.dossier_completeness')
                                            ->label('Dossier Completeness')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Network Analysis')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('forensics.ecosystem_risk_score')
                                            ->label('Ecosystem Risk')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.risky_cosponsor_count')
                                            ->label('Risky Co-sponsors')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.total_cosponsor_count')
                                            ->label('Total Co-sponsors')
                                            ->numeric()
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Discount Forensics')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('forensics.discount_aggressiveness_score')
                                            ->label('Discount Aggressiveness')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.fomo_keyword_count')
                                            ->label('FOMO Keywords')
                                            ->numeric()
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.avg_discount_percentage')
                                            ->label('Avg Discount')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.max_discount_percentage')
                                            ->label('Max Discount')
                                            ->numeric()
                                            ->suffix('%')
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Domain Risk')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('forensics.avg_domain_risk_score')
                                            ->label('Avg Domain Risk')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('forensics.high_risk_domain_count')
                                            ->label('High Risk Domains')
                                            ->numeric()
                                            ->color(fn ($state): string => $state > 0 ? 'danger' : 'success')
                                            ->placeholder('-'),
                                    ]),
                            ]),
                        Tab::make('Website Intel')
                            ->icon(Heroicon::MiniGlobeAlt)
                            ->schema([
                                Section::make('Website Analysis')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('websiteIntel.homepage_url')
                                            ->label('Homepage URL')
                                            ->url(fn ($state) => $state)
                                            ->openUrlInNewTab()
                                            ->placeholder('-'),
                                        TextEntry::make('websiteIntel.platform_detected')
                                            ->label('Platform')
                                            ->placeholder('-'),
                                        TextEntry::make('websiteIntel.website_risk_score')
                                            ->label('Website Risk Score')
                                            ->badge()
                                            ->color(fn ($state): string => match (true) {
                                                $state === null => 'gray',
                                                (int) $state > 70 => 'danger',
                                                (int) $state > 40 => 'warning',
                                                default => 'success',
                                            })
                                            ->suffix('%')
                                            ->placeholder('-'),
                                        TextEntry::make('websiteIntel.last_scraped_at')
                                            ->label('Last Scraped')
                                            ->dateTime()
                                            ->placeholder('-'),
                                    ]),
                                Section::make('Red Flags')
                                    ->columns(2)
                                    ->schema([
                                        IconEntry::make('websiteIntel.is_dropshipper')
                                            ->label('Dropshipper Detected')
                                            ->boolean()
                                            ->trueColor('danger')
                                            ->falseColor('success'),
                                        IconEntry::make('websiteIntel.has_broken_social_links')
                                            ->label('Broken Social Links')
                                            ->boolean()
                                            ->trueColor('danger')
                                            ->falseColor('success'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
