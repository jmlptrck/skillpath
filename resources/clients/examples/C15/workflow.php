<?php

use Illuminate\Http\UploadedFile;

const ROLES = ['analyst', 'executive'];
const FILTERS = ['from' => 'From YYYY-MM-DD', 'through' => 'Through YYYY-MM-DD'];
function workflow(Desk $desk): void
{
    $db = $desk->db;

    if (! $desk->account) {
        return;
    }
    $desk->action('Import approved snapshot', 'analyst', ['reference' => 'text', 'approval' => ['confirmed']], function ($r) use ($desk, $db) {
        $file = $desk->request->file('source');
        $desk->check($file instanceof UploadedFile && $file->isValid() && $file->getSize() <= 512000 && strtolower($file->getClientOriginalExtension()) === 'csv', 'Supply a CSV under 500 KB.');
        $stream = fopen($file->getRealPath(), 'r');
        $desk->check(fgetcsv($stream, escape: '') === ['day', 'branch', 'revenue_php', 'profit_php'], 'Match the headers of example.csv.');
        $db->table('batches')->insert(['reference' => $r['reference'], 'digest' => hash_file('sha256', $file->getRealPath()), 'approved_by' => $desk->account]);
        $count = 0;
        while (($line = fgetcsv($stream, escape: '')) !== false) {
            $desk->check(count($line) === 4 && ++$count <= 1000, 'Use up to 1,000 complete rows.');
            [$day,$branch,$revenue,$profit] = $line;
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
            $desk->check($date && $date->format('Y-m-d') === $day && preg_match('/^[a-zA-Z][a-zA-Z -]{0,49}$/D', $branch) && preg_match('/^[0-9]{1,9}$/D', $revenue) && preg_match('/^-?[0-9]{1,9}$/D', $profit) && (int) $profit <= (int) $revenue, 'Invalid day, branch or integer peso values.');
            $db->table('facts')->insert(['batch' => $r['reference'], 'day' => $day, 'branch' => $branch, 'revenue_php' => $revenue, 'profit_php' => $profit]);
        }
        fclose($stream);
        $desk->check($count > 0, 'No rows found.');
    });
    $from = $desk->request->string('from')->toString() ?: '0001-01-01';
    $until = $desk->request->string('through')->toString() ?: '9999-12-31';
    $desk->rows('Gross margin · combined profit ÷ combined revenue × 100', "SELECT sum(revenue_php) AS revenue_php,sum(profit_php) AS gross_profit_php,coalesce(round(100.0*sum(profit_php)/nullif(sum(revenue_php),0),2),'Unavailable') AS margin_pct FROM facts WHERE day BETWEEN ? AND ?", [$from, $until]);
    $desk->rows('Source totals in whole pesos', 'SELECT * FROM facts WHERE day BETWEEN ? AND ? ORDER BY day,branch', [$from, $until]);
}
