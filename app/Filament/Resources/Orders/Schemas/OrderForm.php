<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // LEFT COLUMN (2/3 width on desktop, full width on mobile)
                Group::make()
                    ->columnSpan(['default' => 1, 'lg' => 2])
                    ->schema([
                        Section::make('Ordered Items')
                            ->description('Line items locked at checkout price and stock quantity.')
                            ->schema([
                                Repeater::make('items')
                                    ->relationship()
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->columns(['default' => 1, 'md' => 3])
                                    ->schema([
                                        Select::make('product_variant_id')
                                            ->label('Product Variant (SKU)')
                                            ->relationship('variant', 'sku')
                                            ->disabled()
                                            ->dehydrated(false),
                                        TextInput::make('unit_price')
                                            ->label('Unit Price')
                                            ->prefix('$')
                                            ->disabled()
                                            ->dehydrated(false),
                                        TextInput::make('quantity')
                                            ->label('Quantity')
                                            ->disabled()
                                            ->dehydrated(false),
                                    ]),
                            ]),

                        Section::make('Shipping & Delivery Details')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('contact_phone')
                                    ->label('Recipient Phone')
                                    ->prefixIcon('heroicon-m-phone')
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('created_at')
                                    ->label('Order Placed At')
                                    ->prefixIcon('heroicon-m-calendar')
                                    ->disabled()
                                    ->dehydrated(false),
                                Textarea::make('shipping_address')
                                    ->label('Delivery Address')
                                    ->rows(2)
                                    ->columnSpanFull()
                                    ->disabled()
                                    ->dehydrated(false),
                                Textarea::make('notes')
                                    ->label('Customer Delivery Notes')
                                    ->placeholder('No special delivery notes')
                                    ->rows(2)
                                    ->columnSpanFull()
                                    ->disabled()
                                    ->dehydrated(false),
                            ]),
                    ]),

                // RIGHT COLUMN (1/3 width on desktop, stacks below on mobile)
                Group::make()
                    ->columnSpan(['default' => 1, 'lg' => 1])
                    ->schema([
                        Section::make('Order Fulfillment')
                            ->schema([
                                TextInput::make('order_number')
                                    ->label('Order Reference')
                                    ->disabled()
                                    ->dehydrated(false),
                                Select::make('status')
                                    ->label('Fulfillment Status')
                                    ->options([
                                        'pending'    => 'Pending Payment',
                                        'paid'       => 'Paid',
                                        'processing' => 'Processing / Packing',
                                        'shipped'    => 'Shipped / Out for Delivery',
                                        'completed'  => 'Completed / Delivered',
                                        'cancelled'  => 'Cancelled',
                                    ])
                                    ->required()
                                    ->native(false)
                                    ->helperText('Updating status notifies the system and updates order tracking.'),
                                TextInput::make('total_amount')
                                    ->label('Total Amount')
                                    ->prefix('$')
                                    ->disabled()
                                    ->dehydrated(false),
                            ]),

                        Section::make('Payment Summary')
                            ->relationship('payment')
                            ->schema([
                                TextInput::make('provider')
                                    ->label('Gateway')
                                    ->placeholder('Not initiated yet')
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('transaction_id')
                                    ->label('Transaction ID')
                                    ->placeholder('—')
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('status')
                                    ->label('Payment Status')
                                    ->placeholder('Unpaid')
                                    ->disabled()
                                    ->dehydrated(false),
                            ]),
                    ]),
            ]);
    }
}
