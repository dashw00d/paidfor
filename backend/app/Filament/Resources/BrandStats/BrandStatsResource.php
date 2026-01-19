<?php

namespace App\Filament\Resources\BrandStats;

use App\Filament\Resources\BrandStats\Pages\ManageBrandStats;
use App\Models\BrandStats;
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

class BrandStatsResource extends Resource
{
    protected static ?string $model = BrandStats::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->required(),
                TextInput::make('total_sponsorships')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_videos')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_creators')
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
                TextInput::make('avg_segment_duration')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('estimated_spend')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('estimated_cpm')
                    ->required()
                    ->numeric()
                    ->default(25),
                TextInput::make('avg_script_similarity')
                    ->numeric(),
                TextInput::make('high_similarity_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('low_similarity_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('undisclosed_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('undisclosed_ratio')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('scam_warning_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('category_breakdown')
                    ->columnSpanFull(),
                Textarea::make('monthly_trend')
                    ->columnSpanFull(),
                TextInput::make('deleted_video_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('calculated_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('total_sponsorships')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_videos')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_creators')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_views')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_exposure_seconds')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('avg_segment_duration')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('estimated_spend')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('estimated_cpm')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('avg_script_similarity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('high_similarity_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('low_similarity_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('undisclosed_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('undisclosed_ratio')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('scam_warning_count')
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
            'index' => ManageBrandStats::route('/'),
        ];
    }
}
