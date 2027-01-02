<?php

namespace App\Practice;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class SubmissionSource
{
    public static function validate(UploadedFile $code): void
    {
        $text = $code->get();
        if ($text === false || trim($text) === '' || ! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
            throw ValidationException::withMessages(['code' => 'Attach a nonempty UTF-8 source file.']);
        }
        if (strtolower($code->getClientOriginalExtension()) === 'ipynb') {
            $doc = json_decode($text, true, 64);
            if (($doc['nbformat'] ?? null) !== 4 || ! is_array($doc['cells'] ?? null) || ! array_is_list($doc['cells'])) {
                throw ValidationException::withMessages(['code' => 'Expected a version 4 Jupyter notebook.']);
            }
            $text = '';
            foreach ($doc['cells'] as $cell) {
                $source = $cell['source'] ?? null;
                if (! in_array($cell['cell_type'] ?? null, ['code', 'markdown', 'raw'], true)
                    || ! (is_string($source) || is_array($source) && array_is_list($source) && array_all($source, static fn (mixed $line): bool => is_string($line)))) {
                    throw ValidationException::withMessages(['code' => 'The notebook contains an invalid cell.']);
                }
                if ($cell['cell_type'] === 'code') {
                    $text .= implode('', (array) $source)."\n";
                }
            }
        }
        if (! preg_match('/^[^\S\r\n]*[^\s#]/m', $text)) {
            throw ValidationException::withMessages(['code' => 'Include your Python work in the script or a notebook code cell.']);
        }
    }
}
