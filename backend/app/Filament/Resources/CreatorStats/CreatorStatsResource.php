<?php

namespace App\Filament\Resources\CreatorStats;

use App\Filament\Resources\CreatorStats\Pages\ManageCreatorStats;
use App\Models\CreatorStats;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CreatorStatsResource extends Resource
{
    protected static ?string $model = CreatorStats::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('creator_id')
                    ->relationship('creator', 'name')
                    ->required(),
                TextInput::make('total_sponsorships')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_videos')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('unique_brands')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sellout_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sponsor_saturation')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_views')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_exposure_seconds')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('estimated_earnings')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('avg_script_similarity')
                    ->numeric(),
                TextInput::make('forensic_rating')
                    ->numeric(),
                TextInput::make('undisclosed_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('disclosure_rate')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('scam_brand_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('deleted_video_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('top_sponsors')
                    ->columnSpanFull(),
                Textarea::make('category_breakdown')
                    ->columnSpanFull(),
                Textarea::make('monthly_trend')
                    ->columnSpanFull(),
                DateTimePicker::make('calculated_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('creator.name')
                    ->searchable(),
                TextColumn::make('total_sponsorships')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_videos')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unique_brands')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('sellout_score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('sponsor_saturation')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_views')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_exposure_seconds')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('estimated_earnings')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('avg_script_similarity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('forensic_rating')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('undisclosed_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('disclosure_rate')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('scam_brand_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('deleted_video_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('calculated_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCreatorStats::route('/'),
        ];
    }
}
