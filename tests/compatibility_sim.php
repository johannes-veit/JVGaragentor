<?php
declare(strict_types=1);
define('JVGA_COMPAT_HARNESS',true);
require __DIR__.'/central_off_integration.php';
mt_srand(126125);$count=0;$hash=hash_init('sha256');$steps=0;
$cases=[[0,1,2,0],[0,3,4,0],[0,1,3,4,0],[0,3,1,2,0],[0,1,0,3,0],[0,4,1,2,3,4,0]];
$scenes=[];
foreach([1=>[255,160,0,0],2=>[0,255,0,0],3=>[255,0,0,0],4=>[255,0,0,0]] as $signal=>$col)
 $scenes[$signal]=['on'=>true,'bri'=>180,'seg'=>[['id'=>0,'on'=>true,'col'=>[$col],'fx'=>in_array($signal,[1,3],true)?2:0,'sx'=>200,'ix'=>128,'pal'=>0]]];
foreach(range(1,120) as $scenario){
 $a=new AmpSim();$a->a['WatchdogLastSignal']=-1;$a->a['WatchdogLeaseAtText']='0';
 $a->a['WatchdogSetup']=json_encode(['scenes'=>$scenes,'front'=>['pmt'=>100,'off'=>2,'hold'=>3],'rear'=>['pmt'=>100,'off'=>2,'hold'=>3]]);
 $a->devices['front']['on']=$scenario%2===0;$a->devices['rear']['on']=$scenario%3===0;
 foreach(['front','rear'] as $side){$a->devices[$side]['bri']=90+$scenario;$a->devices[$side]['seg'][0]['col']=[[20,50,80,0]];}
 $initial=$a->devices;
 $sync=new ReflectionMethod($a,'SyncWatchdog');
 $sequence=$cases[$scenario%count($cases)];
 for($j=0;$j<10;$j++)foreach($sequence as $sig){
  $vars[21125]=$sig;$vars[17585]=true;$vars[53400]=true;$vars[36019]=($sig===1);$vars[41452]=($sig===3);
  $a->rearOffline=false;$a->posts=[];$a->reads=0;
  $sync->invoke($a,21125,$sig,$sig,'');
  check($locks===[],'amp semaphore released');
  if($sig>0){
   check(($a->a['WatchdogLastSignal']??null)===$sig,'active scene actually started');
   foreach(['front','rear'] as $side){
    check($a->devices[$side]['on']===true&&$a->devices[$side]['seg'][0]['col']===$scenes[$sig]['seg'][0]['col'],'correct scene color');
    check($a->devices[$side]['seg'][0]['fx']===$scenes[$sig]['seg'][0]['fx'],'correct static/pulsing effect');
   }
  }else{
   check($a->getSaved()===[],'ordinary restore completed');
   foreach(['front','rear'] as $side)foreach(['on','bri','seg','udpn','transition'] as $k)
     check($a->devices[$side][$k]===$initial[$side][$k],'ordinary manual state preserved '.$k);
  }
  $row=[$scenario,$j,$sig,$a->devices,$a->posts,$a->reads,$a->getSaved(),$a->timers,
        $a->a['WatchdogLastSignal']??null,$a->a['WatchdogRetryCount']??null];
  hash_update($hash,json_encode($row,JSON_THROW_ON_ERROR)."\n");$steps++;
 }
}
echo json_encode(['steps'=>$steps,'assertions'=>$count,'digest'=>hash_final($hash)],JSON_THROW_ON_ERROR)."\n";
