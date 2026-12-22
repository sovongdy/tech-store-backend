<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('thumbnail')
                    ->collection('products')
                    ->size(48)
                    ->circular(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn($record) => $record->brand?->name . ' • ' . $record->category?->name),
                TextColumn::make('base_price')
                    ->label('Price')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('variants_sum_stock_quantity')
                    ->sum('variants', 'stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn($state) => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 5 => 'warning',
                        default     => 'success',
                    }),
                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('brand')->relationship('brand', 'name'),
                SelectFilter::make('category')->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Published Status'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Delete Product')
                    ->modalDescription('Are you sure you want to permanently delete this product and all its variants? This cannot be undone.')
                    ->modalSubmitActionLabel('Yes, delete product')
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Product deleted')
                            ->body('The product has been permanently removed from the catalog.')
                    ),
            ])
            ->toolbarActions(
                [
                    BulkActionGroup::make(
                        [
                            DeleteBulkAction::make()
                                ->requiresConfirmation()
                                ->modalHeading('Delete Selected Products')
                                ->modalDescription('Are you sure you want to delete all selected products?')
                                ->successNotificationTitle('Selected products deleted'),
                        ]
                    ),
                ],
            );
    }
}
