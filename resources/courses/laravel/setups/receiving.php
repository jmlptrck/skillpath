<?php

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\StatsOverviewWidget\Stat;

require getenv('SKILLPATH_PRACTICE');

$panel = Panel::make()->id('ops')->path('stock');
$qty = TextInput::make('qty')->integer()->required()->minValue(1)->maxValue(50);
$sku = TextColumn::make('sku')->searchable()->sortable();
$approve = Action::make('approve')->requiresConfirmation();
$low = array_filter([2, 5, 4, 9], fn ($units) => $units < 5);
$stat = Stat::make('Low stock', count($low));

if (! $qty->isRequired() || ! $sku->isSearchable() || ! $sku->isSortable() || ! $approve->isConfirmationRequired()) {
    throw new LogicException('Check your controls.');
}

echo $panel->getId().' /'.$panel->getPath().' '.$qty->getName().' '.$qty->getMinValue().'–'.$qty->getMaxValue()
    .' '.$sku->getName().' '.$approve->getName().' '.$stat->getValue();
