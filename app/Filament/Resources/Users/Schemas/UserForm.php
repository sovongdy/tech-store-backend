<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // LEFT COLUMN (2/3 width): Account Info & Direct Extra Permissions
                Group::make()
                    ->columnSpan(['default' => 1, 'lg' => 2])
                    ->schema([
                        Section::make('User Account')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Full Name')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('email')
                                    ->label('Email Address')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),

                                TextInput::make('password')
                                    ->label('Password')
                                    ->password()
                                    ->revealable()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                                    ->minLength(8)
                                    ->helperText('Leave blank while editing to keep the current password.')
                                    ->columnSpanFull(),

                                Hidden::make('role')
                                    ->default('customer'),
                            ]),

                        Section::make('Direct Extra Permissions (Optional)')
                            ->description('Tick extra permissions for this specific user beyond their assigned roles.')
                            ->collapsed()
                            ->schema([
                                CheckboxList::make('permissions')
                                    ->label('')
                                    ->relationship('permissions', 'name')
                                    ->getOptionLabelFromRecordUsing(fn ($record): string => Str::headline($record->name))
                                    ->searchable()
                                    ->bulkToggleable()
                                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                                    ->gridDirection('row'),
                            ]),
                    ]),

                // RIGHT COLUMN (1/3 width): Tick / Un-tick Roles
                Group::make()
                    ->columnSpan(['default' => 1, 'lg' => 1])
                    ->schema([
                        Section::make('Assign Roles')
                            ->description('Tick or un-tick roles for this user.')
                            ->schema([
                                CheckboxList::make('roles')
                                    ->label('')
                                    ->relationship('roles', 'name')
                                    ->bulkToggleable()
                                    ->columns(1),
                            ]),
                    ]),
            ]);
    }
}
