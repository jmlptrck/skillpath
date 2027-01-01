<?php

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

$title = 'Fictional hearings desk';
$roles = ['intake', 'officer'];
$categories = ['Noise', 'Access', 'Waste', 'Other'];
$scope = static function () use ($db, $actor) {
    $cases = $db->table('complaints');
    if ($actor->role !== 'manager') {
        $cases->where($actor->role === 'officer' ? 'officer' : 'clerk', $actor->id);
    }

    return $cases;
};
$read = function () use ($db, $request, $scope, $categories) {
    if ($request->has('document')) {
        $doc = $db->table('documents')->whereIn('complaint', $scope()->select('id'))->find($request->integer('document'));
        if (! $doc) {
            throw new AccessDeniedHttpException;
        }

        return new Response($doc->body, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'attachment; filename="document-'.$doc->id.'.txt"']);
    }
    $counts = $scope()->selectRaw('category,status,count(*) as total')->groupBy('category', 'status')->orderBy('category')->get();
    if ($request->boolean('report')) {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['Category', 'Status', 'Count'], escape: '');
        foreach ($counts as $line) {
            fputcsv($out, [$line->category, $line->status, $line->total], escape: '');
        }
        rewind($out);

        return new Response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename=counts.csv']);
    }
    $status = (string) $request->string('status');
    $cases = $scope()->when($status !== '', fn ($q) => $q->where('status', $status))->orderByDesc('id')->get();
    $officers = $db->table('users')->where('role', 'officer')->pluck('account', 'id');
    $data = compact('status', 'cases', 'counts', 'officers', 'categories');
    foreach (['parties', 'hearings', 'events', 'documents'] as $table) {
        $data[$table] = $db->table($table)->whereIn('complaint', $cases->pluck('id'))
            ->get($table === 'documents' ? ['id', 'complaint', 'added_at'] : ['*'])->groupBy('complaint');
    }

    return $data;
};
$write = function (string $action) use ($db, $field, $number, $actor, $categories, $scope, $request) {
    if ($action === 'register' && in_array($actor->role, ['manager', 'intake'], true)) {
        $officer = $number('officer');
        $category = $field('category');
        if (! in_array($category, $categories, true) || ! $db->table('users')->where('role', 'officer')->find($officer)) {
            throw new DomainException('Select a category and a hearing officer.');
        }
        $id = $db->table('complaints')->insertGetId(['clerk' => $actor->id, 'officer' => $officer, 'category' => $category, 'summary' => $field('summary')]);
        foreach (['Complainant', 'Respondent'] as $role) {
            $db->table('parties')->insert(['complaint' => $id, 'role' => $role, 'alias' => $field(strtolower($role))]);
        }
    } else {
        $id = $number('case');
        $case = $scope()->find($id);
        if (! $case || $case->status === 'Archived') {
            throw new AccessDeniedHttpException;
        }
        $update = $db->table('complaints')->where('id', $id);
        if ($action === 'archive' && $actor->role === 'manager') {
            if ($case->status !== 'Resolved') {
                throw new DomainException('Resolve the case before archiving.');
            }
            $update->update(['status' => 'Archived']);
        } elseif ($case->status === 'Resolved') {
            throw new AccessDeniedHttpException;
        } elseif ($action === 'attach') {
            $file = $request->file('attachment');
            if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > 32768 || strtolower($file->getClientOriginalExtension()) !== 'txt') {
                throw new DomainException('Choose one UTF-8 text file up to 32 KiB.');
            }
            $text = $file->getContent();
            if (trim($text) === '' || ! mb_check_encoding($text, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)) {
                throw new DomainException('Choose readable plain text.');
            }
            $db->table('documents')->insert(['complaint' => $id, 'actor' => $actor->id, 'body' => $text]);
        } elseif (! in_array($actor->role, ['manager', 'officer'], true)) {
            throw new AccessDeniedHttpException;
        } elseif ($action === 'schedule') {
            $room = $field('room');
            $slot = $field('slot');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $slot, new DateTimeZone('Asia/Manila'));
            if (! $date || $date->format('Y-m-d\TH:i') !== $slot || $date->format('i') !== '00' || ! in_array($room, ['A', 'B'], true)) {
                throw new DomainException('Choose a valid one-hour slot starting on the hour.');
            }
            $db->table('hearings')->insert(['complaint' => $id, 'room' => $room, 'slot' => $slot, 'officer' => $case->officer]);
            $update->update(['status' => 'Scheduled']);
        } elseif ($action === 'resolve') {
            $update->update(['status' => 'Resolved', 'resolution' => $field('resolution')]);
        } else {
            throw new AccessDeniedHttpException;
        }
    }
    $db->table('events')->insert(['complaint' => $id, 'actor' => $actor->id, 'event' => $action]);
};
