<?php
declare(strict_types=1);
const VARIABLETYPE_BOOLEAN=0;const VARIABLETYPE_INTEGER=1;
$locks=[];$count=0;
function IPS_SemaphoreEnter($name,$timeout){global $locks;if(isset($locks[$name]))return false;$locks[$name]=true;return true;}
function IPS_SemaphoreLeave($name){global $locks;unset($locks[$name]);}
function check($ok,$msg){global $count;$count++;if(!$ok)throw new RuntimeException($msg);}
$vars=[21125=>0,17585=>true,53400=>true,36019=>false,41452=>false,13220=>false,21923=>true,23120=>false,11571=>false,28550=>true,29605=>false,16055=>false];
$props=['MotionFeedbackEnabled'=>true,'MotionOnlineVariable'=>53400,'MotionOpenVariable'=>36019,'MotionCloseVariable'=>41452,'EndOpenVariable'=>13220,'EndCloseVariable'=>21923,'RelayOpenVariable'=>23120,'RelayCloseVariable'=>11571,'RelayStopVariable'=>28550];
$states=[12345=>102,12346=>102];$gateList=[15957];
function IPS_VariableExists($id){global $vars;return array_key_exists($id,$vars);}
function IPS_GetVariable($id){global $vars;return ['VariableType'=>is_bool($vars[$id])?VARIABLETYPE_BOOLEAN:VARIABLETYPE_INTEGER];}
function GetValueBoolean($id){global $vars;return $vars[$id];}
function GetValueInteger($id){global $vars;return $vars[$id];}
function IPS_GetParent($id){return [21125=>15957,29605=>12345,16055=>12346][$id]??0;}
function IPS_GetProperty($id,$name){global $props;return $props[$name]??null;}
function IPS_GetInstanceListByModuleID($id){global $gateList;return $id==='{8193BC5B-9A6A-48A3-A70C-B69A73472328}'?$gateList:[54139];}
function IPS_GetObjectIDByIdent($ident,$parent){return 21125;}
function IPS_InstanceExists($id){global $states;return array_key_exists($id,$states);}
function IPS_GetInstance($id){global $states;return ['InstanceStatus'=>$states[$id],'ConnectionID'=>0];}
class IPSModuleStrict{
 public int $InstanceID=59684;
 public array $a=['CentralOffUntil'=>0,'CentralOffSnapshotOnly'=>false,'SubscribedVariable'=>21125,'WatchdogSavedLighting'=>''], $p=['EnableAmpel'=>true,'UseLocalWatchdog'=>true,'GateOnlineVariable'=>17585,'PowerVariable'=>29605,'RearPowerVariable'=>16055],$v=['CentralOffStatus'=>''],$timers=['Synchronize'=>10000,'FastSignal'=>250,'CentralOff'=>0];
 public function ReadPropertyBoolean($n){return $this->p[$n]??false;} public function ReadPropertyInteger($n){return $this->p[$n]??0;}
 public function ReadAttributeInteger($n){return $this->a[$n]??0;} public function WriteAttributeInteger($n,$v){$this->a[$n]=$v;}
 public function ReadAttributeBoolean($n){return $this->a[$n]??false;} public function WriteAttributeBoolean($n,$v){$this->a[$n]=$v;}
 public function ReadAttributeString($n){return $this->a[$n]??'';} public function WriteAttributeString($n,$v){$this->a[$n]=$v;}
 public function SetValue($n,$v){$this->v[$n]=$v;} public function GetValue($n){return $this->v[$n]??'';}
 public function SetTimerInterval($n,$v){$this->timers[$n]=$v;} public function SendDebug(...$args){}
}
require __DIR__.'/../JVAmpel/module.php';
class AmpSim extends JVAmpel {
 public array $posts=[]; public int $reads=0;
 protected function WledHttp(array $requests):array{
  global $vars;$out=[];
  foreach($requests as $side=>$r){$id=$side==='front'?29605:16055;
   if(isset($r['body'])){$this->posts[]=$r['body'];$vars[$id]=false;$out[$side]=['success'=>true];}
   else{$this->reads++;$out[$side]=['info'=>['ver'=>'0.15.0-b7','mac'=>$side==='front'?'8c8c290df2ec':'007007c90d6c','leds'=>['count'=>1]],'state'=>['on'=>$vars[$id],'nl'=>['on'=>false]]];}
  }
  return $out;
 }
}
$amp=new AmpSim();$idle=new ReflectionMethod($amp,'WdCentralIdleAllowed');
foreach([0,1,2,3,4] as $signal)foreach([false,true] as $gateOnline)foreach([false,true] as $motionOnline)foreach([false,true] as $movingUp)foreach([false,true] as $movingDown)foreach([false,true] as $relayUp)foreach([false,true] as $relayDown)foreach([false,true] as $stop) {
 $vars[21125]=$signal;$vars[17585]=$gateOnline;$vars[53400]=$motionOnline;$vars[36019]=$movingUp;$vars[41452]=$movingDown;$vars[23120]=$relayUp;$vars[11571]=$relayDown;$vars[28550]=$stop;
 $expected=$signal===0&&$gateOnline&&$motionOnline&&!$movingUp&&!$movingDown&&!$relayUp&&!$relayDown&&$stop;
 check($idle->invoke($amp,21125,$signal)===$expected,'real idle guard');
}
$vars=[21125=>0,17585=>true,53400=>true,36019=>false,41452=>false,13220=>false,21923=>true,23120=>false,11571=>false,28550=>true,29605=>false,16055=>false];
foreach([false,true] as $front)foreach([false,true] as $rear)foreach([102,104] as $frontConn)foreach([102,104] as $rearConn){
 $vars[29605]=$front;$vars[16055]=$rear;$states=[12345=>$frontConn,12346=>$rearConn];
 $expected=($front&&$frontConn===102)||($rear&&$rearConn===102)?1:($frontConn===102&&$rearConn===102?0:-1);
 check($amp->GetCentralLightingState()===$expected,'online/offline status truth table');
}
$states=[12345=>102,12346=>102];$vars[29605]=true;$vars[16055]=true;
check($amp->QueueCentralOff(),'queue accepted');$until=$amp->a['CentralOffUntil'];
for($i=0;$i<20;$i++)check($amp->QueueCentralOff()&&$amp->a['CentralOffUntil']===$until,'coalesce duplicate queue');
check($amp->timers['Synchronize']===10000&&$amp->timers['FastSignal']===250&&$amp->timers['CentralOff']===250,'original amp timers unchanged');
check($amp->GetCentralLightingState()===-1,'pending status unknown');
$amp->ProcessCentralOff();check(count($amp->posts)===2&&$amp->GetCentralLightingState()===0&&$amp->timers['CentralOff']===0,'real idle process');
$amp->ProcessCentralOff();check(count($amp->posts)===2,'no idle replay');
$vars[21125]=3;check($amp->QueueCentralOff(),'active request accepted');$before=$amp->reads;$amp->ProcessCentralOff();
check($amp->reads===$before&&count($amp->posts)===2&&$amp->a['CentralOffUntil']>0,'active timer never queries WLED');
$amp->a['CentralOffUntil']=time()-1;$amp->ProcessCentralOff();check($amp->timers['CentralOff']===0&&$amp->v['CentralOffStatus']==='AUS nicht bestätigt','expired no replay');
echo "Ampel integration checks: $count\n";
