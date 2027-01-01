<?php

use Campus\ReceiptResource;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/desk');
Route::middleware('auth')->get('/receipts.csv', function () {
    abort_unless(in_array(auth()->user()->role, ['admin', 'auditor'], true), 403);
    $rows = ReceiptResource::getEloquentQuery()->with('product', 'user');

    return response()->streamDownload(function () use ($rows) {
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['receipt', 'sku', 'units', 'buyer', 'received_on'], escape: '');
        foreach ($rows->lazyById(200) as $row) {
            $values = [$row->number, $row->product->sku, $row->qty, $row->user->name, $row->received_on];
            fputcsv($out, array_map(fn ($v) => preg_match('/^\s*[=+@-]/u', (string) $v) ? "'".$v : $v, $values), escape: '');
        }
    }, 'receipts.csv');
});
