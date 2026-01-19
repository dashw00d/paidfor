<?php

namespace App\Filament\Resources\AffiliateLinks;

use App\Filament\Resources\AffiliateLinks\Pages\ManageAffiliateLinks;
use App\Models\AffiliateLink;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AffiliateLinkResource extends Resource
{
    protected static ?string $model = AffiliateLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('video_id')
                    ->relationship('video', 'title')
                    ->required(),
                Select::make('brand_id')
                    ->relationship('brand', 'name'),
                Textarea::make('raw_text')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->url()
                    ->required(),
                TextInput::make('domain')
                    ->required(),
                TextInput::make('path'),
                TextInput::make('discount_code'),
                TextInput::make('discount_info'),
                TextInput::make('utm_source'),
                TextInput::make('utm_campaign'),
                Toggle::make('is_hidden_redirect')
                    ->required(),
                TextInput::make('resolved_domain'),
                TextInput::make('link_position_index')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('video.title')
                    ->searchable(),
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('url')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->url(fn (AffiliateLink $record): string => $record->url, shouldOpenInNewTab: true)
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('domain')
                    ->searchable(),
                TextColumn::make('path')
                    ->searchable(),
                TextColumn::make('discount_code')
                    ->searchable(),
                TextColumn::make('discount_info')
                    ->searchable(),
                TextColumn::make('utm_source')
                    ->searchable(),
                TextColumn::make('utm_campaign')
                    ->searchable(),
                IconColumn::make('is_hidden_redirect')
                    ->boolean(),
                TextColumn::make('resolved_domain')
                    ->searchable(),
                TextColumn::make('link_position_index')
                    ->numeric()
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
            'index' => ManageAffiliateLinks::route('/'),
        ];
    }
}
