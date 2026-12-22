<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components(
                [
                    // LEFT COLUMN (2/3 width on desktop, full width on mobile)
                    Group::make()
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->schema([
                            Tabs::make('Product Details')
                                ->persistTabInQueryString()
                                ->tabs([
                                    Tab::make('General Info')
                                        ->icon('heroicon-m-information-circle')
                                        ->schema([
                                            TextInput::make('name')
                                                ->label('Product Name')
                                                ->placeholder('e.g., MacBook Pro 14-inch M4')
                                                ->required()
                                                ->maxLength(191)
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(fn(Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),

                                            TextInput::make('slug')
                                                ->label('URL Slug')
                                                ->prefix('techstore.com/products/')
                                                ->required()
                                                ->unique(ignoreRecord: true)
                                                ->helperText('Auto-generated from the product name for SEO-friendly URLs.'),

                                            RichEditor::make('description')
                                                ->label('Product Description')
                                                ->toolbarButtons([
                                                    'bold',
                                                    'italic',
                                                    'underline',
                                                    'bulletList',
                                                    'orderedList',
                                                    'h2',
                                                    'h3',
                                                    'undo',
                                                    'redo',
                                                ])
                                                ->columnSpanFull(),
                                        ]),

                                    Tab::make('Media & Gallery')
                                        ->icon('heroicon-m-photo')
                                        ->schema([
                                            SpatieMediaLibraryFileUpload::make('images')
                                                ->label('Product Gallery')
                                                ->collection('products')
                                                ->multiple()
                                                ->reorderable()
                                                ->appendFiles()
                                                ->image()
                                                ->imageEditor()
                                                ->imageEditorAspectRatios(['1:1', '4:3', '16:9'])
                                                ->maxSize(5120) // 5MB max per image
                                                ->panelLayout('grid')
                                                ->helperText('Drag & drop up to 5MB per image. First image is used as the main thumbnail. Click the pencil icon to crop.'),
                                        ]),

                                    Tab::make('Variants & Stock')
                                        ->icon('heroicon-m-squares-2x2')
                                        ->schema([
                                            Repeater::make('variants')
                                                ->relationship()
                                                ->columns(['default' => 1, 'md' => 2])
                                                ->defaultItems(1)
                                                ->addActionLabel('Add Another Variant')
                                                ->collapsible()
                                                ->itemLabel(fn(array $state): ?string => $state['sku'] ?? 'New Variant')
                                                ->schema([
                                                    TextInput::make('sku')
                                                        ->label('SKU Code')
                                                        ->placeholder('MBP14-M4-512-BLK')
                                                        ->required()
                                                        ->unique(ignoreRecord: true),
                                                    TextInput::make('price')
                                                        ->numeric()
                                                        ->prefix('$')
                                                        ->required(),
                                                    TextInput::make('stock_quantity')
                                                        ->label('Stock Qty')
                                                        ->numeric()
                                                        ->minValue(0)
                                                        ->default(10)
                                                        ->required(),
                                                    Toggle::make('is_active')
                                                        ->label('Available for Sale')
                                                        ->default(true)
                                                        ->inline(false),
                                                    KeyValue::make('attributes')
                                                        ->label('Variant Attributes')
                                                        ->keyLabel('Attribute (e.g., color, storage, ram)')
                                                        ->valueLabel('Value (e.g., Space Black, 512GB)')
                                                        ->columnSpanFull(),
                                                ]),
                                        ]),

                                    Tab::make('Specifications')
                                        ->icon('heroicon-m-cpu-chip')
                                        ->schema([
                                            Repeater::make('specifications')
                                                ->relationship()
                                                ->columns(['default' => 1, 'md' => 3])
                                                ->addActionLabel('Add Spec Row')
                                                ->schema([
                                                    TextInput::make('spec_group')
                                                        ->placeholder('Display / Performance')
                                                        ->required(),
                                                    TextInput::make('spec_name')
                                                        ->placeholder('Processor / Battery')
                                                        ->required(),
                                                    TextInput::make('spec_value')
                                                        ->placeholder('Apple M4 Pro')
                                                        ->required(),
                                                ]),
                                        ]),
                                ]),
                        ]),

                    // RIGHT COLUMN (1/3 width on desktop, stacks below on mobile)
                    Group::make()
                        ->columnSpan(['default' => 1, 'lg' => 1])
                        ->schema(
                            [
                                Section::make('Status & Visibility')
                                    ->schema([
                                        Toggle::make('is_active')
                                            ->label('Published')
                                            ->helperText('Visible to customers in the mobile app and API.')
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label('Featured Product')
                                            ->helperText('Pin this product to the home screen banner.')
                                            ->default(false),
                                    ]),

                                Section::make('Pricing & Warranty')
                                    ->schema([
                                        TextInput::make('base_price')
                                            ->label('Base Display Price')
                                            ->numeric()
                                            ->prefix('$')
                                            ->required(),
                                        TextInput::make('warranty_months')
                                            ->label('Official Warranty')
                                            ->numeric()
                                            ->default(12)
                                            ->suffix('months'),
                                    ]),

                                Section::make('Organization')
                                    ->schema(
                                        [
                                            Select::make('brand_id')
                                                ->relationship('brand', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->required(),
                                            Select::make('category_id')
                                                ->relationship('category', 'name')
                                                ->searchable()
                                                ->preload()
                                                ->required(),
                                        ],
                                    ),
                            ],
                        ),
                ],
            );
    }
}
