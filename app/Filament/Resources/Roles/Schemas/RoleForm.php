<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Role Details')
                    ->description('Define a role name and tick the permissions it should grant.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Role Name')
                            ->placeholder('e.g. Store Manager, Support Staff')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        Hidden::make('guard_name')
                            ->default('web'),
                    ]),

                Section::make('Assign Permissions (Tick / Un-tick)')
                    ->description('Use Select All to toggle every permission at once, or tick individual capabilities.')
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
            ]);
    }
}
