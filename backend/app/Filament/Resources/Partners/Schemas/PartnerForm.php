<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * A Partner's name, handle and revenue share. The share is a percentage to
 * the hundredth, stored as a decimal, never a float.
 */
final class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('The Partner')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Hogwarts After Dark'),
                        TextInput::make('handle')
                            ->maxLength(255)
                            ->placeholder('@hogwartsafterdark')
                            ->helperText('Where fans find the page, such as its TikTok or Instagram handle.'),
                        TextInput::make('revenue_share_percent')
                            ->label('Revenue share')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->rule('decimal:0,2')
                            ->suffix('%')
                            ->helperText('The Partner’s share of the Plus revenue its Series earn, from 0% to 100%.'),
                    ]),
            ]);
    }
}
