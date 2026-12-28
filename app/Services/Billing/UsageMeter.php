<?php
namespace App\Services\Billing;

/** Request-scoped numeric usage only. Never retains prompts or response content. */
final class UsageMeter
{
    private array $frames=[];
    public function begin(): void { $this->frames[]=['models'=>[],'usage'=>[]]; }
    public function record(string $model, mixed $usage): void
    {
        if(!$this->frames||!is_array($usage))return;
        $safe=[];
        foreach(['prompt_tokens','completion_tokens','total_tokens'] as $key){$value=$usage[$key]??null;if(is_int($value)&&$value>=0)$safe[$key]=$value;}
        if(!$safe)return;
        $i=count($this->frames)-1;
        $this->frames[$i]['models'][$model]=true;
        foreach($safe as $key=>$value)$this->frames[$i]['usage'][$key]=($this->frames[$i]['usage'][$key]??0)+$value;
    }
    public function finish(): array
    {
        $frame=array_pop($this->frames)??['models'=>[],'usage'=>[]];
        return ['model_id'=>count($frame['models'])===1?array_key_first($frame['models']):null,'usage'=>$frame['usage']?:null];
    }
}
