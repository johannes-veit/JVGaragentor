<?php
declare(strict_types=1);

/**
 * WLED 0.15.0-b7, two explicitly identified An-Penta-Plus.
 * Only reads original front presets. Creates two named, unused local slots per
 * controller (hold and off). Every lit state has a controller-local 5 s lease.
 * No real-world safety guarantee: requires functioning firmware and outputs.
 */
trait JVWledWatchdogTrait
{
    private const WD_DEVICES = ['front' => ['ip'=>'192.168.103.91','mac'=>'8c8c290df2ec'],
                                'rear' => ['ip'=>'192.168.103.92','mac'=>'007007c90d6c']];
    private const WD_OFF = 'JV Ampel Watchdog AUS';
    private const WD_HOLD = 'JV Ampel Watchdog HALTEN';
    private const WD_UDP = ['send'=>false,'sgrp'=>0,'rgrp'=>0,'nn'=>true];
    private const WD_FIELDS = ['on','bri','col','fx','sx','ix','pal','cct','c1','c2','c3','o1','o2','o3','frz','rev','mi','grp','spc','of'];

    /** Two HTTP requests concurrently; never wait seconds for an unreachable peer. */
    protected function WledHttp(array $requests): array
    {
        $result = array_fill_keys(array_keys($requests), null);
        if (!function_exists('curl_multi_init')) return $result;
        $mh = curl_multi_init(); $handles = [];
        try {
            foreach ($requests as $side=>$req) {
                $ch = curl_init('http://' . self::WD_DEVICES[$side]['ip'] . $req['path']);
                if ($ch === false) continue;
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT_MS=>250,
                    CURLOPT_TIMEOUT_MS=>isset($req['timeoutMs'])?max(100,min(700,(int)$req['timeoutMs'])):700, CURLOPT_NOSIGNAL=>true, CURLOPT_FOLLOWLOCATION=>false,
                    CURLOPT_PROXY=>'', CURLOPT_HTTPHEADER=>['Content-Type: application/json','Cache-Control: no-cache']]);
                if (isset($req['body'])) {
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($req['body'], JSON_THROW_ON_ERROR));
                }
                $handles[$side]=$ch; curl_multi_add_handle($mh,$ch);
            }
            do {
                $code=curl_multi_exec($mh,$running);
                if ($running > 0 && $code === CURLM_OK) {
                    if (curl_multi_select($mh,0.05) === -1) usleep(1000);
                }
            } while ($running > 0 && $code === CURLM_OK);
            foreach ($handles as $side=>$ch) {
                if (curl_errno($ch)===0 && (int)curl_getinfo($ch,CURLINFO_HTTP_CODE)===200) {
                    $v=json_decode((string)curl_multi_getcontent($ch),true);
                    if (is_array($v)) $result[$side]=$v;
                }
            }
        } finally {
            foreach ($handles as $ch) { curl_multi_remove_handle($mh,$ch); curl_close($ch); }
            curl_multi_close($mh);
        }
        return $result;
    }

    private function WdBoth(string $path, ?array $body=null): array
    {
        $request=['path'=>$path]; if ($body!==null) $request['body']=$body;
        return $this->WledHttp(['front'=>$request,'rear'=>$request]);
    }

    private function WdIdentified(string $side, mixed $doc): bool
    {
        return is_array($doc) && ($doc['info']['ver']??'')==='0.15.0-b7' &&
            strtolower((string)($doc['info']['mac']??''))===self::WD_DEVICES[$side]['mac'] &&
            ($doc['info']['leds']['count']??0)===1 && is_array($doc['state']??null);
    }

    private function WdOffBody(): array
    {
        return ['on'=>false,'transition'=>0,'tt'=>0,'nl'=>['on'=>false],
            'udpn'=>self::WD_UDP,'playlist'=>['ps'=>[]],'np'=>false];
    }

    private function WdOff(array $docs, array $trusted=[]): void
    {
        $req=[];
        $owned=$this->WdSaved();
        foreach (self::WD_DEVICES as $side=>$device) {
            if (!isset($owned[$side]) || ($owned[$side]['restored']??false)) continue;
            // Never write to a different device that happens to use the same address.
            if ($this->WdIdentified($side,$docs[$side]??null) ||
                (($docs[$side]??null)===null && isset($trusted[$side]))) {
                $req[$side]=['path'=>'/json/state','body'=>$this->WdOffBody()];
            }
        }
        if ($req!==[]) $this->WledHttp($req);
        $this->WriteAttributeInteger('WatchdogLastSignal',-1);
        $this->WriteAttributeString('WatchdogLeaseAtText','0');
        $this->WriteAttributeInteger('WatchdogRetryCount',0);
    }

    /** Snapshot actual manual lighting, not just the last preset number.
     * Only the known one-segment analog controllers are supported.
     * Never copy arbitrary API commands from a response into a request.
     */
    private function WdCapture(array $doc): ?array
    {
        $state=$doc['state'];
        $seg=$state['seg'][0]??null;
        $udp=$state['udpn']??null;
        if (!is_bool($state['on']??null)||!is_int($state['bri']??null)||
            $state['bri']<1||$state['bri']>255||
            !is_array($seg)||count($state['seg'])!==1||($seg['id']??0)!==0||
            !is_array($seg['col']??null)||!is_int($seg['fx']??null)||
            !is_array($udp)||!is_bool($udp['send']??null)||!is_int($udp['sgrp']??null)||!is_int($udp['rgrp']??null)) return null;
        // Arbitrary live streams / running playlists cannot be faithfully resumed.
        if (($state['pl']??-1)>=0 || ($doc['info']['live']??false)===true) return null;
        $segment=array_intersect_key($seg,array_flip(array_merge(self::WD_FIELDS,
            ['id','start','stop','startY','stopY','set','n','sel','rY','mY','tp','si','m12'])));
        $night=array_intersect_key($state['nl']??[],array_flip(['on','dur','mode','tbri']));
        $body=['on'=>$state['on'],'bri'=>$state['bri'],'seg'=>[$segment],'nl'=>$night,
            'transition'=>0,'tt'=>0,'playlist'=>['ps'=>[]],'np'=>false,'udpn'=>self::WD_UDP];
        $release=['udpn'=>['send'=>$udp['send'],'sgrp'=>$udp['sgrp'],'rgrp'=>$udp['rgrp'],'nn'=>true],
            'transition'=>max(0,(int)($state['transition']??0))];
        return ['body'=>$body,'release'=>$release,'restored'=>false];
    }

    private function WdSaved(): array
    {
        $saved=json_decode($this->ReadAttributeString('WatchdogSavedLighting'),true);
        return is_array($saved)?$saved:[];
    }

    private function WdSave(array $saved): void
    {
        $this->WriteAttributeString('WatchdogSavedLighting',$saved===[]?'':json_encode($saved,JSON_THROW_ON_ERROR));
    }

    /** One fresh parallel GET at acquisition, then no recapture during a phase. */
    private function WdAcquire(int $source,int $raw,array &$setup): bool
    {
        $saved=$this->WdSaved();
        if (isset($saved['front'],$saved['rear']) &&
            !$saved['front']['restored'] && !$saved['rear']['restored']) {
            // A new phase may interrupt release. Reset the staged body flags before
            // any scene can overwrite a partially restored controller.
            $dirty=false;
            foreach ($saved as &$s) if ($s['bodyDone']??false) { $s['bodyDone']=false; $s['releaseSent']=false; $dirty=true; }
            unset($s);
            if ($dirty) $this->WdSave($saved);
            return true;
        }
        $docs=$this->WdBoth('/json/si');
        foreach (self::WD_DEVICES as $side=>$device) {
            if (!$this->WdIdentified($side,$docs[$side]??null)) return false;
            if (!isset($saved[$side]) || $saved[$side]['restored']) {
                $snapshot=$this->WdCapture($docs[$side]);
                if ($snapshot===null) return false;
                $saved[$side]=$snapshot;
            }
        }
        if (!$this->WdCurrent($source,$raw)) return false;
        foreach ($saved as &$s) { $s['bodyDone']=false; $s['releaseSent']=false; }
        unset($s);
        // Persist both snapshots before any destructive action, including provisioning.
        $this->WdSave($saved);
        $this->AmpelTrace('Beleuchtungszustand vorne/hinten gesichert');
        foreach (self::WD_DEVICES as $side=>$device) {
            if (!isset($setup[$side]) || ($setup[$side]['pmt']??null)!==($docs[$side]['info']['fs']['pmt']??null) ||
                ($setup[$side]['off']??0)!==($docs[$side]['info']['leds']['bootps']??-1)) {
                $setup=[];
                $this->WriteAttributeString('WatchdogSetup','');
                break;
            }
        }
        if (!isset($setup['scenes'])) {
            $this->WdOff($docs);
            $new=$this->WdPrepare($docs);
            if ($new===null) return false;
            $setup=$new;
            $this->WriteAttributeString('WatchdogSetup',json_encode($new,JSON_THROW_ON_ERROR));
        }
        return $this->WdCurrent($source,$raw);
    }

    /** Check real idle against the configured JVGaragentor feedback, if this
     * is its actual Signal variable. Generic external signal sources retain
     * their original contract. A zero caused by lost feedback is not idle.
     */
    private function WdZeroConfirmed(int $source,int $raw): bool
    {
        if ($raw!==0 || !$this->WdCurrent($source,$raw)) return false;
        $gate=IPS_GetParent($source);
        if (!in_array($gate,IPS_GetInstanceListByModuleID(self::GATE_MODULE_ID),true)) return true;
        try {
            if (IPS_GetObjectIDByIdent('Signal',$gate)!==$source) return false;
            if (!IPS_GetProperty($gate,'MotionFeedbackEnabled')) return true;
            $up=(int)IPS_GetProperty($gate,'MotionOpenVariable');
            $down=(int)IPS_GetProperty($gate,'MotionCloseVariable');
            $online=(int)IPS_GetProperty($gate,'MotionOnlineVariable');
            $endUp=(int)IPS_GetProperty($gate,'EndOpenVariable');
            $endDown=(int)IPS_GetProperty($gate,'EndCloseVariable');
            foreach ([$up,$down,$online,$endUp,$endDown] as $id)
                if (!$this->IsVariable($id,VARIABLETYPE_BOOLEAN)) return false;
            if (count(array_unique([$up,$down,$online,$endUp,$endDown]))!==5) return false;
            return GetValueBoolean($online)&&!GetValueBoolean($up)&&!GetValueBoolean($down)&&
                !(GetValueBoolean($endUp)&&GetValueBoolean($endDown));
        } catch (Throwable $e) { return false; }
    }

    private function WdRestoredBody(array $state,array $body): bool
    {
        if (($state['on']??null)!==$body['on'] || ($state['bri']??null)!==$body['bri'] ||
            ($state['pl']??0)>=0 || count($state['seg']??[])!==1) return false;
        $actual=$state['seg'][0];$expected=$body['seg'][0];
        foreach (['id','on','bri','col','fx','sx','ix','pal','cct','frz','rev','mi','grp','spc','of','c1','c2','c3','o1','o2','o3'] as $k) {
            if (!array_key_exists($k,$expected)) continue;
            $got=$actual[$k]??null;$want=$expected[$k];
            if ($k==='col' && is_array($got)) {
                $normalize=static fn(array $colors)=>array_map(static function($color){
                    if (is_array($color)&&count($color)===3) $color[]=0;
                    return $color;
                },$colors);
                if ($normalize($got)===$normalize($want)) continue;
            }
            if ($got!==$want) return false;
        }
        return true;
    }

    private function WdReleased(array $state,array $release): bool
    {
        foreach (['send','sgrp','rgrp'] as $k)
            if (($state['udpn'][$k]??null)!==$release['udpn'][$k]) return false;
        return ($state['transition']??null)===$release['transition'] && ($state['pl']??0)<0;
    }

    /** Persist stage progress before releasing UDP. If an ACK is lost, check
     * whether the operation already succeeded instead of overwriting manual light.
     */
    private function WdRestore(int $source,int $raw,bool $disabled=false): bool
    {
        $saved=$this->WdSaved();
        if ($saved===[]) return true;
        $allowed=function() use($source,$raw,$disabled): bool {
            return $disabled ? (!$this->ReadPropertyBoolean('EnableAmpel') || !$this->ReadPropertyBoolean('UseLocalWatchdog')) :
                $this->WdZeroConfirmed($source,$raw);
        };
        if (!$allowed()) return false;
        $req=[];
        foreach ($saved as $side=>$s) if (!$s['restored']) $req[$side]=['path'=>'/json/si'];
        if ($req===[]) { $this->WdSave([]); return true; }
        $docs=$this->WledHttp($req); $req=[];$release=[];
        foreach ($saved as $side=>&$s) {
            if ($s['restored'] || !$this->WdIdentified($side,$docs[$side]??null)) continue;
            $state=$docs[$side]['state'];
            if (($s['bodyDone']??false) && ($s['releaseSent']??false) && $this->WdReleased($state,$s['release'])) {
                $s['restored']=true;continue;
            }
            if (!($s['bodyDone']??false) && $this->WdRestoredBody($state,$s['body'])) $s['bodyDone']=true;
            if ($s['bodyDone']??false) $release[$side]=['path'=>'/json/state','body'=>$s['release']];
            else $req[$side]=['path'=>'/json/state','body'=>$s['body']];
        }
        unset($s);
        $this->WdSave($saved);
        if (!$allowed()) return false;
        if ($req!==[]) {
            $this->WledHttp($req);
            // A positive ACK alone is not proof of actual color or power.
            $verify=$this->WledHttp(array_map(static fn($v)=>['path'=>'/json/si'],$req));
            foreach ($req as $side=>$unused) if ($this->WdIdentified($side,$verify[$side]??null) &&
                $this->WdRestoredBody($verify[$side]['state'],$saved[$side]['body'])) {
                $saved[$side]['bodyDone']=true;
                $release[$side]=['path'=>'/json/state','body'=>$saved[$side]['release']];
            }
            $this->WdSave($saved);
        }
        if (!$allowed()) return false;
        if ($release!==[]) {
            foreach ($release as $side=>$unused) $saved[$side]['releaseSent']=true;
            $this->WdSave($saved);
            $this->WledHttp($release);
            $verify=$this->WledHttp(array_map(static fn($v)=>['path'=>'/json/si'],$release));
            foreach ($release as $side=>$unused) if ($this->WdIdentified($side,$verify[$side]??null) &&
                $this->WdReleased($verify[$side]['state'],$saved[$side]['release'])) $saved[$side]['restored']=true;
        }
        $done=true;
        foreach ($saved as $s) if (!$s['restored']) $done=false;
        $this->WdSave($done?[]:$saved);
        $this->WriteAttributeInteger('WatchdogLastSignal',-1);
        $this->WriteAttributeString('WatchdogLeaseAtText','0');
        $this->WriteAttributeInteger('WatchdogRetryCount',0);
        if ($done) $this->AmpelTrace('Ampel beendet – vorherige Beleuchtung bestätigt, manuell frei');
        return $done;
    }

    private function WdSlot(array $presets,string $name,array $exclude=[]): int
    {
        foreach ($presets as $id=>$preset) {
            if (is_array($preset) && ($preset['n']??'')===$name &&
                (int)$id>=200 && (int)$id<=250 && !in_array((int)$id,$exclude,true)) return (int)$id;
        }
        for ($id=250;$id>=200;$id--) if (!array_key_exists($id,$presets) && !in_array($id,$exclude,true)) return $id;
        return 0;
    }

    private function WdSlotOK(mixed $p,string $name,bool $off): bool
    {
        if (!is_array($p) || ($p['n']??'')!==$name) return false;
        $allowed=$off ? ['n','on','transition','tt','nl','udpn','ql'] : ['n','udpn','ql'];
        if (array_diff(array_keys($p),$allowed)!==[]) return false;
        if ($off && (($p['on']??true)!==false || ($p['transition']??-1)!==0 ||
                     ($p['nl']['on']??true)!==false)) return false;
        return ($p['udpn']['send']??true)===false && ($p['udpn']['sgrp']??-1)===0 &&
            ($p['udpn']['rgrp']??-1)===0;
    }

    /** Validate front signal colors/effects; no API commands, nested playlists or unknown fields copied. */
    private function WdScene(array $preset,int $signal): ?array
    {
        if (isset($preset['win']) || isset($preset['playlist']) ||
            ($preset['on']??true)!==true || !is_array($preset['seg']??null)) return null;
        $segments=array_values(array_filter($preset['seg'],static fn($s)=>is_array($s)&&($s['stop']??1)>0));
        if (count($segments)!==1) return null;
        $seg=$segments[0];
        if (($seg['id']??0)!==0 || ($seg['on']??true)!==true || ($seg['frz']??false)!==false) return null;
        $color=$seg['col'][0]??null; $fx=$seg['fx']??null;
        if (!is_array($color) || count($color)<3 || !is_int($fx) || $fx<0) return null;
        [$r,$g,$b]=$color;
        if (!is_int($r)||!is_int($g)||!is_int($b)||min($r,$g,$b)<0||max($r,$g,$b)>255||($color[3]??0)!==0) return null;
        $isColor=match($signal) {
            1=>$r>0&&$g>0&&$b<min($r,$g)&&$r>=($g/2),
            2=>$g>0&&$g>$r&&$g>$b,
            3,4=>$r>0&&$r>$g&&$r>$b,
            default=>false
        };
        if (!$isColor || (in_array($signal,[1,3],true)?$fx===0:$fx!==0)) return null;
        if (!isset($seg['col'],$seg['fx'],$seg['sx'],$seg['ix'],$seg['pal'])) return null;
        $bodySeg=['id'=>0,'on'=>true,'frz'=>false];
        foreach (self::WD_FIELDS as $field) if (array_key_exists($field,$seg)) $bodySeg[$field]=$seg[$field];
        $bri=$preset['bri']??255;
        if (!is_int($bri)||$bri<=0||$bri>255) return null;
        return ['on'=>true,'bri'=>$bri,'seg'=>[$bodySeg]];
    }

    /** Return a precise mismatch reason. RGB and RGBW with W=0 are equivalent. */
    private function WdMismatch(array $state,array $scene): string
    {
        if (($state['on']??false)!==true) return 'Ein/Aus';
        if (($state['bri']??-1)!==$scene['bri']) return 'Helligkeit';
        if (($state['nl']['on']??true)!==false) return 'Nightlight';
        if (($state['pl']??-1)<0) return 'Watchdog-Playlist';
        if (($state['udpn']['send']??true)!==false || ($state['udpn']['rgrp']??-1)!==0 ||
            ($state['udpn']['sgrp']??-1)!==0) return 'UDP-Sync';
        $actual=$state['seg'][0]??null;
        if (!is_array($actual)||count($state['seg'])!==1) return 'Segment';
        foreach ($scene['seg'][0] as $k=>$v) {
            if (!array_key_exists($k,$actual)) return 'Segment '.$k.' fehlt';
            $got=$actual[$k];
            if ($k==='col' && is_array($got) && is_array($v)) {
                $normalize=static function(array $colors): array {
                    return array_map(static function($color) {
                        if (is_array($color) && count($color)===3) $color[]=0;
                        return $color;
                    },$colors);
                };
                if ($normalize($got)===$normalize($v)) continue;
            }
            if ($got!==$v) return 'Segment '.$k;
        }
        return '';
    }

    private function WdNowMs(): float
    {
        return floor(microtime(true)*1000);
    }

    /** At most one read/renewal retry inside the already granted local lease.
     * No blind renewal, no grace on a wrong scene, identity or source change.
     */
    private function WdRetry(int $source,int $raw,int $signal,string $reason): bool
    {
        $age=$this->WdNowMs()-(float)$this->ReadAttributeString('WatchdogLeaseAtText');
        if ($signal<=0 || $this->ReadAttributeInteger('WatchdogLastSignal')!==$signal ||
            $this->ReadAttributeInteger('WatchdogRetryCount')!==0 || $age<0 || $age>3000 ||
            !$this->WdCurrent($source,$raw)) return false;
        $this->WriteAttributeInteger('WatchdogRetryCount',1);
        $this->SetTimerInterval('Synchronize',250);
        $this->AmpelTrace('Signal '.$signal.' – '.$reason.'; einmalige Nachprüfung ohne Effekt-Neustart');
        $this->SetStatusText('Signal '.$signal.' – '.$reason.'; Nachprüfung, Zustand momentan nicht vollständig bestätigt');
        return true;
    }

    private function WdLeaseAccepted(float $startedMs): void
    {
        $this->WriteAttributeString('WatchdogLeaseAtText',sprintf('%.0f',$startedMs));
        $this->WriteAttributeInteger('WatchdogLastSent',time());
        $this->WriteAttributeInteger('WatchdogRetryCount',0);
    }

    private function WdPrepare(array $docs): ?array
    {
        $presets=$this->WdBoth('/presets.json');
        $setup=[];
        foreach (self::WD_DEVICES as $side=>$device) {
            if (!$this->WdIdentified($side,$docs[$side]??null)||!is_array($presets[$side]??null)) return null;
            $pp=$presets[$side];
            $off=$this->WdSlot($pp,self::WD_OFF);
            $hold=$this->WdSlot($pp,self::WD_HOLD,[$off]);
            if ($off===0||$hold===0) return null;
            // A slot with our name but different contents is not overwritten.
            if (isset($pp[$off])&&!$this->WdSlotOK($pp[$off],self::WD_OFF,true)) return null;
            if (isset($pp[$hold])&&!$this->WdSlotOK($pp[$hold],self::WD_HOLD,false)) return null;
            $setup[$side]=['off'=>$off,'hold'=>$hold,'mac'=>$device['mac']];
        }
        $scenes=[];
        for($i=1;$i<=4;$i++){
            $scene=$this->WdScene($presets['front'][$i]??[],$i);
            if ($scene===null) return null;
            $scenes[$i]=$scene;
        }
        // Provision only on an identified device, while dark. Existing color presets untouched.
        $req=[];
        foreach ($setup as $side=>$s) {
            if (!isset($presets[$side][$s['off']])||($docs[$side]['info']['leds']['bootps']??-1)!==$s['off']) {
                $req[$side]=['path'=>'/json/state','body'=>['psave'=>$s['off'],'n'=>self::WD_OFF,'o'=>true,
                    'bootps'=>$s['off'],'on'=>false,'transition'=>0,'tt'=>0,'nl'=>['on'=>false],'udpn'=>self::WD_UDP]];
            }
        }
        if ($req!==[]) {
            $res=$this->WledHttp($req);
            foreach ($req as $side=>$unused) if (($res[$side]['success']??false)!==true) return null;
        }
        $req=[];
        foreach ($setup as $side=>$s) if (!isset($presets[$side][$s['hold']])) {
            $req[$side]=['path'=>'/json/state','body'=>['psave'=>$s['hold'],'n'=>self::WD_HOLD,'o'=>true,'udpn'=>self::WD_UDP]];
        }
        if ($req!==[]) {
            $res=$this->WledHttp($req);
            foreach ($req as $side=>$unused) if (($res[$side]['success']??false)!==true) return null;
        }
        $read=$this->WdBoth('/presets.json');
        $current=$this->WdBoth('/json/si');
        foreach ($setup as $side=>&$s) {
            if (!$this->WdIdentified($side,$current[$side]??null)||
                !$this->WdSlotOK($read[$side][$s['off']]??null,self::WD_OFF,true)||
                !$this->WdSlotOK($read[$side][$s['hold']]??null,self::WD_HOLD,false)||
                ($current[$side]['info']['leds']['bootps']??-1)!==$s['off']) return null;
            $s['pmt']=$current[$side]['info']['fs']['pmt']??null;
        }
        unset($s);
        $setup['scenes']=$scenes;
        return $setup;
    }

    /** A local playlist starts immediately, holds without resetting the effect, then applies OFF. */
    private function WdLease(array $s, bool $start = false): array
    {
        return ['udpn'=>self::WD_UDP,'nl'=>['on'=>false],
            'playlist'=>['ps'=>[$s['hold']],'dur'=>[50],'transition'=>[0],'repeat'=>1,'end'=>$s['off'],'r'=>false],
            'np'=>$start];
    }

    /**
     * WLED 0.15.0-b7 FX.cpp: Breathe uses 16-bit time*speed and peaks at
     * counter 8192 after the 5/16 scaling. Fade peaks at raw 32768.
     * Blink is bright at the start of its cycle. Do not change speed or
     * colors, and do not substitute a static red/green safety indication.
     * WLED stateUpdated resets timebase when briT==0; send it again after ON.
     */
    private function WdBrightPhase(array $scene): ?int
    {
        $seg=$scene['seg'][0]??[];
        $factor=((int)($seg['sx']??128)>>3)+10;
        return match((int)($seg['fx']??-1)) {
            1=>0,
            2=>intdiv(26215,$factor),
            12=>intdiv(32768,$factor),
            default=>null
        };
    }

    private function WdCurrent(int $source,int $raw): bool
    {
        $online=$this->ReadPropertyInteger('GateOnlineVariable');
        return $this->ReadPropertyBoolean('EnableAmpel') && $this->ReadPropertyBoolean('UseLocalWatchdog') &&
            $this->ReadAttributeInteger('SubscribedVariable')===$source &&
            $this->IsVariable($source,VARIABLETYPE_INTEGER)&&GetValueInteger($source)===$raw&&
            $this->IsVariable($online,VARIABLETYPE_BOOLEAN)&&GetValueBoolean($online);
    }

    /** Called only with the existing watchdog semaphore held. Never touches a live signal. */
    private function WdCentralOffSaved(): void
    {
        if ($this->ReadAttributeInteger('CentralOffUntil')<=0) return;
        $saved=$this->WdSaved();
        if (!isset($saved['front']['body'],$saved['rear']['body'])) return;
        // A release may already have reached the device even without an ACK.
        // Leave the entire staged restoration untouched and wait for normal idle.
        foreach ($saved as $side) if (($side['restored']??false)||($side['releaseSent']??false)) return;
        foreach ($saved as &$side) {
            $changed=($side['body']['on']??null)!==false || ($side['body']['nl']['on']??false)!==false;
            $side['body']['on']=false;
            $side['body']['nl']['on']=false;
            if ($changed) {
                $side['bodyDone']=false;
                $side['releaseSent']=false;
            }
        }
        unset($side);
        $this->WdSave($saved);
        $this->WriteAttributeInteger('CentralOffUntil',0);
        $this->WriteAttributeBoolean('CentralOffSnapshotOnly',false);
        $this->AmpelTrace('Zentral AUS – gespeicherte manuelle Beleuchtung auf AUS gesetzt');
    }

    /** Check idle feedback AND pending movement relay commands before an idle write. */
    private function WdCentralIdleAllowed(int $source,int $raw): bool
    {
        if (!$this->WdZeroConfirmed($source,$raw)) return false;
        try {
            $gate=IPS_GetParent($source);
            if (!in_array($gate,IPS_GetInstanceListByModuleID(self::GATE_MODULE_ID),true)) return false;
            foreach (['MotionFeedbackEnabled'] as $name) if (IPS_GetProperty($gate,$name)!==true) return false;
            foreach (['RelayOpenVariable'=>false,'RelayCloseVariable'=>false,'RelayStopVariable'=>true] as $name=>$expected) {
                $id=(int)IPS_GetProperty($gate,$name);
                if (!$this->IsVariable($id,VARIABLETYPE_BOOLEAN)||GetValueBoolean($id)!==$expected) return false;
            }
            return $this->WdSaved()===[];
        } catch (Throwable $e) { return false; }
    }

    /** Explicit OFF, only when free; no presets, no UDP changes, no automatic POST replay. */
    private function WdCentralOffIdle(int $source,int $raw): void
    {
        $workLock='JVCentralOffWork'.$this->InstanceID;
        if (!IPS_SemaphoreEnter($workLock,0)) return;
        $ampLock='JVWledWatchdog'.$this->InstanceID;
        $ampHeld=false;
        $manualHeld=false;
        $manualLock='';
        try {
            $until=$this->ReadAttributeInteger('CentralOffUntil');
            if ($until<=0) return;
            if ($this->ReadAttributeBoolean('CentralOffSnapshotOnly')) {
                if ($this->WdCentralIdleAllowed($source,$raw)) {
                    $this->WriteAttributeInteger('CentralOffUntil',0);
                    $this->WriteAttributeBoolean('CentralOffSnapshotOnly',false);
                    $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
                }
                return;
            }
            if (time()>$until) {
                $this->WriteAttributeInteger('CentralOffUntil',0);
                $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
                return;
            }
            if (!$this->WdCentralIdleAllowed($source,$raw)) return;
            // Use the RGB module's existing manual lock. No manual read/plan/POST
            // can race this operation. Never wait for the lock or hold the amp
            // semaphore during the slower reads.
            $rgb=IPS_GetInstanceListByModuleID('{25C467B7-0A4F-4EBC-BC8B-4A903F50AE49}');
            if (count($rgb)!==1) {
                $this->WriteAttributeInteger('CentralOffUntil',0);
                $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
                return;
            }
            $manualLock='JVWLManual'.(int)$rgb[0];
            $manualHeld=IPS_SemaphoreEnter($manualLock,0);
            if (!$manualHeld) return;
            if (!$this->WdCentralIdleAllowed($source,$raw)) return;
            $docs=$this->WdBoth('/json/si');
            $req=[];
            foreach (self::WD_DEVICES as $side=>$device) {
                if (!$this->WdIdentified($side,$docs[$side]??null)||!is_bool($docs[$side]['state']['on']??null)) {
                    if ($this->ReadAttributeInteger('CentralOffUntil')===$until && $this->WdCentralIdleAllowed($source,$raw)) {
                        $this->WriteAttributeInteger('CentralOffUntil',0);
                        $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
                    }
                    return;
                }
                if ($docs[$side]['state']['on'] || ($docs[$side]['state']['nl']['on']??false))
                    $req[$side]=['path'=>'/json/state','timeoutMs'=>250,'body'=>['on'=>false,'tt'=>0,'nl'=>['on'=>false]]];
            }
            $ampHeld=IPS_SemaphoreEnter($ampLock,0);
            if (!$ampHeld || !$this->WdCentralIdleAllowed($source,$raw) ||
                $this->ReadAttributeInteger('CentralOffUntil')!==$until) return;
            // Consume before any write: an ambiguous response must never replay an old POST.
            $this->WriteAttributeInteger('CentralOffUntil',0);
            if ($req!==[]) $this->WledHttp($req);
            IPS_SemaphoreLeave($ampLock);
            $ampHeld=false;
            if ($req!==[] && $this->WdCentralIdleAllowed($source,$raw)) $docs=$this->WdBoth('/json/si');
            $confirmed=$this->WdCentralIdleAllowed($source,$raw);
            foreach (self::WD_DEVICES as $side=>$device) {
                $confirmed=$confirmed && $this->WdIdentified($side,$docs[$side]??null) &&
                    ($docs[$side]['state']['on']??null)===false && ($docs[$side]['state']['nl']['on']??false)===false;
            }
            // If a new phase has started, allow the watchdog to alter its saved
            // snapshot, never replay the old idle HTTP command.
            if (!$this->WdCentralIdleAllowed($source,$raw) && $this->ReadAttributeInteger('CentralOffUntil')===0) {
                $this->WriteAttributeBoolean('CentralOffSnapshotOnly',true);
                $this->WriteAttributeInteger('CentralOffUntil',time()+180);
                return;
            }
            if ($this->ReadAttributeInteger('CentralOffUntil')===0)
                $this->SetValue('CentralOffStatus',$confirmed?'AUS bestätigt':'AUS nicht bestätigt');
        } catch (Throwable $e) {
            $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
        } finally {
            if ($ampHeld) IPS_SemaphoreLeave($ampLock);
            if ($manualHeld) IPS_SemaphoreLeave($manualLock);
            IPS_SemaphoreLeave($workLock);
        }
    }

    private function SyncWatchdog(int $source,int $raw,int $signal,string $note): void
    {
        $lock='JVWledWatchdog'.$this->InstanceID;
        $useLock=function_exists('IPS_SemaphoreEnter')&&function_exists('IPS_SemaphoreLeave');
        if ($useLock&&!IPS_SemaphoreEnter($lock,0)) {
            // A newer signal may have arrived while the watchdog was busy.
            // Keep the request pending even if the previous call changes its timer.
            $this->WriteAttributeBoolean('WatchdogPending',true);
            $this->SetTimerInterval('Synchronize',250);
            return;
        }
        try {
            $this->WriteAttributeBoolean('WatchdogPending',false);
            $setup=json_decode($this->ReadAttributeString('WatchdogSetup'),true);
            if (!is_array($setup)) $setup=[];
            $last=$this->ReadAttributeInteger('WatchdogLastSignal');
            $this->SetTimerInterval('Synchronize',2000);
            $disabled=!$this->ReadPropertyBoolean('EnableAmpel') || !$this->ReadPropertyBoolean('UseLocalWatchdog');
            if ($disabled && $this->ReadAttributeInteger('CentralOffUntil')>0) {
                $this->WriteAttributeInteger('CentralOffUntil',0);
                $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
            }
            if (!$disabled && $this->ReadAttributeInteger('CentralOffUntil')>0 && time()>$this->ReadAttributeInteger('CentralOffUntil')) {
                $this->WriteAttributeInteger('CentralOffUntil',0);
                $this->SetValue('CentralOffStatus','AUS nicht bestätigt');
            }
            if ($signal===0 || $disabled) {
                if (!$disabled) $this->WdCentralOffSaved();
                if ($this->WdSaved()===[]) {
                    $this->SetStatusText($note.($disabled?'Automatik AUS':'Ampel inaktiv – Beleuchtung manuell frei'));
                    $this->SetTimerInterval('Synchronize',10000);
                    return;
                }
                if ($disabled || $this->WdZeroConfirmed($source,$raw)) {
                    $centralSaved=$this->GetValue('CentralOffStatus')==='AUS wartet' && $this->ReadAttributeInteger('CentralOffUntil')===0 &&
                        ($this->WdSaved()['front']['body']['on']??null)===false && ($this->WdSaved()['rear']['body']['on']??null)===false;
                    $done=$this->WdRestore($source,$raw,$disabled);
                    if ($done && $centralSaved && $this->ReadAttributeInteger('CentralOffUntil')===0) $this->SetValue('CentralOffStatus','AUS bestätigt');
                    $this->SetStatusText($done?'Ampel beendet – Beleuchtung manuell frei':'Beleuchtung: Wiederherstellung ausstehend');
                    $this->SetTimerInterval('Synchronize',$done?10000:1000);
                    return;
                }
                // Invalid/offline source: fail dark during ownership, but retain the
                // original lighting until a valid zero arrives. Never police idle.
                if ($last!==-1 || $this->ReadAttributeString('WatchdogLeaseAtText')!=='0') $this->WdOff([],$setup);
                $this->SetStatusText($note.'Ampel gestört – Wiederherstellung wartet auf gültiges Torsignal');
                return;
            }
            if (!$this->WdAcquire($source,$raw,$setup)) {
                $this->SetStatusText('Ampel – Beleuchtungszustand/Watchdog nicht bestätigt; erneute Prüfung');
                $this->SetTimerInterval('Synchronize',500);
                return;
            }
            $this->WdCentralOffSaved();
            $last=$this->ReadAttributeInteger('WatchdogLastSignal');
            // Direct signal change: immediately send the scene and lease, in parallel.
            // No pre-flight HTTP poll if identities, slots and scenes were already verified.
            if ($signal>0&&$signal!==$last&&isset($setup['scenes'][$signal],$setup['front'],$setup['rear'])&&$this->WdCurrent($source,$raw)) {
                $started=microtime(true);
                $scene=$setup['scenes'][$signal];
                $phase=in_array($signal,[1,3],true)?$this->WdBrightPhase($scene):null;
                $phaseBody=$phase===null?[]:['tb'=>$phase];
                $req=[];
                foreach (self::WD_DEVICES as $side=>$device) {
                    $req[$side]=['path'=>'/json/state','body'=>$scene+['transition'=>0,'tt'=>0]+$phaseBody+$this->WdLease($setup[$side],true)];
                }
                $leaseStarted=$this->WdNowMs();
                $res=$this->WledHttp($req);
                if (($res['front']['success']??false)!==true||($res['rear']['success']??false)!==true||!$this->WdCurrent($source,$raw)) {
                    $this->AmpelTrace('Signal '.$signal.' – Start nicht bestätigt oder Quelle gewechselt; AUS');
                    $this->WdOff([], $setup);
                    $this->WriteAttributeString('WatchdogSetup','');
                    $this->SetStatusText($note.'Signal '.$signal.' – Start nicht beidseitig bestätigt; AUS angefordert');
                    return;
                }
                // After cold ON, firmware has applied brightness and may have reset tb.
                // Align the already active pulse to its bright phase, without restarting
                // the playlist, changing the effect, or adding a delay to the first packet.
                if ($phase!==null && $last<=0) {
                    if (!$this->WdCurrent($source,$raw)) { $this->WdOff([], $setup); return; }
                    $this->WdBoth('/json/state',['tb'=>$phase,'udpn'=>self::WD_UDP]);
                    if (!$this->WdCurrent($source,$raw)) { $this->WdOff([], $setup); return; }
                }
                $ms=(int)round((microtime(true)-$started)*1000);
                $this->WriteAttributeInteger('WatchdogStartMs',$ms);
                $this->WriteAttributeInteger('WatchdogLastSignal',$signal);
                $this->WdLeaseAccepted($leaseStarted);
                $this->AmpelTrace('WLED-Szene '.$signal.' gestartet (vorher '.$last.')');
                $this->SetStatusText($note.'Signal '.$signal.' – vorne/hinten angefordert ('.$ms.' ms API), Prüfung folgt');
                $this->SetTimerInterval('Synchronize',250);
                return;
            }
            $docs=$this->WdBoth('/json/si');
            if (!$this->WdIdentified('front',$docs['front']??null)||!$this->WdIdentified('rear',$docs['rear']??null)) {
                $missing=[]; $onlyTimeout=true;
                $expected=$setup['scenes'][$signal]??null;
                foreach (self::WD_DEVICES as $side=>$device) {
                    $doc=$docs[$side]??null;
                    if ($doc===null) { $missing[]=$side; continue; }
                    if (!$this->WdIdentified($side,$doc) || !is_array($expected) ||
                        $this->WdMismatch($doc['state'],$expected)!=='' ||
                        ($setup[$side]['pmt']??null)!==($doc['info']['fs']['pmt']??null) ||
                        ($setup[$side]['off']??0)!==($doc['info']['leds']['bootps']??-1)) $onlyTimeout=false;
                }
                $reason='WLED-Abfrage '.implode('/',$missing).' ohne Antwort';
                if ($onlyTimeout && $missing!==[] && $this->WdRetry($source,$raw,$signal,$reason)) return;
                $this->AmpelTrace('Signal '.$signal.' – WLED-Verbindung/Identität gestört; AUS ('.implode('/',$missing).')');
                $this->WdOff($docs,$setup);
                $this->WriteAttributeString('WatchdogSetup','');
                $this->SetStatusText($note.'Signal '.$signal.' – Verbindung/Identität gestört: vorne '.
                    ($this->WdIdentified('front',$docs['front']??null)?'erreichbar':'unbekannt').' / hinten '.
                    ($this->WdIdentified('rear',$docs['rear']??null)?'erreichbar':'unbekannt').' – AUS angefordert');
                return;
            }
            $changed=false;
            foreach (self::WD_DEVICES as $side=>$device) {
                if (!isset($setup[$side])||($setup[$side]['pmt']??null)!==($docs[$side]['info']['fs']['pmt']??null)||
                    ($docs[$side]['info']['leds']['bootps']??-1)!==($setup[$side]['off']??0)) $changed=true;
            }
            if ($changed||!isset($setup['scenes'])) {
                $this->AmpelTrace('Watchdog-Konfiguration/Presets neu prüfen; AUS');
                $this->WdOff($docs);
                $new=$this->WdPrepare($docs);
                if ($new===null) {
                    $this->WriteAttributeString('WatchdogSetup','');
                    $this->SetStatusText('Ampel AUS – Frontpresets, freie Watchdog-Slots oder Boot-AUS konnten nicht bestätigt werden.');
                    return;
                }
                $this->WriteAttributeString('WatchdogSetup',json_encode($new,JSON_THROW_ON_ERROR));
                $this->SetStatusText('Watchdog vorbereitet; beide Controller geprüft, AUS.');
                $this->SetTimerInterval('Synchronize',250);
                return;
            }
            if (!$this->WdCurrent($source,$raw)) {
                $this->WdOff($docs);
                return;
            }
            $scene=$setup['scenes'][$signal]??null;
            if (!is_array($scene)) { $this->WdOff($docs); $this->SetStatusText('Ampel AUS – Szene fehlt'); return; }
            $front=$this->WdMismatch($docs['front']['state'],$scene);
            $rear=$this->WdMismatch($docs['rear']['state'],$scene);
            if ($front!==''||$rear!=='') {
                // No renewal of a divergent display. Switch both off; next tick may start fresh.
                $reason='Signal '.$signal.' – Soll/Ist vorne '.($front===''?'OK':$front).' / hinten '.($rear===''?'OK':$rear).' – beide AUS';
                $this->AmpelTrace($reason);
                $this->WdOff($docs);
                $this->SetStatusText($reason.' angefordert');
                return;
            }
            if ($this->ReadAttributeInteger('WatchdogRetryCount')>0) {
                $age=$this->WdNowMs()-(float)$this->ReadAttributeString('WatchdogLeaseAtText');
                // Leave room for the bounded 700 ms POST even after a delayed timer.
                if ($age<0 || $age>4200) {
                    $this->AmpelTrace('Signal '.$signal.' – Nachprüfung zu spät für vorhandenen Watchdog; AUS');
                    $this->WdOff($docs);
                    $this->SetStatusText('Watchdog-Nachprüfung außerhalb des Zeitbudgets – AUS angefordert');
                    return;
                }
            }
            if ($this->ReadAttributeInteger('WatchdogRetryCount')>0 || time()-$this->ReadAttributeInteger('WatchdogLastSent')>=1) {
                $req=[];
                foreach (self::WD_DEVICES as $side=>$device) $req[$side]=['path'=>'/json/state','body'=>$this->WdLease($setup[$side])];
                if (!$this->WdCurrent($source,$raw)) { $this->WdOff($docs); return; }
                $leaseStarted=$this->WdNowMs();
                $res=$this->WledHttp($req);
                if (($res['front']['success']??false)!==true||($res['rear']['success']??false)!==true) {
                    if ($this->WdRetry($source,$raw,$signal,'Watchdog-Erneuerung ohne Bestätigung')) return;
                    $this->AmpelTrace('Signal '.$signal.' – Watchdog-Erneuerung fehlgeschlagen; AUS');
                    $this->WdOff($docs);
                    $this->SetStatusText('Signal '.$signal.' – Watchdog-Erneuerung fehlgeschlagen; AUS angefordert');
                    return;
                }
                if (!$this->WdCurrent($source,$raw)) { $this->WdOff($docs); return; }
                $this->WdLeaseAccepted($leaseStarted);
            }
            $this->SetStatusText('Signal '.$signal.' – vorne/hinten synchron (Farbe, Effekt, Helligkeit, Watchdog) | Start-API '.$this->ReadAttributeInteger('WatchdogStartMs').' ms');
        } catch (Throwable $e) {
            $this->AmpelTrace('Watchdog-Ausnahme: '.$e->getMessage());
            // A release exception must not touch a side already returned to manual control.
            if ($signal>0 && !($disabled??false) && $this->WdSaved()!==[]) {
                $this->WdOff([],is_array($setup??null)?$setup:[]);
                $this->WriteAttributeString('WatchdogSetup','');
            } else {
                $this->SetTimerInterval('Synchronize',1000);
            }
            $this->SetStatusText('Ampel nicht bestätigt – '.$e->getMessage());
        } finally {
            if ($this->ReadAttributeBoolean('WatchdogPending')) $this->SetTimerInterval('Synchronize',250);
            if ($useLock) IPS_SemaphoreLeave($lock);
        }
    }
}
