<?php

use App\Learning\FinalPapers;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

test('project deliverables stay separate and private with milestone gates', function () {
    $this->get(route('projects.index'))->assertOk()->assertSee('Student Information');
    foreach (['students', 'inventory', 'complaints', 'filament', 'shop', 'sales', 'practical', 'retail', 'segments', 'churn', 'demand', 'consulting'] as $project) {
        $this->get(route('projects.show', compact('project')))->assertOk()->assertSee('Save milestone 8');
    }
    $campus = route('projects.file', ['project' => 'students', 'asset' => 'bundle']);
    $this->get($campus)->assertForbidden();
    $this->post(route('projects.step', ['project' => 'students', 'stage' => 1]), ['evidence' => 'Term headcount uses distinct enrolled students.'])->assertRedirect();
    $this->get($campus)->assertDownload('registrar-reference.zip');
    $this->get(route('projects.show', ['project' => 'students']))->assertSee('Download the student information web app');
    $inventory = route('projects.file', ['project' => 'inventory', 'asset' => 'bundle']);
    $this->get($inventory)->assertForbidden();
    $this->post(route('projects.step', ['project' => 'inventory', 'stage' => 1]), ['evidence' => 'Never post a movement if it would cause a deficit.'])->assertRedirect();
    $this->get($inventory)->assertDownload('stockroom-reference.zip');
    foreach (['complaints' => 'cases-reference.zip', 'shop' => 'store-reference.zip', 'filament' => 'distributor-reference.zip'] as $case => $archive) {
        $link = route('projects.file', ['project' => $case, 'asset' => 'bundle']);
        $this->get($link)->assertForbidden();
        $this->post(route('projects.step', ['project' => $case, 'stage' => 1]), ['evidence' => 'Test role permissions and reject another account’s request.'])->assertRedirect();
        $this->get($link)->assertDownload($archive);
    }
    $this->get(route('projects.file', ['project' => 'practical', 'asset' => 'bundle']))->assertNotFound();
    $project = 'segments';
    $url = route('projects.file', ['project' => $project, 'asset' => 'reference']);
    $this->get($url)->assertForbidden();
    $this->get(route('projects.file', ['project' => $project, 'asset' => 'starter']))->assertDownload('segments-starter.zip');
    $this->post(route('projects.step', ['project' => $project, 'stage' => 1]), ['evidence' => 'Compare RFM by customer with returns checked.'])->assertRedirect();
    $this->get($url)->assertDownload('segments-reference.zip');
    $this->get(route('projects.show', compact('project')))->assertSee('Compare RFM');
    $this->post(route('projects.step', ['project' => $project, 'stage' => 9]), ['evidence' => 'Do not accept this milestone.'])->assertNotFound();
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('projects.file', ['project' => $project, 'asset' => 'reference']))->assertForbidden();
    $this->get(route('projects.show', compact('project')))->assertDontSee('Compare RFM');
});

test('six finals assemble unique server-side papers, save progress, expire and keep independent history', function () {
    $this->seed();
    $this->get(route('finals.index'))->assertOk();
    foreach (array_keys(FinalPapers::SUBJECTS) as $subject) {
        $start = route('finals.start', compact('subject'));
        $this->post($start, ['minutes' => 30])->assertRedirect();
        $exam = $this->owner->finalSittings()->latest('id')->first();
        expect(array_unique(array_column($exam->paper, 'prompt')))->toHaveCount(50);
        $url = route('finals.show', compact('exam'));
        $this->post($start, ['minutes' => 180])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Question 50')->assertDontSee('Expected ·');
        $data = ['answers' => array_slice(array_column($exam->paper, 'answer'), 0, 40), 'flags' => [0, 2], 'revision' => 0, 'finish' => false, 'score' => 100];
        $this->postJson($url, $data)->assertOk()->assertJsonPath('revision', 1);
        $this->postJson($url, $data)->assertConflict();
        $this->get($url)->assertOk();
        expect($exam->fresh()->flags)->toBe([0, 2]);
        if ($subject === 'web') {
            $this->travel(31)->minutes();
            $this->postJson($url, [...$data, 'answers' => [], 'revision' => 1])->assertJsonPath('done', true);
        } else {
            $this->postJson($url, [...$data, 'revision' => 1, 'finish' => true, 'confirmed' => true])->assertOk();
        }
        $this->get($url)->assertOk()->assertSee('80%')->assertSee('Passed')->assertSee('Review lesson');
        $this->postJson($url, $data)->assertConflict();
    }
    $this->post($start, ['minutes' => 0])->assertRedirect();
    expect($this->owner->finalSittings()->count())->toBe(7);
    $this->get(route('portfolio.index'))->assertOk()->assertSee('Skills mastery');
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('finals.show', compact('exam')))->assertNotFound();
});

test('private portfolio stores inert artifacts and escapes claims without awarding mastery', function () {
    Storage::fake('local');
    $page = route('portfolio.index');
    $data = ['title' => '<script>report()</script>', 'category' => 'Python Projects', 'description' => 'Weekly orders', 'skills' => 'Charts', 'tools' => 'pandas', 'completed' => '2026-05-01'];
    $this->post($page, $data + ['github' => 'javascript:alert(1)'])->assertSessionHasErrors('github');
    $this->post($page, $data + ['deliverable' => UploadedFile::fake()->createWithContent('report.php', '<?php echo 1;')])->assertSessionHasErrors('deliverable');
    $this->post($page, $data + ['deliverable' => UploadedFile::fake()->createWithContent('report.csv', "name,total\nA,40\n")])->assertSessionHasNoErrors()->assertRedirect();
    $this->get($page)->assertOk()->assertSee('Limited evidence')->assertDontSee('<script>report()', false);
    $entry = $this->owner->portfolioEntries()->sole();
    $this->get(route('portfolio.file', ['entry' => $entry, 'kind' => 'deliverable']))->assertDownload('project-'.$entry->id.'.csv');
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('portfolio.file', ['entry' => $entry, 'kind' => 'deliverable']))->assertNotFound();
    expect($this->owner->rewards()->count())->toBe(0);
});

