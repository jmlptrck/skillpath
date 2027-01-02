<?php

use App\Models\User;
use App\Practice\Assessment;
use App\Practice\BusinessCases;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('business assignments reconcile real event keys and keep work and reference reports private', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $this->actingAs($user);
    $this->get(route('simulations.index'))->assertOk()->assertSee('University Student Performance');
    $cases = app(BusinessCases::class);
    expect(array_unique(array_column($cases->catalog(), 'title')))->toHaveCount(20);
    foreach ($cases->catalog() as $assignment => $case) {
        $zip = new ZipArchive;
        expect($zip->open($cases->directory($assignment).'/assignment.zip'))->toBeTrue()
            ->and($zip->locateName('reference.ipynb'))->toBeFalse()
            ->and($zip->getFromName('business.xlsx'))->toStartWith('PK');
        $parser = app(Assessment::class);
        $events = $parser->rows($zip->getFromName('events.csv'));
        $sites = $parser->rows($zip->getFromName('sites.csv'));
        $zip->close();
        $lookup = array_column($sites, 1, 0);
        $fields = array_slice(array_shift($events), 4);
        $table = 'day,event_id,site_id,city,'.implode(',', $fields)."\n";
        foreach (array_reverse(array_column($events, null, 0)) as $event) {
            $key = strtoupper(trim($event[2]));
            $values = array_map(fn ($v) => is_numeric($v) ? number_format((float) $v, 6, '.', '') : strtoupper($v), array_slice($event, 4));
            $table .= "$event[1],$event[0],$key,$lookup[$key],".implode(',', $values)."\n";
        }
        $csv = UploadedFile::fake()->createWithContent('table.csv', $table);
        [$a,$b] = $cases->answers($assignment)['halves'];
        expect(array_filter($cases->assess($assignment, $csv, $a, $b)))->toHaveCount(6);
        $wrong = UploadedFile::fake()->createWithContent('wrong.csv', preg_replace('/,[^,\n]+\n$/', ",changed\n", $table));
        expect(array_filter($cases->assess($assignment, $wrong, $a, $b)))->toHaveCount(5);
    }
    $assignment = 'S01';
    $download = fn ($pack) => route('simulations.bundle', ['assignment' => 'S01', 'pack' => $pack]);
    $page = route('simulations.show', compact('assignment'));
    $this->get($page)->assertOk()->assertSee('Ask the stakeholder')->assertDontSee('102,340');
    $this->get($download('assignment'))->assertDownload('S01-assignment.zip');
    $this->get($download('reference'))->assertNotFound();
    $data = array_fill_keys(array_keys(BusinessCases::WRITING), 'The refund reduces the value attributed to its original branch.') + [
        'first' => 102340, 'second' => 0,
        'table' => UploadedFile::fake()->createWithContent('raw.csv', "event_id,day\nBAD,2025-01-01\n"),
        'chart' => UploadedFile::fake()->image('report.png', 320, 200),
        'code' => UploadedFile::fake()->createWithContent('test.ipynb', '{"nbformat":4,"cells":[{"cell_type":"code","source":"print(1)"}]}'),
    ];
    $this->post($page, ['code' => UploadedFile::fake()->createWithContent('bad.ipynb', '{}')] + $data)->assertSessionHasErrors('code');
    $this->get($download('reference'))->assertNotFound();
    $this->post($page, $data)->assertSessionHasNoErrors()->assertRedirect($page);
    $row = $user->caseSubmissions()->sole();
    expect(array_filter($row->checks))->toHaveCount(1);
    $this->get($page)->assertOk()->assertSee('102,340.00')->assertSee('1/6 automatic checks');
    $this->get($download('reference'))->assertDownload('S01-reference.zip');
    $own = route('simulations.file', ['submission' => $row, 'asset' => 'code']);
    $this->get($own)->assertDownload('analysis.ipynb');
    $this->actingAs(User::factory()->create());
    $this->get($download('reference'))->assertNotFound();
    $this->get(route('simulations.file', ['submission' => $row, 'asset' => 'code']))->assertNotFound();
});

test('client requests unlock sequentially and the handover preserves its own evidence snapshot', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $this->actingAs($user);
    $this->get(route('clients.index'))->assertOk()->assertViewHas('items', fn ($items) => count($items) === 15);
    $client = 'C03';
    $page = route('clients.show', compact('client'));
    $appUrl = route('clients.application', compact('client'));
    $this->get($appUrl)->assertNotFound();
    $step = fn ($stage) => route('clients.record', ['client' => $client, 'stage' => $stage]);
    $change = 'Let the dispatcher move appointments';
    $this->get($page)->assertOk()->assertDontSee($change);
    $this->post($step(2), ['evidence' => 'A premature record must not advance the project.'])->assertStatus(409);
    $this->post($page)->assertStatus(409);
    foreach (range(1, 6) as $stage) {
        $this->post($step($stage), ['evidence' => "Milestone $stage documents moving appointments and preserving slots."])->assertRedirect();
        if ($stage === 3) {
            $this->get($page)->assertOk()->assertSee($change);
        }
    }
    $this->get(route('clients.reference', compact('client')))->assertNotFound();
    $this->post($page, ['limitations' => 'Only local acceptance tests have run.', 'confirmed' => 1,
        'report' => UploadedFile::fake()->createWithContent('handover.md', str_repeat('Booking collision rejected. ', 10))])->assertSessionHasNoErrors()->assertRedirect();
    $this->get(route('clients.reference', compact('client')))->assertDownload('C03.php');
    $this->get($page)->assertSee($appUrl);
    $this->get($appUrl)->assertDownload('C03-application.zip');
    $this->get(route('clients.application', ['client' => 'C04']))->assertNotFound();
    $this->post($step(1), ['evidence' => 'An amended discovery includes wait list handling.'])->assertRedirect();
    $this->get($page)->assertOk()->assertSee('Milestone 1 documents')->assertSee('amended discovery');
    $submission = $user->caseSubmissions()->sole();
    $this->get(route('clients.report', compact('submission')))->assertDownload('handover.txt');
    $this->get(route('simulations.file', ['submission' => $submission, 'asset' => 'report']))->assertNotFound();
    $this->actingAs(User::factory()->create());
    $this->get(route('clients.report', compact('submission')))->assertNotFound();
    $this->get($appUrl)->assertForbidden();
    $this->get(route('clients.application', compact('client')))->assertNotFound();
    $this->get(route('clients.reference', compact('client')))->assertNotFound();
});
