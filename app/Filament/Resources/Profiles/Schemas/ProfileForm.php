<?php

namespace App\Filament\Resources\Profiles\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\AnyOf;

class ProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                RichEditor::make('bio')
                    ->toolbarButtons([
                        ['undo', 'redo'],
                        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                        ['clearFormatting'],
                    ])
                    ->columnSpanFull(),
                Repeater::make('links')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('url')
                            ->label('URL')
                            ->maxLength(255)
                            ->required()
                            // Not ->url(): its rule only accepts addresses with ://, so it rejects mailto: links.
                            ->type('url')
                            ->rule(Rule::anyOf(['url:http,https', 'regex:/^mailto:[^\s@?]+@[^\s@?]+$/i']))
                            ->validationMessages([
                                AnyOf::class => 'Enter a link that starts with https://, http:// or mailto:.',
                            ]),
                    ])
                    ->grid(2)
                    ->columnSpanFull()
                    ->addActionLabel('Add link')
                    ->addActionAlignment(Alignment::Start)
                    ->reorderable()
                    ->cloneable()
                    ->default([]),
            ]);
    }
}
