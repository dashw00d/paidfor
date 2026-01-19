<?php

namespace App\Filament\Resources\Videos\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('author_name')
                    ->label('Author')
                    ->searchable(),
                TextColumn::make('text')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('like_count')
                    ->label('Likes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reply_count')
                    ->label('Replies')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('contains_scam_warning')
                    ->label('Scam Warning')
                    ->boolean(),
                IconColumn::make('contains_sponsor_mention')
                    ->label('Sponsor Mention')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('like_count', 'desc');
    }
}
