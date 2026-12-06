<?php
declare(strict_types=1);
require __DIR__.'/../JVAmpel/WledWatchdog.php';
function check($cond,$label){global $checks;$checks++;if(!$cond)throw new RuntimeException($label);}
$checks=0;$locks=[];$rgbInstances=[54139];
function IPS_GetInstanceListByModuleID($id){global $rgbInstances;return $rgbInstances;}
function IPS_SemaphoreEnter($name,$timeout){global $locks;if(isset($locks[$name]))return false;$locks[$name]=true;return true;}
function IPS_SemaphoreLeave($name){global $locks;unset($locks[$name]);}
class Sim {
    use JVWledWatchdogTrait {
        WdCentralOffSaved as public savedOff;
        WdCentralOffIdle as public idleOff;
        WdCentralIdleAllowed as private actualIdleAllowed;
    }
    public int $InstanceID=59684;
    public array $a=[], $v=[], $docs=[], $posts=[];
    public bool $idle=true;
    public string $mode='';
    public int $reads=0;
    public function __construct(){
      $this->a=['CentralOffUntil'=>time()+180,'CentralOffSnapshotOnly'=>false,'WatchdogSavedLighting'=>''];
      $this->v=['CentralOffStatus'=>'AUS wartet'];
      foreach(self::WD_DEVICES as $side=>$d)$this->docs[$side]=['info'=>['ver'=>'0.15.0-b7','mac'=>$d['mac'],'leds'=>['count'=>1]],'state'=>['on'=>true,'bri'=>120,'seg'=>[['col'=>[[3,5,7,0]]]],'nl'=>['on'=>false]]];
    }
    private function ReadAttributeInteger($n){return $this->a[$n]??0;}
    private function WriteAttributeInteger($n,$v){$this->a[$n]=$v;}
    private function ReadAttributeBoolean($n){return $this->a[$n]??false;}
    private function WriteAttributeBoolean($n,$v){$this->a[$n]=$v;}
    private function ReadAttributeString($n){return $this->a[$n]??'';}
    private function WriteAttributeString($n,$v){$this->a[$n]=$v;}
    private function SetValue($n,$v){$this->v[$n]=$v;}
    private function AmpelTrace($v){}
    private function WdCentralIdleAllowed(int $source,int $raw):bool{return $this->idle && $this->WdSaved()===[];}
    public function saved($s){$this->WdSave($s);}
    public function getSaved(){return $this->WdSaved();}
    protected function WledHttp(array $requests):array{
      $out=[];
      foreach($requests as $side=>$r){
        if(isset($r['body'])){
          $this->posts[]=[$side,$r['body']];
          if($this->mode!=='postLost')$this->docs[$side]['state']['on']=false;
          if($this->mode==='startDuringPost')$this->idle=false;
          $out[$side]=null;
        }else{
          $out[$side]=$this->mode==='rearOffline'&&$side==='rear'?null:$this->docs[$side];
        }
      }
      if(!isset(reset($requests)['body'])){
        $this->reads++;
        if($this->mode==='startDuringGet')$this->idle=false;
      }
      return $out;
    }
}
foreach([false,true] as $front)foreach([false,true] as $rear){
    $s=new Sim();$s->docs['front']['state']['on']=$front;$s->docs['rear']['state']['on']=$rear;
    $s->idleOff(21125,0);
    check(count($s->posts)===(int)$front+(int)$rear,'correct targets');
    check($s->v['CentralOffStatus']==='AUS bestätigt','confirmed');
    check(!$s->docs['front']['state']['on']&&!$s->docs['rear']['state']['on'],'both off');
    $s->idleOff(21125,0);check(count($s->posts)===(int)$front+(int)$rear,'no replay');
}
foreach(['rearOffline','postLost','startDuringGet','startDuringPost'] as $mode){
    $s=new Sim();$s->mode=$mode;$s->idleOff(21125,0);
    if(in_array($mode,['rearOffline','startDuringGet']))check(count($s->posts)===0,'no writes on '.$mode);
    else check(count($s->posts)===2,'bounded writes on '.$mode);
    check($s->v['CentralOffStatus']!=='AUS bestätigt','no false success '.$mode);
    if($mode==='postLost'){$s->idleOff(21125,0);check(count($s->posts)===2,'no post retry');}
}
foreach([false,true] as $front)foreach([false,true] as $rear)foreach([false,true] as $partial){
    $s=new Sim();$before=[];
    foreach(['front'=>$front,'rear'=>$rear] as $side=>$on)$before[$side]=['body'=>['on'=>$on,'bri'=>123,'seg'=>[['col'=>[[3,5,7,0]]]],'nl'=>['on'=>false]],'release'=>['udpn'=>['send'=>false,'sgrp'=>0,'rgrp'=>0]],'restored'=>$partial&&$side==='front','bodyDone'=>$partial&&$side==='front','releaseSent'=>$partial&&$side==='front'];
    $s->saved($before);$s->idle=false;$s->savedOff();$after=$s->getSaved();
    check(count($s->posts)===0,'active snapshot cannot write');
    foreach($after as $side=>$data){
        check($data['body']['bri']===$before[$side]['body']['bri']&&$data['body']['seg']===$before[$side]['body']['seg']&&$data['release']===$before[$side]['release'],'preserve color and UDP');
        if($partial)check($data===$before[$side],'partial restoration unchanged');
        else check($data['body']['on']===false,'snapshot off');
    }
    check(($s->a['CentralOffUntil']>0)===$partial,'partial request deferred');
    if($partial){$s->saved([]);$s->idle=true;$s->idleOff(21125,0);check($s->v['CentralOffStatus']==='AUS bestätigt','after release both off');}
}
$s=new Sim();$locks['JVWLManual54139']=true;$s->idleOff(21125,0);
check($s->posts===[] && $s->reads===0 && $s->a['CentralOffUntil']>0,'manual in progress: no network or writes');
unset($locks['JVWLManual54139']);$s->idleOff(21125,0);
check($s->v['CentralOffStatus']==='AUS bestätigt' && $locks===[],'manual lock released: central request completed');
$s=new Sim();$locks['JVWledWatchdog59684']=true;$s->idleOff(21125,0);
check($s->posts===[] && $s->a['CentralOffUntil']>0,'amp lock busy: no POST');
check(!isset($locks['JVWLManual54139']),'manual lock released when amp busy');
unset($locks['JVWledWatchdog59684']);
$s=new Sim();$rgbInstances=[];$s->idleOff(21125,0);check($s->reads===0&&$s->posts===[]&&$s->v['CentralOffStatus']==='AUS nicht bestätigt','RGB unavailable');
$rgbInstances=[54139,54140];$s=new Sim();$s->idleOff(21125,0);check($s->reads===0&&$s->posts===[],'RGB ambiguous');
$rgbInstances=[54139];
for($i=0;$i<1000;$i++){
    $s=new Sim();$s->docs['front']['state']['on']=($i%2===0);$s->docs['rear']['state']['on']=($i%3===0);
    $s->idleOff(21125,0);$n=count($s->posts);
    for($j=0;$j<10;$j++)$s->idleOff(21125,0);
    check(count($s->posts)===$n && $n<=2,'burst no repeated post');
    check($locks===[],'all semaphores released');
}
echo "Central-off checks: ".$checks."\n";
