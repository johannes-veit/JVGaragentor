<?php
declare(strict_types=1);
const VARIABLETYPE_BOOLEAN=0;const VARIABLETYPE_INTEGER=1;
$locks=[];$count=0;
function IPS_SemaphoreEnter($name,$timeout){global $locks;if(isset($locks[$name]))return false;$locks[$name]=true;return true;}
function IPS_SemaphoreLeave($name){global $locks;unset($locks[$name]);}
function check($ok,$msg){global $count;$count++;if(!$ok)throw new RuntimeException($msg);}
$vars=[21125=>0,17585=>true,53400=>true,36019=>false,41452=>false,13220=>false,21923=>true];
$props=['MotionFeedbackEnabled'=>true,'MotionOnlineVariable'=>53400,'MotionOpenVariable'=>36019,'MotionCloseVariable'=>41452,'EndOpenVariable'=>13220,'EndCloseVariable'=>21923];
function IPS_VariableExists($id){global $vars;return array_key_exists($id,$vars);}
function IPS_GetVariable($id){global $vars;return ['VariableType'=>is_bool($vars[$id])?VARIABLETYPE_BOOLEAN:VARIABLETYPE_INTEGER];}
function GetValueBoolean($id){global $vars;return $vars[$id];}
function GetValueInteger($id){global $vars;return $vars[$id];}
function IPS_GetParent($id){return 15957;}
function IPS_GetProperty($id,$name){global $props;return $props[$name]??null;}
function IPS_GetInstanceListByModuleID($id){return [15957];}
function IPS_GetObjectIDByIdent($ident,$parent){return 21125;}
class IPSModuleStrict{
 public int $InstanceID=59684;
 public array $a=['SubscribedVariable'=>21125,'WatchdogSavedLighting'=>''], $p=['EnableAmpel'=>true,'UseLocalWatchdog'=>true,'GateOnlineVariable'=>17585],$v=['CentralOffStatus'=>'','AmpelDiagnose'=>''],$timers=['Synchronize'=>10000,'FastSignal'=>250];
 public function ReadPropertyBoolean($n){return $this->p[$n]??false;} public function ReadPropertyInteger($n){return $this->p[$n]??0;}
 public function ReadAttributeInteger($n){return $this->a[$n]??0;} public function WriteAttributeInteger($n,$v){$this->a[$n]=$v;}
 public function ReadAttributeBoolean($n){return $this->a[$n]??false;} public function WriteAttributeBoolean($n,$v){$this->a[$n]=$v;}
 public function ReadAttributeString($n){return $this->a[$n]??'';} public function WriteAttributeString($n,$v){$this->a[$n]=$v;}
 public function SetValue($n,$v){$this->v[$n]=$v;} public function GetValue($n){return $this->v[$n]??'';}
 public function SetTimerInterval($n,$v){$this->timers[$n]=$v;} public function SendDebug(...$args){}
}
require getenv('JVGA_TEST_MODULE') ?: __DIR__.'/../JVAmpel/module.php';
class AmpSim extends JVAmpel {
 public array $posts=[],$devices=[];public int $reads=0;
 public bool $rearOffline=false;
 public function __construct(){
  foreach(['front','rear'] as $side)$this->devices[$side]=['on'=>true,'bri'=>255,'seg'=>[['id'=>0,'on'=>true,'bri'=>255,'col'=>[[255,0,0,0]],'cct'=>25,'fx'=>0]],'pl'=>-1,'udpn'=>['send'=>false,'sgrp'=>0,'rgrp'=>0],'transition'=>0,'nl'=>['on'=>false]];
 }
 protected function WledHttp(array $requests):array{
  $out=[];
  foreach($requests as $side=>$r){
   if($side==='rear'&&$this->rearOffline){$out[$side]=null;continue;}
   if(isset($r['body'])){
    $this->posts[]=[$side,$r['body']];
    foreach(['on','bri','seg','udpn','transition','nl'] as $key)if(isset($r['body'][$key]))$this->devices[$side][$key]=$r['body'][$key];
    // WLED nn is a request-only no-notify flag, not persistent returned state.
    if(isset($r['body']['udpn']))unset($this->devices[$side]['udpn']['nn']);
    if(isset($r['body']['playlist']))$this->devices[$side]['pl']=count($r['body']['playlist']['ps']??[])>0?42:-1;
    $out[$side]=['success'=>true];
   } else {
    $this->reads++;$out[$side]=['info'=>['ver'=>'0.15.0-b7','mac'=>$side==='front'?'8c8c290df2ec':'007007c90d6c','leds'=>['count'=>1,'bootps'=>2],'fs'=>['pmt'=>100]],'state'=>$this->devices[$side]];
   }
  }
  return $out;
 }
 public function setSaved(array $s):void{$this->a['WatchdogSavedLighting']=json_encode($s);}
 public function getSaved():array{return json_decode($this->a['WatchdogSavedLighting'],true)?:[];}
}
function savedState(bool $front,bool $rear,bool $partial=false):array{
 $out=[];
 foreach(['front'=>$front,'rear'=>$rear] as $side=>$on){
  $body=['on'=>$on,'bri'=>123,'seg'=>[['id'=>0,'on'=>true,'bri'=>180,'col'=>[[3,5,7,0]],'fx'=>0,'cct'=>201]],'nl'=>['on'=>false],'transition'=>0,'udpn'=>['send'=>false,'sgrp'=>0,'rgrp'=>0]];
  $out[$side]=['body'=>$body,'release'=>['udpn'=>['send'=>true,'sgrp'=>1,'rgrp'=>1],'transition'=>7],'restored'=>$partial&&$side==='front','bodyDone'=>$partial&&$side==='front','releaseSent'=>$partial&&$side==='front'];
 }
 return $out;
}
if(defined('JVGA_COMPAT_HARNESS'))return;
foreach([1,2,3,4] as $signal)foreach([false,true] as $front)foreach([false,true] as $rear)foreach([false,true] as $partial){
 $vars[21125]=$signal;$vars[17585]=true;$a=new AmpSim();$before=savedState($front,$rear,$partial);$a->setSaved($before);
 check($a->GetCentralLightingState()===($partial?-1:($front||$rear?1:0)),'logical status before');
 $result=$a->SetCentralOffSnapshot();$after=$a->getSaved();
 check($a->reads===0&&$a->posts===[],'active snapshot never sends HTTP');
 check($a->timers===['Synchronize'=>10000,'FastSignal'=>250],'amp cadence unchanged');
 if($partial){check($result===''&&$after===$before,'partial release cannot be retaken');continue;}
 check(json_decode($result,true)===[$front,$rear],'original power mask');
 foreach($after as $side=>$s){
  check($s['body']['on']===false,'manual snapshot off');
  $s['body']['on']=$before[$side]['body']['on'];
  check($s['body']===$before[$side]['body']&&$s['release']===$before[$side]['release'],'preserve color CCT brightness UDP');
 }
 check($a->GetCentralLightingState()===0&&$a->v['CentralOffStatus']==='AUS nach Ampel','logical off pending restore');
 $vars[21125]=0;$restore=new ReflectionMethod($a,'WdRestore');
 check($restore->invoke($a,21125,0)===true,'original restoration completed');
 check($a->getSaved()===[]&&$a->v['CentralOffStatus']==='AUS bestätigt','no orphan pending after confirmed restoration');
 foreach(['front','rear'] as $side){
  check($a->devices[$side]['on']===false,'restored physical off');
  check($a->devices[$side]['bri']===123&&$a->devices[$side]['seg']===$before[$side]['body']['seg'],'restore actual original color and brightness');
  check($a->devices[$side]['udpn']===$before[$side]['release']['udpn'],'restore original sync');
 }
 check($a->GetCentralLightingState()===-2,'idle delegates verified status');
}
foreach([0,-1,1,2,3,4] as $signal)foreach([false,true] as $online)foreach([false,true] as $enabled)foreach([false,true] as $owned)foreach([false,true] as $busy){
 $vars[21125]=$signal;$vars[17585]=$online;$a=new AmpSim();$a->p['EnableAmpel']=$enabled;
 if($owned)$a->setSaved(savedState(true,false));
 if($busy)$locks['JVWledWatchdog59684']=true;
 $before=$a->getSaved();
 $expected=in_array($signal,[1,2,3,4],true)&&$online&&$enabled&&$owned&&!$busy;
 check(($a->SetCentralOffSnapshot()!=='')===$expected,'snapshot permission truth table');
 if(!$expected)check($a->getSaved()===$before,'no mutation when blocked');
 check($a->posts===[]&&$a->reads===0,'no direct network');
 unset($locks['JVWledWatchdog59684']);check($locks===[],'no leaked lock');
}
$vars[21125]=3;$vars[17585]=true;$a=new AmpSim();$a->setSaved(savedState(true,true));check($a->SetCentralOffSnapshot()!=='','active accepted');
$vars[21125]=0;$a->rearOffline=true;$restore=new ReflectionMethod($a,'WdRestore');
check($restore->invoke($a,21125,0)===false,'partial failure not confirmed');
check($a->v['CentralOffStatus']==='AUS nach Ampel'&&$a->getSaved()!==[],'restore still pending only actual owner');
check($a->SetCentralOffSnapshot()==='','no new snapshot during release');
$a->rearOffline=false;check($restore->invoke($a,21125,0)===true,'normal restore resumes');
check($a->v['CentralOffStatus']==='AUS bestätigt'&&$a->getSaved()===[],'pending resolved');
$a->v['CentralOffStatus']='AUS wartet';check($a->GetCentralLightingState()===-2,'orphan legacy text cannot block status');
check(!method_exists($a,'ProcessCentralOff')&&!method_exists($a,'QueueCentralOff'),'no deferred worker exists');
// Normal restore without CENTRAL OFF must preserve the original ON/OFF
// mask and color even when either side is already released or offline.
foreach([false,true] as $front)foreach([false,true] as $rear)foreach([false,true] as $partial)foreach([false,true] as $offline){
 $vars[21125]=0;$vars[17585]=true;$a=new AmpSim();$before=savedState($front,$rear,$partial);$a->setSaved($before);
 if($partial){
  foreach(['on','bri','seg','nl'] as $key)$a->devices['front'][$key]=$before['front']['body'][$key];
  foreach(['udpn','transition'] as $key)$a->devices['front'][$key]=$before['front']['release'][$key];
 }
 $a->rearOffline=$offline;$restore=new ReflectionMethod($a,'WdRestore');
 check($restore->invoke($a,21125,0)===!$offline,'ordinary restore with/without outage');
 if($offline){$a->rearOffline=false;check($restore->invoke($a,21125,0)===true,'ordinary restore resumes');}
 check($a->getSaved()===[]&&$a->v['CentralOffStatus']==='','ordinary restore does not generate central OFF status');
 foreach(['front','rear'] as $side){
  foreach(['on','bri','seg','nl'] as $key)check($a->devices[$side][$key]===$before[$side]['body'][$key],'ordinary restore original '.$key);
  foreach(['udpn','transition'] as $key)check($a->devices[$side][$key]===$before[$side]['release'][$key],'ordinary restore original '.$key);
 }
 if($partial)check(count(array_filter($a->posts,static fn($p)=>$p[0]==='front'))===0,'already released side not written');
}
echo "Ampel snapshot and restoration checks: $count\n";