test('cache avoids rebuilding a download and only its owner can remove the disposable copy', function () {
    Storage::fake('local');
    $config = ['size' => 1000, 'industry' => 'Logistics', 'seed' => 17, 'difficulty' => 'Intermediate'];
    $this->post(route('practice.generate'), $config)->assertSessionHasNoErrors();
    $run = $this->owner->practiceRuns()->sole();
    $url = route('practice.generated', ['run' => $run, 'file' => 'raw_dataset.csv']);
    $start = hrtime(true);
    $first = $this->get($url)->assertOk()->streamedContent();
    $cold = hrtime(true) - $start;
    $cache = 'practice/generated/'.$this->owner->id;
    $key = basename(Storage::disk('local')->files($cache)[0], '.zip');
    config(['practice.python' => 'not-a-real-program']);
    $start = hrtime(true);
    $second = $this->get($url)->assertOk()->streamedContent();
    $warm = hrtime(true) - $start;
    expect($first)->toBe($second);
    $this->get(route('space'))->assertOk()->assertSee(substr($key, 0, 10));
    $remove = route('space.remove', compact('key'));
    $this->delete($remove)->assertSessionHasErrors('confirm');
    $other = User::factory()->create();
    $this->actingAs($other)->delete(route('space.remove', compact('key')), ['confirm' => 1])->assertNotFound();
    $this->actingAs($this->owner)->delete($remove, ['confirm' => 1])->assertRedirect();
    expect(Storage::disk('local')->files($cache))->toBeEmpty()->and($run->fresh()->seed)->toEqual(17);
    if (getenv('MEASURE_CACHE')) {
        fwrite(STDERR, 'Cold '.round($cold / 1e6, 2).'ms cached '.round($warm / 1e6, 2)."ms\n");
    }
});

test('portfolio certificates require every numbered lesson on the specific path', function () {
    $this->seed();
    $ids = Lesson::whereRelation('learningPath', 'slug', 'laravel')->where('course', true)->pluck('id');
    $url = route('portfolio.index');
    $last = $ids->pop();
    foreach ($ids as $id) {
        $this->owner->progress()->create(['lesson_id' => $id, 'completed_at' => now()]);
    }
    $this->get($url)->assertViewHas('certificates', []);
    $this->owner->progress()->create(['lesson_id' => $last, 'completed_at' => now()]);
    $this->owner->achievements()->create(['name' => 'Laravel Beginner']);
    $this->get($url)->assertSee('175 numbered lessons')->assertSee('Laravel Beginner')->assertDontSee('207 numbered lessons');
});

test('generator workbench records reversible decisions and restricts clustering features', function () {
    if (! is_file(config('practice.analytics'))) {
        $this->markTestSkipped('Install the course analytics environment.');
    }
    $config = ['size' => 100, 'industry' => 'Logistics', 'seed' => 17, 'difficulty' => 'Intermediate', 'custom' => 1, 'rates' => ['duplicate' => 8, 'missing' => 5]];
    $this->post(route('practice.generate'), $config)->assertSessionHasNoErrors();
    $run = $this->owner->practiceRuns()->sole();
    $url = route('practice.clean', compact('run'));
    $this->get($url)->assertOk()->assertSee('100 × 12');
    $this->post($url, ['revision' => 0, 'action' => 'apply', 'op' => 'duplicates', 'decision' => 'Confirmed exact copies in the source log'])->assertRedirect();
    $this->get($url)->assertOk()->assertSee('92 × 12')->assertSee('8 affected rows');
    $this->post($url, ['revision' => 0, 'action' => 'undo'])->assertConflict();
    $this->post($url, ['revision' => 1, 'action' => 'undo'])->assertRedirect();
    $this->get($url)->assertSee('100 × 12');
    $this->post($url, ['revision' => 2, 'action' => 'redo'])->assertRedirect();
    $this->get($url)->assertSee('92 × 12');
    $this->get($url.'?export=json')->assertOk()->assertSee('Confirmed exact copies');
    $this->get($url.'?export=csv')->assertDownload('ledger-'.$run->id.'.csv');
    $this->get($url.'?export=ipynb')->assertDownload('ledger-'.$run->id.'.ipynb');
    $this->get($url.'?export=php')->assertNotFound();
    expect($run->settings)->toBe($run->fresh()->settings);
    $params = ['features' => ['orders', 'basket_php'], 'scale' => 'standard', 'k' => 3, 'eps' => 0.4, 'min_samples' => 5, 'linkage' => 'ward'];
    $this->post(route('practice.clusters'), [...$params, 'features' => ['churn']])->assertSessionHasErrors('features.0');
    $response = $this->post(route('practice.clusters'), $params)->assertOk()->assertSee('DBSCAN')->assertSee('DIANA');
    expect($response->viewData('result')['models']['DIANA']['labels'])->toHaveCount(100);
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('practice.clean', compact('run')))->assertNotFound();
});
