<?php

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;

require getenv('SKILLPATH_PRACTICE');
$form = [TextInput::make('sku')->required(), TextInput::make('qty')->integer()->minValue(1), Textarea::make('notes'), Select::make('supplier_id')->required(), Toggle::make('active'), DatePicker::make('received_on'), Checkbox::make('inspected')];
$resources = ['Users' => 'name email role created_at updated_at', 'Suppliers' => 'name city contact products_count active', 'Categories' => 'name code products_count created_at updated_at', 'Products' => 'sku name supplier.name category.name cost', 'Receipts' => 'number product.sku qty user.name received_on'];
foreach ($resources as $resource => $fields) {
    $columns = array_map(fn ($field) => TextColumn::make($field)->searchable()->sortable(), explode(' ', $fields));
    if (count($columns) !== 5 || ! $columns[0]->isSearchable()) {
        throw new LogicException('Missing configuration');
    }
    echo $resource.' '.count($columns).PHP_EOL;
}
echo count($form).' controls';
