"""Verify an isolated copy with real migrations, synthetic users and private files."""
import hashlib
import hmac
import json
import os
from pathlib import Path
import secrets
import sqlite3
import subprocess
import sys
from tempfile import TemporaryDirectory

root = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(root/'tools'))
from backup import Vault, inspect_db


def snapshot(path):
    conn = sqlite3.connect(path.as_uri()+'?mode=ro',uri=True)
    try:
        tables = [t for (t,) in conn.execute("select name from sqlite_master where type='table' and name not like 'sqlite_%'")]
        return {t:sorted(map(repr,conn.execute(f'select * from "{t}"'))) for t in tables}
    finally:
        conn.close()


with TemporaryDirectory(prefix="test launcher recovery ") as folder:
    work = Path(folder)
    db = work/'learner.sqlite'
    db.touch(exist_ok=False)
    private = work/'private'
    env = dict(os.environ, APP_ENV='testing', DB_CONNECTION='sqlite', DB_DATABASE=str(db), DB_URL='',
               APP_CONFIG_CACHE=str(work/'never-cached.php'), CACHE_STORE='array', SESSION_DRIVER='array',
               QUEUE_CONNECTION='sync', MAIL_MAILER='array')
    def php(*args):
        subprocess.run(['php',*args],env=env,cwd=root,check=True,stdout=subprocess.DEVNULL,timeout=180)

    php('tests/launcher-check.php')
    php('artisan','migrate','--force')
    php('-r', r"""
    require 'tests/launcher-check.php';
    (new Database\Seeders\CurriculumSeeder)->run();
    $u=App\Models\User::factory()->create();
    $lesson=App\Models\Lesson::firstOrFail();
    App\Models\LessonProgress::factory()->for($u)->for($lesson)->create(['completed_at'=>now()]);
    App\Models\Attempt::factory()->for($u)->for(App\Models\Assessment::firstOrFail())->create();
    $u->projectSteps()->create(['stage'=>1,'project'=>'students','evidence'=>'New plan']);
    $u->portfolioEntries()->create(['title'=>'Analysis','category'=>'Python Projects','completed'=>'2026-12-22','details'=>['skills'=>'EDA'],'files'=>['portfolio/1/report.pdf']]);
    $u->finalSittings()->create(['paper'=>[],'answers'=>[],'flags'=>[],'subject'=>'web','active'=>'web']);
    $u->diagnostics()->create(['paper'=>[],'answers'=>[],'flags'=>[],'subject'=>'python','active'=>'python']);
    $u->studyPlans()->create(['settings'=>['minutes'=>45,'track'=>'both'],'deferred'=>[]]);
    $u->dailySessions()->create(['day'=>'2027-01-02','state'=>'ended','blocks'=>[],'windows'=>[],'seconds'=>95,'reflection'=>'Check the business grain']);
    $u->codingVisits()->create(['context'=>'drill/digos/guided/digos-v1','generation'=>1,'seconds'=>42]);
    $u->caseSubmissions()->create(['assignment'=>'C03','responses'=>['limitations'=>'Review slot boundaries'],'checks'=>[],'files'=>['report'=>'submissions/clients/handover.txt']]);
    $u->interviews()->create(['track'=>'intern','mode'=>'mock','paper'=>[],'answers'=>['Stored draft']]);
    $u->skillChallenges()->create(['team_id'=>$u->currentTeam->id,'skill'=>'SQL','brief'=>'Show totals by month.']);
    $u->practiceRuns()->create(['activity'=>'B01','version'=>'v1','title'=>'Sales','difficulty'=>'Beginner','topic'=>'Sales','mode'=>'guided','seed'=>123,'files'=>['practice/1/delivery.csv']]);
    foreach([
        'notes'=>['lesson_id'=>$lesson->id,'body'=>'Preserve my notes'],
        'bookmarks'=>['lesson_id'=>$lesson->id],
        'study_days'=>['day'=>'2026-12-22'],
        'rewards'=>['event'=>'first','label'=>'Learning','points'=>10],
        'achievements'=>['name'=>'First Steps'],
        'coding_workspaces'=>['context'=>'fixture','track'=>'python','title'=>'Business','source'=>'print(123)']
    ] as $table=>$record) DB::table($table)->insert(['user_id'=>$u->id]+$record);
    """)
    samples = {'practice/1/delivery.csv':b'id,value\n1,9\n', 'portfolio/1/report.pdf':b'fictional',
               'practice/generated/1/case.zip':b'synthetic archive bytes',
               'submissions/clients/handover.txt':b'Client change request'}
    for name, content in samples.items():
        (private/name).parent.mkdir(parents=True,exist_ok=True)
        (private/name).write_bytes(content)
    before = snapshot(db)
    for name in ['diagnostic_attempts','study_plans','daily_sessions','coding_visits','case_submissions','mock_interviews','skill_challenges']:
        assert before[name], name
    key = secrets.token_bytes(32)
    vault = Vault(db,private,work/'backups',lambda payload:hmac.digest(key,payload,'sha256'))
    archive = vault.create()
    assert vault.verify(archive)['counts'] == inspect_db(db)['counts']
    (private/'practice/1/delivery.csv').write_bytes(b'changed')
    con = sqlite3.connect(db)
    con.execute("update notes set body='newer note'")
    con.commit()
    con.close()
    newer = snapshot(db)
    assert newer['notes'] != before['notes']
    vault.restore(archive, lambda:False)
    assert snapshot(db)==newer
    vault.restore(archive, lambda:True)
    assert snapshot(db)==before
    for name, content in samples.items():
        assert (private/name).read_bytes()==content
    previous, = vault.folder.glob('*-previous')
    assert snapshot(previous/'database.sqlite')==newer
    assert (previous/'private/practice/1/delivery.csv').read_bytes()==b'changed'
    php('tests/launcher-check.php')
    print(len(before),'application tables matched after recovery. Both versions of private files preserved.')
