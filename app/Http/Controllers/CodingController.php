<?php
namespace App\Http\Controllers;

use App\Coding\Exercises;
use App\Models\CodingWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CodingController extends Controller
{
    public function __construct(private Exercises $exercises) {}

    public function show(Request $request, string $currentTeam, string $kind, string $ref, string $task): View
    {
        $user=$request->user();
        $exercise=$this->exercises->resolve($user,$kind,$ref,$task);
        $workspace=$user->codingWorkspaces()->where('context',"$kind/$ref/$task")->first();
        $latest=$workspace?->checks()->latest('id')->first();
        $endpoint=route('coding.update',compact('kind','ref','task'));

        return view('coding.show',compact('exercise','workspace','endpoint','latest'));
    }

    public function update(Request $request, string $currentTeam, string $kind, string $ref, string $task): JsonResponse
    {
        $user=$request->user();
        $exercise=$this->exercises->resolve($user,$kind,$ref,$task);
        $data=$request->validate([
            'revision'=>'required|integer|min:0',
            'code_text'=>'present|nullable|string|max:40000',
            'action'=>'required|in:save,check',
            'output'=>'required_if:action,check|nullable|string|max:16000',
        ]);
        $source=$data['code_text']??'';
        $checking=$data['action']==='check';
        abort_if($checking && trim($source)==='',422,'Write a solution before comparing output.');
        $revision=(int)$data['revision'];
        return DB::transaction(function () use ($user,$exercise,$kind,$ref,$task,$source,$checking,$data,$revision) {
            $work=$user->codingWorkspaces()->firstOrCreate(['context'=>"$kind/$ref/$task"],[
                'track'=>$exercise['track'],'title'=>$exercise['title'],'source'=>'',
            ]);
            abort_unless(CodingWorkspace::whereKey($work->id)->where('revision',$revision)
                ->update(['source'=>$source,'revision'=>$revision+1])===1,409,'A newer draft exists. Download this copy before reloading.');
            $response=['revision'=>$revision+1];
            if ($checking) {
                $output=$data['output'];
                $matched=trim($output)===$exercise['expected'];
                $feedback=$matched?'Output matches. Try changing one event and predicting the effect.':'Check the signed refund and the single route fee, then run your code again.';
                $work->checks()->create(compact('source','output','matched','feedback'));
                $response+=compact('matched','feedback')+['solution'=>$exercise['solution'],'why'=>$exercise['why']];
            }
            return response()->json($response);
        });
    }
}
