<?php
declare(strict_types=1);
// Adversarial audit: positive assertions reproduce current candidate defects.
// This is NOT a passing release test.
require __DIR__.'/central_off_integration.php';

class IndependentWledSim extends JVAmpel {
 public array $actual=['front'=>true,'rear'=>true], $posts=[];
 public bool $acceptWrites=true;
 protected function WledHttp(array $requests):array{
  $out=[];
  foreach($requests as $side=>$r){
   if(isset($r['body'])){
    $this->posts[]=['side'=>$side,'body'=>$r['body']];
    if($this->acceptWrites)$this->actual[$side]=false;
    $out[$side]=$this->acceptWrites?['success'=>true]:null;
   } else {
    $out[$side]=['info'=>['ver'=>'0.15.0-b7','mac'=>$side==='front'?'8c8c290df2ec':'007007c90d6c','leds'=>['count'=>1]],'state'=>['on'=>$this->actual[$side],'nl'=>['on'=>false]]];
   }
  }
  return $out;
 }
}
function resetIdle():void{
 global $vars,$states,$locks;
 $vars=[21125=>0,17585=>true,53400=>true,36019=>false,41452=>false,13220=>false,21923=>true,23120=>false,11571=>false,28550=>true,29605=>false,16055=>false];
 $states=[12345=>102,12346=>102];$locks=[];
}
resetIdle();
$a=new IndependentWledSim();$vars[29605]=true;$vars[16055]=true;
$a->QueueCentralOff();$a->ProcessCentralOff();
check($a->actual===['front'=>false,'rear'=>false]&&$a->v['CentralOffStatus']==='AUS bestätigt'&&$a->GetCentralLightingState()===1,'reproduce stale AN after confirmed physical OFF');
echo "DEFECT 1: actual OFF and explicit confirmation coexist with cached AN\n";

resetIdle();
$a=new IndependentWledSim();$a->acceptWrites=false;
$a->QueueCentralOff();$a->ProcessCentralOff();
check($a->actual===['front'=>true,'rear'=>true]&&$a->v['CentralOffStatus']==='AUS nicht bestätigt'&&$a->GetCentralLightingState()===0,'reproduce false AUS when write failed and cached values are off');
echo "DEFECT 2: failed OFF and actual ON coexist with cached AUS\n";

resetIdle();
$a=new IndependentWledSim();$a->actual=['front'=>false,'rear'=>false];$locks['JVWLManual54139']=true;
$a->QueueCentralOff();$a->ProcessCentralOff();
check($a->posts===[]&&$a->a['CentralOffUntil']>0,'old request persists during manual operation');
// Later explicit manual ON completes before the retry obtains the lock.
$a->actual=['front'=>true,'rear'=>true];unset($locks['JVWLManual54139']);
$a->ProcessCentralOff();
check($a->actual===['front'=>false,'rear'=>false]&&count($a->posts)===2,'reproduce old OFF overwriting later manual ON');
echo "DEFECT 3: previously queued OFF overwrites a newer manual ON\n";

resetIdle();
$a=new IndependentWledSim();$vars[13220]=false;$vars[21923]=false;
$m=new ReflectionMethod($a,'WdCentralIdleAllowed');
check($m->invoke($a,21125,0)===true,'reproduce central OFF allowed outside end position');
// The normal RGB guard explicitly rejects that physical condition.
echo "DEFECT 4: central idle gate accepts intermediate position rejected by normal RGB guard\n";
resetIdle();
$a=new IndependentWledSim();$a->a['CentralOffUntil']=0;$a->v['CentralOffStatus']='AUS wartet';$a->timers['CentralOff']=250;
$a->ProcessCentralOff();
check($a->timers['CentralOff']===0&&$a->GetCentralLightingState()===-1&&$a->v['CentralOffStatus']==='AUS wartet','reproduce orphan pending indication after interruption');
echo "DEFECT 5: orphan pending indication persists with no request or timer\n";
echo "AUDIT: five failure scenarios reproduced; candidate NOT cleared for release\n";
exit(1); // Intentionally block release while reproducible defects remain.
