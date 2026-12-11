<?php
declare(strict_types=1);
error_reporting(E_ALL);
const VARIABLETYPE_BOOLEAN = 0;
const VARIABLETYPE_INTEGER = 1;
const VARIABLETYPE_STRING = 3;
const VM_UPDATE = 10603;
$GLOBALS['simVars'] = [];
$GLOBALS['simActions'] = [];
$GLOBALS['simNoAction'] = [];
$GLOBALS['simWledInstances'] = [];
$GLOBALS['simGateInstances'] = [];
$GLOBALS['simGateSignals'] = [];
$GLOBALS['simLCNModules'] = [];
$GLOBALS['simLCNParents'] = [];
$GLOBALS['simLCNScripts'] = [12119,26612,29055];
$GLOBALS['simScriptRuns'] = [];
function mkVar(int $id, int $type, mixed $value, bool $action = true): void {
    $GLOBALS['simVars'][$id] = ['type'=>$type,'value'=>$value,'action'=>$action];
}
$GLOBALS['simSemaphore']=[];
function IPS_SemaphoreEnter(string $name,int $timeout): bool {
    if (!empty($GLOBALS['simSemaphore'][$name])) return false;
    $GLOBALS['simSemaphore'][$name]=true;return true;
}
function IPS_SemaphoreLeave(string $name): bool {unset($GLOBALS['simSemaphore'][$name]);return true;}
function IPS_VariableExists(int $id): bool { return isset($GLOBALS['simVars'][$id]); }
function IPS_GetName(int $id): string { return $GLOBALS['simVars'][$id]['name'] ?? 'Standardname'; }
function IPS_SetName(int $id, string $name): bool {
    if (!IPS_VariableExists($id)) return false;
    $GLOBALS['simVars'][$id]['name']=$name;
    return true;
}
function IPS_GetInstanceListByModuleID(string $guid): array {
    return $guid === '{8193BC5B-9A6A-48A3-A70C-B69A73472328}' ? $GLOBALS['simGateInstances'] : [];
}
function IPS_InstanceExists(int $id): bool {
    return in_array($id, $GLOBALS['simGateInstances'], true) ||
        in_array($id, $GLOBALS['simLCNModules'], true) || isset($GLOBALS['simWledInstances'][$id]);
}
function IPS_GetInstance(int $id): array { return $GLOBALS['simWledInstances'][$id]; }
function IPS_GetProperty(int $id,string $name): mixed {return $GLOBALS['simGateProps'][$id][$name]??null;}
function IPS_ObjectExists(int $id): bool {
    return IPS_VariableExists($id) ||
        in_array($id, $GLOBALS['simLCNModules'], true) ||
        array_key_exists($id, $GLOBALS['simLCNParents']);
}
function IPS_GetParent(int $id): int {
    return (int)($GLOBALS['simLCNParents'][$id] ?? 0);
}
function IPS_ScriptExists(int $id): bool {
    return in_array($id, $GLOBALS['simLCNScripts'], true);
}
function IPS_RunScript(int $id): bool {
    $GLOBALS['simScriptRuns'][] = $id;
    return IPS_ScriptExists($id);
}
function IPS_GetObjectIDByIdent(string $ident, int $parent): int {
    if ($ident === 'Signal' && array_key_exists($parent, $GLOBALS['simGateSignals'])) {
        return $GLOBALS['simGateSignals'][$parent];
    }
    throw new RuntimeException('Ident nicht vorhanden');
}
function IPS_GetVariable(int $id): array {
    $v=$GLOBALS['simVars'][$id];
    return ['VariableType'=>$v['type'],'VariableAction'=>$v['action']?999:0,'VariableCustomAction'=>0];
}
function IPS_GetKernelRunlevel(): int { return 10103; }
function GetValueBoolean(int $id): bool { return (bool)$GLOBALS['simVars'][$id]['value']; }
function GetValueInteger(int $id): int { return (int)$GLOBALS['simVars'][$id]['value']; }
function GetValueString(int $id): string { return (string)$GLOBALS['simVars'][$id]['value']; }
function RequestAction(int $id, mixed $value): bool {
    if (!IPS_VariableExists($id) || !($GLOBALS['simVars'][$id]['action'] ?? false) || in_array($id,$GLOBALS['simNoAction'],true)) return false;
    $GLOBALS['simActions'][]=[$id,$value];
    $GLOBALS['simVars'][$id]['value']=$value;
    if ($id===46199 && in_array($value,[1,2,3,4],true)) $GLOBALS['simVars'][29605]['value']=true;
    if ($id===17676 && in_array($value,[1,2,3,4],true)) $GLOBALS['simVars'][16055]['value']=true;
    return true;
}
class IPSModuleStrict {
    public int $InstanceID=1234;
    public array $props=[],$attrs=[],$values=[],$messages=[],$sent=[];
    public function Create(): void {}
    public function ApplyChanges(): void {}
    public function RegisterPropertyBoolean(string $name,bool $value): void {$this->props[$name]=$value;}
    public function RegisterPropertyInteger(string $name,int $value): void {$this->props[$name]=$value;}
    public function RegisterPropertyString(string $name,string $value): void {$this->props[$name]=$value;}
    public function ReadPropertyBoolean(string $name): bool {return (bool)$this->props[$name];}
    public function ReadPropertyInteger(string $name): int {return (int)$this->props[$name];}
    public function ReadPropertyString(string $name): string {return (string)$this->props[$name];}
    public function RegisterAttributeInteger(string $name,int $value): void {$this->attrs[$name]=$value;}
    public function RegisterAttributeBoolean(string $name,bool $value): void {$this->attrs[$name]=$value;}
    public function RegisterAttributeString(string $name,string $value): void {$this->attrs[$name]=$value;}
    public function WriteAttributeInteger(string $name,int $value): void {$this->attrs[$name]=$value;}
    public function WriteAttributeBoolean(string $name,bool $value): void {$this->attrs[$name]=$value;}
    public function WriteAttributeString(string $name,string $value): void {$this->attrs[$name]=$value;}
    public function ReadAttributeInteger(string $name): int {return (int)$this->attrs[$name];}
    public function ReadAttributeBoolean(string $name): bool {return (bool)$this->attrs[$name];}
    public function ReadAttributeString(string $name): string {return (string)$this->attrs[$name];}
    public function RegisterVariableString(string $ident,string $name,array $presentation,int $pos): bool {
       $new=!array_key_exists($ident,$this->values);
       if($new)$this->values[$ident]='';
       return $new;
    }
    public function RegisterVariableInteger(string $ident,string $name,array $presentation,int $pos): bool {
        $new=!array_key_exists($ident,$this->values);
        if($new)$this->values[$ident]=0;
        return $new;
    }
    public function GetValue(string $name): mixed {return $this->values[$name];}
    public array $valueWrites=[], $buffers=[];
    public function SetValue(string $name,mixed $v): void {$this->valueWrites[]=[$name,$v];$this->values[$name]=$v;}
    public function SetBuffer(string $name,string $value): void {$this->buffers[$name]=$value;}
    public function GetBuffer(string $name): string {return $this->buffers[$name]??'';}
    public function RegisterTimer(string $name,int $time,string $callback): void {}
    public array $timerChanges=[];
    public function SetTimerInterval(string $name,int $time): void {$this->timerChanges[]=[$name,$time];}
    public function SetVisualizationType(int $type): void {}
    // Reale öffentliche Methode der IPSModuleStrict-Basisklasse. Schützt
    // gegen einen fatalen Klassenladefehler durch kollidierende Methodennamen.
    public function SetStatus(int $status): bool { return true; }
    public function UpdateVisualizationValue(string $value): bool {$this->sent[]=$value; return true;}
    public function SendDebug(string $name,string $data,int $fmt): void {}
    public function RegisterMessage(int $id,int $msg): void {$this->messages[$id]=$msg;}
    public function UnregisterMessage(int $id,int $msg): void {unset($this->messages[$id]);}
}
require __DIR__.'/../JVGaragentor/module.php';
if (!class_exists(JVGaragentor::class, false)) {
    throw new RuntimeException('Torsteuerungs-Klasse wurde nicht geladen');
}

require __DIR__.'/../JVAmpel/module.php';
$cnt=0;
function check(bool $ok,string $what): void {global $cnt;$cnt++;if(!$ok)throw new RuntimeException("FAIL $cnt: $what");}
function resetHardware(): void {
    $GLOBALS['simVars']=[];$GLOBALS['simActions']=[];
    mkVar(23120,0,false);mkVar(11571,0,false);mkVar(28550,0,true);mkVar(17585,0,true);
    mkVar(80001,0,false,false);mkVar(80002,0,true,false); // Start in Endlage ZU
    mkVar(46199,1,4);mkVar(29605,0,true);
    mkVar(17676,1,3);mkVar(16055,0,true);
    $GLOBALS['simLCNParents'] += [46199=>17732,29605=>17732,17676=>31076,16055=>31076];
    $GLOBALS['simWledInstances'] = [17732=>['InstanceStatus'=>102,'ConnectionID'=>90001],31076=>['InstanceStatus'=>102,'ConnectionID'=>90002],90001=>['InstanceStatus'=>102,'ConnectionID'=>0],90002=>['InstanceStatus'=>102,'ConnectionID'=>0]];
    $GLOBALS['simNoAction'] = [];
}
resetHardware();
$gate=new JVGaragentor();$gate->Create();$gate->props['EndOpenVariable']=80001;$gate->props['EndCloseVariable']=80002;$gate->ApplyChanges();
check($gate->values['Position']==='ZU','Initiale Endlage aus Sensor erkannt');
check($gate->values['Signal']===0,'Beim Start keine Schein-Nachleuchtzeit');
check($gate->attrs['SignalUntil']===0, 'Vorhandene Endlage beim Start bleibt neutral');
check($gate->props['MovementTimeoutSeconds']===120,'Maximaldauer 120 Sekunden');
check($gate->props['OpenHoldSeconds']===10 && $gate->props['CloseHoldSeconds']===5,'Einstellbare Nachleuchtzeiten 10/5 s');
check(!$gate->Command('AUF'),'Torsteuerung im Auslieferungszustand gesperrt');
check(count($GLOBALS['simActions'])===0,'Testmodus sendet nichts');
$gate->props['EnableControl']=true;
check($gate->Command('AUF'),'AUF senden');
check($gate->values['Position']==='LÄUFT AUF','Fahrzustand gesetzt');
check($gate->values['Signal']===1,'Gelbes Blinksignal bei AUF-Fahrt');
check($gate->attrs['SignalUntil']===0,'Bei Fahrt kein Nachleuchten aktiv');
check($GLOBALS['simActions'][0]===[23120,true],'Richtiges Relais O1');
check($gate->Command('AUF'),'doppelter AUF als Noop');
check(count($GLOBALS['simActions'])===1,'Keine doppelten Impulse');
check(!$gate->Command('ZU'),'Richtungswechsel ohne STOP gesperrt');
check(count($GLOBALS['simActions'])===1,'Sperre sendet nichts');
$GLOBALS['simVars'][23120]['value']=false; // Shelly Auto-OFF
$GLOBALS['simVars'][80002]['value']=false;
$GLOBALS['simVars'][80001]['value']=true;
$gate->Monitor();
check($gate->values['Position']==='AUF','Obere Endlage löst AUF aus');
check($gate->values['Signal']===2,'Obere Endlage -> Grün');
check($gate->attrs['SignalUntil']>=time()+9,'Grün leuchtet 10 Sekunden');
check($gate->Command('ZU'),'ZU senden');
check($gate->values['Signal']===3,'Rotes Blinksignal bei ZU-Fahrt');
check(end($GLOBALS['simActions'])===[11571,true],'O2 Impuls');
$GLOBALS['simVars'][11571]['value']=false;
check($gate->Command('STOP'),'STOP senden');
check(end($GLOBALS['simActions'])===[28550,false],'O3 Ausschalten als Stop');
check($gate->values['Position']==='AUF','STOP bei immer noch meldender Endlage bleibt AUF');
check($gate->values['Signal']===0,'STOP schaltet Anzeige sofort AUS, auch an Endlage');
$GLOBALS['simVars'][28550]['value']=true; // Shelly Auto-ON
$GLOBALS['simVars'][80001]['value']=false;
check($gate->Command('ZU'),'erneutes ZU nach Stop möglich');
$GLOBALS['simVars'][11571]['value']=false;
$gate->attrs['MovementStarted']=time()-200;
$gate->Monitor();
check($gate->values['Position']==='GESTOPPT','Laufzeitüberschreitung ohne Endlage');
check($gate->values['Signal']===0,'Timeout schaltet Ampelsignal AUS');
check($gate->values['Hinweis']!== '', 'Zeitüberschreitung dokumentiert');
check(!$gate->Command('AUF'),'Nach Timeout muss explizit STOP erfolgen');
check($gate->Command('STOP'),'STOP aus Zwischenposition');
$GLOBALS['simVars'][28550]['value']=true;
check($gate->values['Position']==='GESTOPPT','Zwischenposition bleibt GESTOPPT');
$GLOBALS['simVars'][80001]['value']=true;
$GLOBALS['simVars'][80002]['value']=true;
$gate->Monitor();
check($gate->values['Position']==='GESTOPPT','widersprüchliche Endlagen werden nicht bestätigt');
check(!$gate->Command('ZU'),'Torbewegung bei widersprüchlichen Endlagen gesperrt');
$GLOBALS['simVars'][80001]['value']=false;
$GLOBALS['simVars'][80002]['value']=true;
$gate->Monitor();
check($gate->values['Position']==='ZU','Endlage ZU nach Stopp erkannt');
check($gate->values['Signal']===4,'Endlage ZU zeigt rotes Nachleuchten nach Zwischenposition');
check($gate->attrs['SignalUntil']>=time()+4, 'Rot leuchtet fünf Sekunden nach tatsächlichem ZU-Ereignis');
$GLOBALS['simVars'][17585]['value']=false;
check(!$gate->Command('AUF'),'Offline-Sperre');
$GLOBALS['simVars'][17585]['value']=true;
$gate->props['EndOpenVariable']=0;
check(!$gate->Command('AUF'),'Sensorzuordnung fehlt - Sperre');
$gate->props['EndOpenVariable']=80001;
$gate->props['RelayOpenVariable']=11571;
check(!$gate->Command('AUF'),'gleiches Relais doppelt zugeordnet');
$gate->props['RelayOpenVariable']=23120;
$gate->props['EnableControl']=false;
check(!$gate->Command('ZU'),'Reset Testmodus verhindert Befehl');
$html=$gate->GetVisualizationTile();
check(str_contains($html,'data-jvg-command="AUF"')&&str_contains($html,'GESTOPPT'),'HTML-Kachel erzeugt');
check(!str_contains($html,'__JV_INITIAL__'),'HTML-Initialzustand eingefügt');
check(str_contains($html,'jvg-yellow-flash') && str_contains($html,'jvg-red-flash'), 'Statusfeld hat sanfte Blinkstile');
check(str_contains($html,'jvg-green') && str_contains($html,'jvg-red'), 'Statusfeld hat beide Nachleuchtfarben');
check(str_contains($html,'effectUntil') && str_contains($html, 'renderSignal'), 'Kachel kennt Zeitgrenze und lokales Ausblenden');
check(str_contains($html, 'blinkPeriodMs'), 'Kachel übernimmt konfigurierbare Blinkdauer');
check(str_contains($html,'"enabled":false'),'HTML-Kachel gesperrt');
check(str_contains($html, "b.dataset.jvgCommand === 'STOP'"), 'STOP-Taste bleibt bei Timeout-Sperre getrennt bedienbar');
// Nachleuchten endet, ohne den Positions-Text zu verändern.
$gate->props['EnableControl']=true;
$GLOBALS['simVars'][80001]['value']=true;
$GLOBALS['simVars'][80002]['value']=false;
$gate->Monitor();
check($gate->values['Position']==='AUF', 'Teststart für grüne Nachleuchtzeit');
$gate->attrs['SignalUntil']=time()-1;
$gate->Monitor();
check($gate->values['Position']==='AUF' && $gate->values['Signal']===0, 'Grün endet, AUF bleibt');
$GLOBALS['simVars'][80001]['value']=false;
$GLOBALS['simVars'][80002]['value']=true;
$gate->Monitor();
check($gate->values['Signal']===4, 'Neue Endlage ZU startet rotes Nachleuchten');
$gate->attrs['SignalUntil']=time()-1;
$gate->Monitor();
check($gate->values['Position']==='ZU' && $gate->values['Signal']===0, 'Rot endet, ZU bleibt');

// Konfigurationsänderung beeinflusst neue Endlagenereignisse.
$gate->props['OpenHoldSeconds']=3;
$GLOBALS['simVars'][80002]['value']=false;
$GLOBALS['simVars'][80001]['value']=true;
$gate->Monitor();
check($gate->values['Signal']===2 && $gate->attrs['SignalUntil']>=time()+2, 'Grün editierbar auf drei Sekunden');
$gate->props['CloseHoldSeconds']=0;
$GLOBALS['simVars'][80001]['value']=false;
$GLOBALS['simVars'][80002]['value']=true;
$gate->Monitor();
check($gate->values['Signal']===0 && $gate->values['Position']==='ZU','Rote Nachleuchtzeit darf 0 s sein');

// Die 120-s-Grenze gilt unabhängig davon, ob jemand größere Werte konfiguriert.
$gate->props['MovementTimeoutSeconds']=999;
$GLOBALS['simVars'][80002]['value']=false;
check($gate->Command('AUF'),'Fahrt bei maximalem Timeout 120 s');
$GLOBALS['simVars'][23120]['value']=false;
$gate->attrs['MovementStarted']=time()-121;
$gate->Monitor();
check($gate->values['Position']==='GESTOPPT' && $gate->values['Signal']===0, 'Auch bei 999-s-Einstellung nach 120 s Timeout');
check(!$gate->Command('ZU'), 'Timeout sperrt Weiterfahrt');
check($gate->Command('STOP'), 'STOP bei Timeout dennoch möglich');
$GLOBALS['simVars'][28550]['value']=true;
$gate->props['MovementTimeoutSeconds']=8;
check($gate->Command('ZU'),'Kürzerer Timeout kann eingestellt werden');
$GLOBALS['simVars'][11571]['value']=false;
$gate->attrs['MovementStarted']=time()-9;
$gate->Monitor();
check($gate->values['Position']==='GESTOPPT' && $gate->values['Signal']===0, '8-s-Timeout wirkt vor der globalen 120-s-Grenze');

$ampel=new JVAmpel();$ampel->Create();$ampel->props['UseLocalWatchdog']=false;$ampel->ApplyChanges();
check($ampel->values['AmpelStatus']==='Automatik AUS','Ampel standardmäßig gesperrt');
// Alle Gerätewerte sind der Simulation zufolge im WLED Master nur ein Preset-Signal.
mkVar(80004,1,0,false);
$ampel->props['SignalVariable']=80004;
$ampel->props['EnableAmpel']=true;
$ampel->props['RearPresetsVerified']=true;
$ampel->ApplyChanges();
check(end($GLOBALS['simActions'])===[29605,false],'Signal 0 stellt WLED AUS');
check($GLOBALS['simVars'][29605]['value']===false,'WLED aus bei Signal 0');
check($GLOBALS['simVars'][16055]['value']===false,'Auch WLED hinten bei Signal 0 aus');
foreach([1,2,3,4] as $preset){
    $GLOBALS['simVars'][80004]['value']=$preset;
    $ampel->MessageSink(time(),80004,VM_UPDATE,[]);
    check($GLOBALS['simVars'][46199]['value']===$preset,"Presetwert für Signal $preset");
    check($GLOBALS['simVars'][29605]['value']===true,'Preset schaltet WLED an');
    check($GLOBALS['simVars'][17676]['value']===$preset && $GLOBALS['simVars'][16055]['value']===true,'Hinten erhält denselben aktuellen Presetwert');
}
$old=count($GLOBALS['simActions']);
$ampel->Sync();
check(count($GLOBALS['simActions'])===$old,'Ampel spamt nicht bei gleichem Zustand');
$GLOBALS['simVars'][80004]['value']=0;
$ampel->Sync();
check($GLOBALS['simVars'][29605]['value']===false,'Nachleuchtzeit / Stopp => WLED aus');
$GLOBALS['simVars'][80004]['value']=3;
$ampel->Sync();
check($GLOBALS['simVars'][29605]['value']===true,'WLED startet erneut bei neuer Fahrt');
$GLOBALS['simVars'][80004]['value']=9;
$ampel->Sync();
check($GLOBALS['simVars'][29605]['value']===false,'Ungültiges Signal schaltet vorsorglich aus');
// Fehler hinten während Rot: vorne reagiert weiter, nach Reconnect nur neuer Sollzustand.
$GLOBALS['simVars'][80004]['value']=3;
$ampel->Sync();
$GLOBALS['simWledInstances'][90002]['InstanceStatus']=200;
$GLOBALS['simVars'][80004]['value']=0;
$ampel->Sync();
check(!$GLOBALS['simVars'][29605]['value'] && $GLOBALS['simVars'][16055]['value'],'Offline hinten: vorne aus, hinten tatsächlich unbekannt');
check(str_contains($ampel->values['AmpelStatus'],'Verbindung gestört'),'Fehler hinten sichtbar');
$GLOBALS['simWledInstances'][90002]['InstanceStatus']=102;
$ampel->Sync();
check(!$GLOBALS['simVars'][16055]['value'],'Reconnect schaltet veraltetes Rot hinten aus');
$GLOBALS['simVars'][80004]['value']=1;
$ampel->Sync();
$GLOBALS['simNoAction']=[17676];
$GLOBALS['simVars'][80004]['value']=4;
$ampel->Sync();
check(!$GLOBALS['simVars'][16055]['value'] && $GLOBALS['simVars'][46199]['value']===4,'Fehler beim Preset hinten: AUS statt altes Signal, vorne unabhängig');
$GLOBALS['simNoAction']=[];
$ampel->Sync();
check($GLOBALS['simVars'][17676]['value']===4 && $GLOBALS['simVars'][16055]['value'],'Fehler behoben: nur aktuelles Preset hinten');
$GLOBALS['simVars'][17585]['value']=false;
$ampel->Sync();
check(!$GLOBALS['simVars'][29605]['value'] && !$GLOBALS['simVars'][16055]['value'],'Tor-Shelly offline: beide AUS');
$GLOBALS['simVars'][17585]['value']=true;
$ampel->Sync();
check(!$GLOBALS['simVars'][29605]['value'],'Keine Reaktivierung des alten Torsignals nach Reconnect');
$GLOBALS['simVars'][80004]['value']=2;
$ampel->Sync();
check($GLOBALS['simVars'][46199]['value']===2 && $GLOBALS['simVars'][17676]['value']===2,'Neues Signal nach Reconnect wird übernommen');
$ampel->props['RearPresetsVerified']=false;
$ampel->Sync();
check(!$GLOBALS['simVars'][16055]['value'],'Ungeprüfte hintere Presets bleiben AUS');
$ampel->props['EnableAmpel']=false;
$old=count($GLOBALS['simActions']);$ampel->Sync();
check(count($GLOBALS['simActions'])===$old,'Ampel AUS sperrt Schalten');

/* Automatische Tor-Ampel-Verknüpfung: Instanz-IDs entstehen erst in Symcon. */
$GLOBALS['simGateInstances'] = [21001];
$GLOBALS['simGateSignals'] = [21001 => 80004];
$ampelAuto = new JVAmpel();
$ampelAuto->InstanceID = 21003;
$ampelAuto->Create();
$ampelAuto->props['UseLocalWatchdog']=false;
$ampelAuto->ApplyChanges();
check($ampelAuto->attrs['SubscribedVariable'] === 80004,
    'Einzige Torinstanz wird ohne manuelle Variable erkannt');
check(($ampelAuto->messages[80004] ?? null) === VM_UPDATE,
    'Automatische Signalvariable auf VM_UPDATE abonniert');
$form = json_decode($ampelAuto->GetConfigurationForm(), true);
check(is_array($form) && str_contains(json_encode($form, JSON_UNESCAPED_UNICODE), 'Automatisch: Torinstanz #21001'),
    'Formular zeigt automatisch ermittelte ID an');
$ampelAuto->props['EnableAmpel'] = true;
$GLOBALS['simVars'][80004]['value'] = 1;
$ampelAuto->ApplyChanges();
check($GLOBALS['simVars'][46199]['value'] === 1,
    'Automatische Ampelverknüpfung schaltet Preset 1');
$GLOBALS['simVars'][80004]['value'] = 3;
$ampelAuto->MessageSink(time(), 80004, VM_UPDATE, []);
check($GLOBALS['simVars'][46199]['value'] === 3,
    'Signaländerung aus automatisch abonnierter Variable verarbeitet');
$GLOBALS['simGateInstances'] = [];
$ampelAuto->Sync();
check($ampelAuto->attrs['SubscribedVariable'] === 0,
    'Bei entferntem Tor wird die automatische Verknüpfung aufgehoben');
check($GLOBALS['simVars'][29605]['value'] === false,
    'Verlust der Tor-Signalquelle schaltet WLED als Fehlersicherung aus');
$GLOBALS['simGateInstances'] = [21001, 21002];
$GLOBALS['simGateSignals'][21002] = 80005;
mkVar(80005, VARIABLETYPE_INTEGER, 0, false);
$ampelAuto->Sync();
check($ampelAuto->attrs['SubscribedVariable'] === 0,
    'Bei zwei Torinstanzen keine willkürliche Wahl');
$ampelAuto->props['SignalVariable'] = 80004;
$ampelAuto->Sync();
check($ampelAuto->attrs['SubscribedVariable'] === 80004,
    'Explizite Zuordnung hat Vorrang auch bei mehreren Toren');
$ampelAuto->props['SignalVariable'] = 123456;
$ampelAuto->Sync();
check($ampelAuto->attrs['SubscribedVariable'] === 0,
    'Ungültige manuelle ID führt nicht zu automatischem Fallback');
$ampelAuto->props['SignalVariable'] = 0;
$GLOBALS['simGateInstances'] = [21001];
$ampelAuto->Sync();
check($ampelAuto->attrs['SubscribedVariable'] === 80004,
    'Automatische Verbindung nach erneutem Auftauchen der Torinstanz wiederhergestellt');


// LCN-SKH-Codec: kurze, lange und Los-Telegramme je Tabelle und Taste.
check(JVLCNCodec::command('C',1,'KURZ') === '57 21 02','C1 kurz: SKH-Code 57 21 02');
check(JVLCNCodec::code('C',1,'KURZ') === '033002','C1 kurz: Host-String 033002');
check(JVLCNCodec::code('C',1,'LANG') === '033001','C1 lang: Host-String 033001');
check(JVLCNCodec::code('C',1,'LOS') === '033000','C1 los: Host-String 033000');
check(JVLCNCodec::code('C',2,'KURZ') === '034002','C2 kurz: Host-String 034002');
check(JVLCNCodec::code('A',8,'KURZ') === '008002','A8 kurz');
check(JVLCNCodec::code('B',3,'KURZ') === '019002','B3 kurz');
check(JVLCNCodec::code('D',8,'LANG') === '072001','D8 lang');
check(JVLCNCodec::code('A',9,'KURZ') === null,'Tastennummer 9 nicht in einzelner Tabelle');
check(JVLCNCodec::normalize('33002') === '033002','Host-Wert mit verlorener führender Null');
check(JVLCNCodec::normalize('033002') === '033002','Host-Wert String');
check(JVLCNCodec::normalize('Befehl 033002') === null,'Beliebige Eingaben abweisen');
check(JVLCNCodec::normalize('255002') === null,'Unbekannte SKH-Kennung abweisen');

// Die sichtbare Belegung aus LCN-PRO: C1 = SCHIEBETOR, C2 = GARAGENTOR.
resetHardware();
$GLOBALS['simLCNModules']=[5010]; // Beispiel M51 als gültig gewählte LCN Modul-Instanz
$GLOBALS['simLCNParents']=[80101=>5011,5011=>5010,5010=>0];
mkVar(80101,VARIABLETYPE_STRING,'033002',false);
foreach ([56511,32243,20465] as $id) {
    mkVar($id,VARIABLETYPE_BOOLEAN,$id===20465,false);
    $GLOBALS['simLCNParents'][$id]=46468;
}
$lcnGate = new JVGaragentor();
$lcnGate->Create();
$lcnGate->props['LCNGarageModule']=5010;
$lcnGate->props['LCNGarageHostVariable']=80101;
$lcnGate->props['LCNSchiebeModule']=5010;
$lcnGate->props['LCNSchiebeHostVariable']=80101;
$lcnGate->props['EndOpenVariable']=80001;
$lcnGate->props['EndCloseVariable']=80002;
$lcnGate->ApplyChanges();
check(($lcnGate->messages[80101] ?? 0) === VM_UPDATE,'Ein Host-Update wird für beide Tastenkanäle abonniert');
check($lcnGate->props['LCNGarageKey']===2 && $lcnGate->props['LCNSchiebeKey']===1,
    'Voreinstellung gemäß Screenshot: Garage C2, Schiebe C1');
check($lcnGate->props['LCNGarageEnabled'] === false &&
    $lcnGate->props['LCNSchiebeEnabled'] === false,'LCN-Tasten ab Werk deaktiviert');
$actionCount=count($GLOBALS['simActions']);
$scriptCount=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'033002'),'C1 kurz in Trockenphase');
check(count($GLOBALS['simActions']) === $actionCount &&
    count($GLOBALS['simScriptRuns']) === $scriptCount,'Trockenphase schaltet kein Tor');
check(str_contains($lcnGate->values['LCNActivity'],'TEST:'),'Trockenphase zeigt LCN-Diagnose');
$form=json_decode($lcnGate->GetConfigurationForm(),true);
check(is_array($form) && str_contains(json_encode($form), '57 21 02') &&
    str_contains(json_encode($form), '57 22 01'),'Formular zeigt passende SKH-Kommandos');

$lcnGate->props['LCNGarageEnabled']=true;
check(!$lcnGate->ProcessLCNInput(80101,'034001'),'LCN-Freigabe ersetzt Torfreigabe nicht');
$lcnGate->props['EnableControl']=true;
check($lcnGate->ProcessLCNInput(80101,'034001'),'C2 LANG öffnet Garagentor via Command');
check(end($GLOBALS['simActions']) === [23120,true],'LCN Garagentor verwendet O1 AUF');
$GLOBALS['simVars'][23120]['value']=false;
check(!$lcnGate->ProcessLCNInput(80101,'034001'),'Doppelt empfangenes LCN LANG ignoriert');
check(count($GLOBALS['simActions']) === $actionCount+1,'Keine doppelte Shelly-Auslösung');
check(!$lcnGate->ProcessLCNInput(80101,'033002'),'C1 bei abgeschaltetem Schiebetorkanal ohne Aktion');

$lcnGate->props['LCNSchiebeEnabled']=true;
check($lcnGate->ProcessLCNInput(80101,'033002'),'C1 KURZ startet Schiebetor ZU');
check(end($GLOBALS['simScriptRuns']) === 26612,'Schiebetor ZU über vorhandenes Skript');
foreach ([[false,true,true],[true,false,true],[true,true,true],[false,false,false]] as $signals) {
    foreach ([56511,32243,20465] as $i=>$id) $GLOBALS['simVars'][$id]['value']=$signals[$i];
    $lcnGate->attrs['LCNLastDispatch']='{}';
    check($lcnGate->ProcessLCNInput(80101,'033002'),'C1 KURZ bei Fahrt/unklarem Zustand akzeptiert STOP');
    check(end($GLOBALS['simScriptRuns'])===29055,'C1 KURZ bei Fahrt/unklarem Zustand sendet nur STOP');
}
$GLOBALS['simVars'][56511]['value']=false;
$GLOBALS['simVars'][32243]['value']=false;
$GLOBALS['simVars'][20465]['value']=true;
$GLOBALS['simLCNParents'][32243]=123;
$lcnGate->attrs['LCNLastDispatch']='{}';
check($lcnGate->ProcessLCNInput(80101,'033002') && end($GLOBALS['simScriptRuns'])===29055,'Falsche Rückmeldezuordnung sendet nur STOP');
$GLOBALS['simLCNParents'][32243]=46468;
$lcnGate->attrs['LCNLastDispatch']='{}';
check($lcnGate->ProcessLCNInput(80101,'033002') && end($GLOBALS['simScriptRuns'])===26612,'Nach Stillstand C1 KURZ wieder ZU');
check($lcnGate->ProcessLCNInput(80101,'033001'),'C1 LANG startet Schiebetor AUF');
check(end($GLOBALS['simScriptRuns']) === 12119,'Schiebetor AUF über vorhandenes Skript');
$oldRuns=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'033000'),'C1 LOS hat standardmäßig keine Aktion');
check(count($GLOBALS['simScriptRuns']) === $oldRuns,'LOS führt keine Torbefehle aus');
$lcnGate->props['LCNSchiebeRelease']='STOP';
check($lcnGate->ProcessLCNInput(80101,'033000'),'LOS kann unabhängig STOP zugeordnet werden');
check(end($GLOBALS['simScriptRuns']) === 29055,'Schiebetor STOP über vorhandenes Skript');
$lcnGate->props['LCNSchiebeRelease']='NONE';

$lcnGate->props['LCNSchiebeCloseScript']=0;
$oldRuns=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'033002'),'Fehlendes Schiebetor-Skript sperrt Befehl');
check(count($GLOBALS['simScriptRuns']) === $oldRuns,'Keine Auslösung bei fehlendem Skript');
$lcnGate->props['LCNSchiebeCloseScript']=26612;

$lcnGate->props['LCNSchiebeKey']=2;
$oldActions=count($GLOBALS['simActions']);$oldRuns=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'034002'),'Kollision gleiche Taste blockiert beide Tore');
check(count($GLOBALS['simActions']) === $oldActions &&
    count($GLOBALS['simScriptRuns']) === $oldRuns,'Mehrdeutigkeit löst keine Tore aus');
$lcnGate->props['LCNSchiebeKey']=1;

$GLOBALS['simLCNParents'][80101]=123;
$oldRuns=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'033002'),'Host-Variable von falschem Modul wird abgewiesen');
check(count($GLOBALS['simScriptRuns']) === $oldRuns,'Kein Torbefehl bei falscher Modulzuordnung');
$GLOBALS['simLCNParents'][80101]=5011;
check(!$lcnGate->ProcessLCNInput(98765,'033002'),'Unbekannte Quellvariable abweisen');
check(!$lcnGate->ProcessLCNInput(80101,'123abc'),'Fehlerhaftes Telegramm abweisen');

$lcnGate->props['LCNSchiebeEnabled']=false;
$oldRuns=count($GLOBALS['simScriptRuns']);
check(!$lcnGate->ProcessLCNInput(80101,'033001'),'Schiebetor LCNTaste separat abschaltbar');
check(count($GLOBALS['simScriptRuns'])===$oldRuns,'Abschaltung tatsächlich wirksam');
$lcnGate->props['LCNSchiebeHostVariable']=0;
$lcnGate->ApplyChanges();
check(($lcnGate->messages[80101]??0) === VM_UPDATE,
    'Abo bleibt bei nur einer von zwei gleichen Host-Quellen bestehen');
$lcnGate->props['LCNGarageHostVariable']=0;
$lcnGate->ApplyChanges();
check(!isset($lcnGate->messages[80101]),'Entfernte Host-Quelle wird abgemeldet');


/* Reales Screenshot-Setup M51: Kategorie 37682 -> Host-Kommando 30888 -> Befehl 35739. */
resetHardware();
$GLOBALS['simLCNModules'] = [30888];
$GLOBALS['simLCNParents'] = [35739 => 30888, 30888 => 37682, 37682 => 0];
mkVar(35739, VARIABLETYPE_STRING, '033002', false);
$realLCN = new JVGaragentor();
$realLCN->Create();
check($realLCN->props['LCNGarageModule'] === 30888 &&
    $realLCN->props['LCNSchiebeModule'] === 30888,
    'Neuanlage: beide LCN-Kanäle mit Host-Instanz 30888 vorbelegt');
check($realLCN->props['LCNGarageHostVariable'] === 35739 &&
    $realLCN->props['LCNSchiebeHostVariable'] === 35739,
    'Neuanlage: beide LCN-Kanäle mit Befehl 35739 vorbelegt');
$realLCN->ApplyChanges();
check(($realLCN->messages[35739] ?? 0) === VM_UPDATE,
    'Bekannte Host-Kommando-Variable wird automatisch abonniert');
check(!$realLCN->ProcessLCNInput(35739, '033002'),
    'Sicherer Trockenlauf: C1 kurz sendet noch keinen Torbefehl');
check(str_contains($realLCN->values['LCNActivity'], 'Schiebe') &&
    str_contains($realLCN->values['LCNActivity'], 'C1 KURZ'),
    'LCN-Diagnose erfasst physische C1-Kurzmeldung');
check($realLCN->props['LCNGarageEnabled'] === false &&
    $realLCN->props['LCNSchiebeEnabled'] === false,
    'LCN-M51-Voreinstellungen schalten keine Fahrbefehle frei');
$realLCN->props['LCNGarageModule'] = 0;
$realLCN->props['LCNSchiebeModule'] = 0;
$realLCN->props['LCNGarageHostVariable'] = 0;
$realLCN->props['LCNSchiebeHostVariable'] = 0;
$realLCN->ApplyChanges();
check(($realLCN->messages[35739] ?? 0) === VM_UPDATE,
    'Bestehende Instanz mit alten Nullwerten erkennt bekannte M51-Quelle automatisch');
check(!$realLCN->ProcessLCNInput(35739, '034001') &&
    str_contains($realLCN->values['LCNActivity'], 'C2 LANG'),
    'Automatische Nullwert-Vorbelegung erkennt auch C2 lang');
$GLOBALS['simLCNParents'][35739] = 1234;
$realLCN->ApplyChanges();
check(!isset($realLCN->messages[35739]),
    'Automatische Quellwahl fällt bei abweichender Elterninstanz sicher weg');
// Reales Shelly-Setup: beide bestätigten Eingänge statt Ausgangsstatus.
resetHardware();
$GLOBALS['simLCNParents'] = [23120=>22849,11571=>22849,28550=>22849,17585=>22849,13220=>22849,21923=>22849];
mkVar(13220, VARIABLETYPE_BOOLEAN, false, false);
mkVar(21923, VARIABLETYPE_BOOLEAN, true, false);
$realGate = new JVGaragentor();
$realGate->Create();
check($realGate->props['EndOpenVariable'] === 13220 && $realGate->props['EndCloseVariable'] === 21923,
    'Bestätigte Eingangsstatus-IDs bei Neuanlage vorbelegt');
$realGate->ApplyChanges();
check($realGate->values['Position'] === 'ZU' && $realGate->values['Signal'] === 0,
    'Realer Eingang ZU bei Start, ohne künstliches Nachleuchten');
$realGate->props['EndOpenVariable'] = 0;
$realGate->props['EndCloseVariable'] = 0;
$realGate->ApplyChanges();
check($realGate->values['Position'] === 'ZU','Alte Nullwerte: bestätigte Eingänge automatisch erkannt');
$GLOBALS['simVars'][23120]['value'] = true;
$realGate->Monitor();
check($realGate->values['Position'] === 'ZU','Ausgang AUF wird nicht als Endlage ausgewertet');
$GLOBALS['simVars'][23120]['value'] = false;
$GLOBALS['simVars'][21923]['value'] = false;
$realGate->Monitor();
check($realGate->values['Position'] === 'GESTOPPT','Zwischenposition ohne Fahrbefehl nicht als Endlage ausgegeben');
$GLOBALS['simVars'][13220]['value'] = true;
$realGate->Monitor();
check($realGate->values['Position'] === 'AUF' && $realGate->values['Signal'] === 2,
    'Realer SW2 ergibt AUF und Grün');
$realGate->attrs['SignalUntil'] = time()-1;
$realGate->Monitor();
check($realGate->values['Position'] === 'AUF' && $realGate->values['Signal'] === 0,
    'Nachleuchtzeit endet, AUF bleibt');
$GLOBALS['simVars'][13220]['value'] = false;
$GLOBALS['simVars'][21923]['value'] = true;
$realGate->Monitor();
check($realGate->values['Position'] === 'ZU' && $realGate->values['Signal'] === 4,
    'Realer SW1 ergibt ZU und Rot');
$realGate->props['EndOpenVariable'] = 23120;
$realGate->props['EnableControl'] = true;
$realGate->Monitor();
check($realGate->values['Position'] === 'GESTOPPT' && $realGate->values['Signal'] === 0,
    'Falsch eingetragener Relaisstatus ergibt keine Endlage');
$before = count($GLOBALS['simActions']);
check(!$realGate->Command('AUF') && count($GLOBALS['simActions']) === $before,
    'Relaisstatus als Endlage sperrt Fahrbefehl');
$realGate->props['EndOpenVariable'] = 21923;
$realGate->props['EndCloseVariable'] = 13220;
$realGate->Monitor();
check($realGate->values['Position'] === 'GESTOPPT' && !$realGate->Command('AUF'),
    'Vertauschte bekannte Endlagen sperren Fahrbefehl');
$realGate->props['EndOpenVariable'] = 0;
$realGate->props['EndCloseVariable'] = 0;
$GLOBALS['simLCNParents'][13220] = 999;
$realGate->Monitor();
check($realGate->values['Position'] === 'GESTOPPT' && !$realGate->Command('AUF'),
    'Keine automatische Zuordnung bei falscher Elterninstanz');
$GLOBALS['simLCNParents'][13220] = 22849;
$realGate->Monitor();
check($realGate->values['Position'] === 'ZU' && $realGate->values['Signal'] === 0,
    'Wiederhergestellte Zuordnung zeigt bestätigte Endlage ohne Schein-Nachleuchten');
// JSON-Watchdog: emulate WLED API (not actual firmware or LED timing).
class WdTestAmpel extends JVAmpel {
    public array $docs=[], $presets=[], $requests=[], $dropReads=[], $dropRenewals=[], $dropReleaseVerify=[], $ignoreRestore=[];
    public function initWd(): void {
        foreach (['front'=>'8c8c290df2ec','rear'=>'007007c90d6c'] as $side=>$mac) {
            $this->docs[$side]=['info'=>['ver'=>'0.15.0-b7','mac'=>$mac,'leds'=>['count'=>1,'bootps'=>0],'fs'=>['pmt'=>1]],'state'=>['on'=>false,'bri'=>255,'pl'=>-1,'nl'=>['on'=>false],'udpn'=>['send'=>false,'sgrp'=>0,'rgrp'=>0],'seg'=>[['id'=>0,'on'=>true,'frz'=>false,'col'=>[[120,100,80,0],[0,0,0,0],[0,0,0,0]],'fx'=>0,'sx'=>128,'ix'=>128,'pal'=>0]],'transition'=>7]];
            $this->presets[$side]=[];
        }
        foreach ([1=>[255,160,0,0],2=>[0,255,0,0],3=>[255,0,0,0],4=>[255,0,0,0]] as $i=>$col)
            $this->presets['front'][$i]=['on'=>true,'bri'=>255,'seg'=>[['id'=>0,'col'=>[$col,[0,0,0,0],[0,0,0,0]],'fx'=>in_array($i,[1,3])?2:0,'sx'=>128,'ix'=>128,'pal'=>0]]];
        $this->presets['rear'][250]=['n'=>'Existing user preset','on'=>true];
    }
    protected function WledHttp(array $requests): array {
        $this->requests[]=$requests; $r=[];
        foreach ($requests as $side=>$req) {
            if (!isset($this->docs[$side])) { $r[$side]=null; continue; }
            if ($req['path']==='/json/si') { if (($this->dropReads[$side]??0)>0) { $this->dropReads[$side]--; $r[$side]=null; } else $r[$side]=$this->docs[$side]; continue; }
            if ($req['path']==='/presets.json') { $r[$side]=$this->presets[$side]; continue; }
            $b=$req['body']; $s=&$this->docs[$side]['state'];
            if (($b['playlist']['ps']??null)===[] && isset($b['seg']) && ($this->ignoreRestore[$side]??0)>0) { $this->ignoreRestore[$side]--; $r[$side]=['success'=>true];unset($s);continue; }
            if (isset($b['transition'],$b['udpn']) && !isset($b['on'],$b['playlist'],$b['seg']) && ($this->dropReleaseVerify[$side]??0)>0) { $this->dropReleaseVerify[$side]--; $this->dropReads[$side]=1; }
            if (isset($b['playlist']) && !isset($b['seg']) && ($b['playlist']['ps']??[])!==[] && ($this->dropRenewals[$side]??0)>0) { $this->dropRenewals[$side]--; $r[$side]=null; unset($s); continue; }
            if (isset($b['psave'])) {
                $id=$b['psave']; $save=$b; unset($save['psave'],$save['o'],$save['bootps']);
                $this->presets[$side][$id]=$save; $this->docs[$side]['info']['fs']['pmt']++;
                if (isset($b['bootps'])) $this->docs[$side]['info']['leds']['bootps']=$b['bootps'];
            }
            foreach (['on','bri','seg','nl','udpn','transition'] as $k) if (isset($b[$k])) $s[$k]=$b[$k];
            if (isset($b['playlist'])) $s['pl']=$b['playlist']['ps']===[]?-1:0;
            $r[$side]=['success'=>true]; unset($s);
        }
        return $r;
    }
}
resetHardware(); mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$wd=new WdTestAmpel();$wd->Create();$wd->initWd();
$wd->props['SignalVariable']=80004;$wd->props['EnableAmpel']=true;$wd->ApplyChanges();
check($wd->attrs['WatchdogSetup']==='' && $wd->requests===[],'Idle startup does not provision or touch WLED');
$GLOBALS['simVars'][80004]['value']=2;$wd->Sync();
check($wd->attrs['WatchdogSetup']!=='','Automatische Watchdog-Einrichtung ohne Freigabe hinten');
check($wd->presets['rear'][250]['n']==='Existing user preset','Keine vorhandenen Presets überschrieben');
check($wd->docs['rear']['info']['leds']['bootps']!==0,'Boot-AUS eingerichtet');
$GLOBALS['simVars'][80004]['value']=0;$wd->Sync();
$GLOBALS['simVars'][80004]['value']=3;
$wd->requests=[];$wd->MessageSink(time(),80004,VM_UPDATE,[]);
check(count($wd->requests)===3&&isset($wd->requests[1]['front'],$wd->requests[1]['rear'])&&$wd->requests[0]['front']['path']==='/json/si'&&$wd->requests[1]['front']['path']==='/json/state','First signal snapshots both lights then parallel scene and phase');
check($wd->requests[1]['front']['body']['tb']===1008 && $wd->requests[2]['front']['body']['tb']===1008 && $wd->requests[2]['rear']['body']['tb']===1008,'Breathe startet auf berechneter heller Phase, auch nach AUS-Reset');
check(!isset($wd->requests[2]['front']['body']['playlist'])&&!isset($wd->requests[2]['front']['body']['seg']),'Phasenkorrektur verändert weder Effekt noch lokalen Watchdog');
check($wd->requests[1]['rear']['body']['playlist']['dur']===[50]&&$wd->requests[1]['rear']['body']['tt']===0,'Lokales Ablaufdatum und sofortiger Start');
$wd->Sync();
check(str_contains($wd->values['AmpelStatus'],'synchron'),'Beide echten Szenenparameter abgeglichen');
$wd->docs['rear']['state']['seg'][0]['fx']=0;
$wd->Sync();
check(!$wd->docs['front']['state']['on']&&!$wd->docs['rear']['state']['on'],'Abweichender Effekt führt zu AUS auf beiden Seiten');
$wd->Sync();
check($wd->docs['rear']['state']['seg'][0]['fx']===2,'Aktuelle Szene nach Abweichung korrigiert');
$GLOBALS['simVars'][80004]['value']=0;
$wd->Sync();
check(!$wd->docs['front']['state']['on']&&!$wd->docs['rear']['state']['on'],'Signal 0 schaltet beide ab');
$wd->requests=[];$wd->CheckSignal();
check(count($wd->requests)===0,'Schneller lokaler Signalcheck erzeugt im Ruhezustand keinen WLED-Verkehr');
$GLOBALS['simVars'][80004]['value']=1;
$wd->CheckSignal();
check(isset($wd->requests[1]['front']['body']['seg'])&&$wd->requests[1]['front']['body']['seg'][0]['col'][0]===[255,160,0,0],'Lokaler 250-ms-Fallback startet gelbe Fahrt auch ohne VM_UPDATE');
$GLOBALS['simVars'][80004]['value']=2;
$wd->requests=[];$wd->CheckSignal();
check(count($wd->requests)===1&&!isset($wd->requests[0]['front']['body']['tb']),'Endlage Grün unverzögert statisch ohne Phasenkorrektur');
$GLOBALS['simVars'][80004]['value']=0;
$wd->Sync();
// One-time commissioning of existing garage only, no movement during update.
resetHardware();
$GLOBALS['simLCNModules']=[30888];
$GLOBALS['simLCNParents']=[35739=>30888,30888=>37682,37682=>0,23120=>22849,11571=>22849,28550=>22849,17585=>22849,13220=>22849,21923=>22849];
mkVar(35739,VARIABLETYPE_STRING,'034001',false);
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
$commission=new JVGaragentor();$commission->InstanceID=15957;$commission->Create();$commission->props['MotionFeedbackEnabled']=false;
$commission->props['EnableControl']=true;$commission->props['EndOpenVariable']=0;$commission->props['EndCloseVariable']=0;
$commission->props['RequireEndStops']=false;$commission->props['LCNSchiebeEnabled']=true;
$commission->ApplyChanges();
check($commission->LCNCommissionReady(),'Bekannte bestehende Garage in Endlage darf C2 einmalig freigeben');
check(count($GLOBALS['simActions'])===0,'Update sendet keinen Torbefehl und spielt altes LCN-Telegramm nicht erneut ab');
$GLOBALS['simVars'][28550]['value']=false;
check(!$commission->LCNCommissionReady(),'Keine Freigabe bei STOP-Relais AUS');
$GLOBALS['simVars'][28550]['value']=true;
$GLOBALS['simVars'][17585]['value']=false;
check(!$commission->LCNCommissionReady(),'Keine Freigabe bei Shelly offline');
$GLOBALS['simVars'][17585]['value']=true;
$commission->props['EnableControl']=false;
check(!$commission->LCNCommissionReady(),'Masterfreigabe wird nicht umgangen');
$commission->props['EnableControl']=true;
$commission->props['LCNSchiebeKey']=2;
check(!$commission->LCNCommissionReady(),'Keine Freigabe bei C2-Kollision');
$commission->props['LCNSchiebeKey']=1;
$commission->InstanceID=12345;
check(!$commission->LCNCommissionReady(),'Keine automatische Freigabe auf fremder Instanz');
$commission->InstanceID=15957;
// Simulate external timer applying the verified settings.
$commission->props['EndOpenVariable']=13220;$commission->props['EndCloseVariable']=21923;
$commission->props['RequireEndStops']=true;$commission->props['LCNGarageEnabled']=true;
$commission->ApplyChanges();
check($commission->attrs['LCNCommissionDone127'],'Einmalige Migration nach Übernahme abgeschlossen');
check($commission->props['LCNSchiebeEnabled']===true,'Bestehende Schiebetorfreigabe unverändert');
check($commission->ProcessLCNInput(35739,'034001')&&end($GLOBALS['simActions'])===[23120,true],'C2 LANG nutzt unverändert reguläre AUF-Steuerung');
$commission->props['LCNGarageEnabled']=false;$commission->ApplyChanges();
check(!$commission->LCNCommissionReady(),'Nach manueller Deaktivierung keine erneute automatische Freigabe');
// Regression: actual C2 telegram must be used, not a subsequent LOS in the variable.
// Also correct stored output IDs as end stops on the specifically verified garage.
resetHardware();
$GLOBALS['simLCNModules']=[30888];
$GLOBALS['simLCNParents']=[35739=>30888,30888=>37682,37682=>0,23120=>22849,11571=>22849,28550=>22849,17585=>22849,13220=>22849,21923=>22849];
mkVar(35739,VARIABLETYPE_STRING,'034000',false);
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
$repair=new JVGaragentor();$repair->InstanceID=15957;$repair->Create();$repair->props['MotionFeedbackEnabled']=false;
$repair->props['EnableControl']=true;$repair->props['EndOpenVariable']=23120;$repair->props['EndCloseVariable']=11571;
$repair->ApplyChanges();
check($repair->values['Position']==='ZU','Bekannte Status-Verwechslung korrigiert: Endlage aus Eingangsstatus');
check($repair->LCNCommissionReady(),'Alte Status-IDs verhindern C2-Migration nicht mehr');
check(count($GLOBALS['simActions'])===0,'Korrektur erzeugt keine Torfahrt');
$repair->props['LCNGarageEnabled']=true;$repair->props['EndOpenVariable']=13220;$repair->props['EndCloseVariable']=21923;
$repair->messages=[];$repair->ApplyChanges();
check(($repair->messages[35739]??0)===VM_UPDATE,'Verlorene Host-Registrierung beim Update erneut aufgebaut');
$repair->MessageSink(time(),35739,VM_UPDATE,['034001',true,'034000']);
check(end($GLOBALS['simActions'])===[23120,true],'C2 LANG wird aus Ereigniswert verarbeitet obwohl String schon LOS enthält');
$before=count($GLOBALS['simActions']);
$repair->MessageSink(time(),35739,VM_UPDATE,['034000',true,'034001']);
check(count($GLOBALS['simActions'])===$before,'C2 LOS löst weiterhin nichts aus');
$repair->MessageSink(time(),35739,VM_UPDATE,[]);
check(count($GLOBALS['simActions'])===$before,'Fehlende Ereignisdaten spielen keinen gespeicherten Befehl ab');
$other=new JVGaragentor();$other->Create();$other->props['EndOpenVariable']=23120;$other->props['EndCloseVariable']=11571;$other->props['EnableControl']=true;$other->ApplyChanges();
check(!$other->Command('AUF'),'Fremde Instanz mit Status statt Eingangsstatus bleibt gesperrt');

// EM 172: exercise actual Symcon variables and VM_UPDATE messages.
class MotionTestGate extends JVGaragentor {
    public function feedback(bool $up, bool $down, bool $online=true): void {
        $GLOBALS['simVars'][36019]['value']=$up;
        $GLOBALS['simVars'][41452]['value']=$down;
        $GLOBALS['simVars'][53400]['value']=$online;
    }
    public function event(int $id): void {
        $this->MessageSink(time(),$id,VM_UPDATE,[GetValueBoolean($id),true]);
    }
}
resetHardware();
$GLOBALS['simLCNModules']=[30888];
$GLOBALS['simLCNParents']=[35739=>30888,30888=>37682,37682=>0,23120=>22849,11571=>22849,28550=>22849,17585=>22849,13220=>22849,21923=>22849];
mkVar(35739,VARIABLETYPE_STRING,'034002',false);
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);
mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
$GLOBALS['simLCNModules'][]=14386;
$GLOBALS['simLCNParents'] += [36019=>14386,41452=>14386,53400=>14386];
mkVar(36019,VARIABLETYPE_BOOLEAN,false,false);
mkVar(41452,VARIABLETYPE_BOOLEAN,false,false);
mkVar(53400,VARIABLETYPE_BOOLEAN,true,false);
$m=new MotionTestGate();$m->InstanceID=15957;$m->Create();
$m->props['EnableControl']=true;$m->props['LCNGarageEnabled']=true;
$m->feedback(false,false);$m->ApplyChanges();
check($m->props['MotionFeedbackEnabled']===true &&
    $m->props['MotionOpenVariable']===36019 && $m->props['MotionCloseVariable']===41452 &&
    $m->props['MotionOnlineVariable']===53400 && $m->props['MotionLCNShortStop']===true,'Migration: confirmed Symcon IDs preconfigured');
foreach ([36019,41452,53400,13220,21923,17585,35739] as $id)
    check(($m->messages[$id]??0)===VM_UPDATE,'Event subscription #'.$id);
$m->messages=[];$m->ApplyChanges();
check(($m->messages[36019]??0)===VM_UPDATE && ($m->messages[35739]??0)===VM_UPDATE,'Reapply restores motion and LCN events');
check($m->values['Position']==='ZU' && $m->values['Signal']===0 && count($GLOBALS['simActions'])===0,'Startup idle no replay/no relay');
$m->feedback(true,false);$m->event(36019);
check($m->values['Position']==='LÄUFT AUF' && $m->values['Signal']===1,'External AUF even while departing end contact remains on');
check(count($GLOBALS['simActions'])===0,'External motion detected without relay command');
$motionSnapshot=json_decode(end($m->sent),true);
check($motionSnapshot['effectUntil']>=time()+3 && $motionSnapshot['effectUntil']<=time()+4,
    'Kachel gets a renewable short deadline for real motion, not zero');
$GLOBALS['simVars'][21923]['value']=false;
check($m->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[28550,false],'C2 short during external opening sends STOP');
check($m->values['Signal']===1,'STOP command not mistaken for actual standstill');
$GLOBALS['simVars'][28550]['value']=true;
$m->feedback(false,false);$m->event(36019);
check($m->values['Signal']===1 && !$m->attrs['MotionFeedbackOK'],'Short all-off transition retains moving indication but blocks driving');
$m->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$m->Monitor();
check($m->values['Position']==='GESTOPPT' && $m->values['Signal']===0,'Actual intermediate stop');
$m->attrs['LCNLastDispatch']='{}';
check($m->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[11571,true],'C2 short at standstill sends close');
check($m->values['Signal']===0,'No optimistic movement after accepted command');
$GLOBALS['simVars'][11571]['value']=false;
$m->attrs['LCNLastDispatch']='{}';
check($m->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[28550,false],'Short while command pending sends STOP');
$GLOBALS['simVars'][28550]['value']=true;
$m->feedback(false,true);$m->event(41452);
check($m->values['Position']==='LÄUFT ZU' && $m->values['Signal']===3,'External ZU signal');
$m->attrs['LCNLastDispatch']='{}';
check($m->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[28550,false],'C2 short during external closing sends STOP');
$GLOBALS['simVars'][28550]['value']=true;
$m->feedback(true,false);$m->event(36019);
check($m->values['Signal']===1,'External reversal from closing to opening');
$m->attrs['MovementStarted']=time()-130;$m->Monitor();
check($m->values['Signal']===1 && $m->attrs['NeedsStop'],'Timeout does not fake stop while motion proven');
$motionSnapshot=json_decode(end($m->sent),true);
check($motionSnapshot['effectUntil']>=time()+3,'Kachel remains lit even after movement timeout if feedback still valid');
$m->feedback(false,false);$GLOBALS['simVars'][13220]['value']=true;$m->event(13220);
check($m->values['Position']==='AUF' && $m->values['Signal']===2,'End AUF green after external drive');
$m->attrs['SignalUntil']=time()-1;$m->Monitor();
check($m->values['Signal']===0 && $m->values['Position']==='AUF','Existing hold time retained');
$GLOBALS['simVars'][13220]['value']=false;
$m->feedback(false,true);$m->event(41452);$m->feedback(false,false);$GLOBALS['simVars'][21923]['value']=true;$m->event(21923);
check($m->values['Signal']===4 && $m->values['Position']==='ZU','End ZU red after external drive');
$GLOBALS['simVars'][21923]['value']=false;
$m->feedback(true,true);$m->Monitor();
check(!$m->attrs['MotionFeedbackOK'] && $m->values['Signal']===0,'Conflicting feedback disables amp signal');
$before=count($GLOBALS['simActions']);
check(!$m->Command('ZU') && count($GLOBALS['simActions'])===$before,'Invalid feedback blocks movement');
$m->attrs['LCNLastDispatch']='{}';
check($m->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[28550,false],'Short with invalid feedback only sends STOP');
$GLOBALS['simVars'][28550]['value']=true;
$GLOBALS['simVars'][53400]['value']=false;$m->event(53400);
check(!$m->attrs['MotionFeedbackOK'] && $m->values['Signal']===0,'Lost i4 cannot display stale movement or green');
$m->feedback(false,true);$m->event(41452);
check($m->attrs['MotionFeedbackOK'] && $m->values['Signal']===3,'Recovery during motion restores signal');
$GLOBALS['simLCNParents'][36019]=999;$m->Monitor();
check(!$m->attrs['MotionFeedbackOK'],'Wrong parent rejected');
$GLOBALS['simLCNParents'][36019]=14386;
$m->props['MotionOpenVariable']=41452;$m->props['MotionCloseVariable']=36019;$m->Monitor();
check(!$m->attrs['MotionFeedbackOK'],'Known directions cannot be swapped');
$m->props['MotionOpenVariable']=36019;$m->props['MotionCloseVariable']=41452;
$m->props['MotionOnlineVariable']=36019;$m->Monitor();
check(!$m->attrs['MotionFeedbackOK'],'Duplicate online variable rejected');
$m->props['MotionOnlineVariable']=53400;
unset($GLOBALS['simVars'][36019]);$m->Monitor();
check(!$m->attrs['MotionFeedbackOK'],'Missing variable is not standstill');
mkVar(36019,VARIABLETYPE_BOOLEAN,false,false);
$m->ApplyChanges();
$m->feedback(false,false);$m->event(36019);$m->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$m->Monitor();$m->attrs['LCNLastDispatch']='{}';
$GLOBALS['simVars'][28550]['value']=false;
$before=count($GLOBALS['simActions']);
check(!$m->Command('AUF') && count($GLOBALS['simActions'])===$before,'No drive while STOP contact open');
$GLOBALS['simVars'][28550]['value']=true;
check($m->ProcessLCNInput(35739,'034001') && end($GLOBALS['simActions'])===[23120,true],'C2 long unchanged: AUF');


// End-to-end simulated path from EM172 feedback through existing watchdog
// to the actual color/effect JSON on both WLED controllers.
$GLOBALS['simVars'][23120]['value']=false;
$m->attrs['MotionPendingUntil']=0;
$m->feedback(false,false);$m->event(36019);
mkVar(80004,VARIABLETYPE_INTEGER,(int)$m->values['Signal'],false);
$motionAmpel=new WdTestAmpel();$motionAmpel->Create();$motionAmpel->initWd();
$motionAmpel->props['SignalVariable']=80004;$motionAmpel->props['EnableAmpel']=true;
$motionAmpel->ApplyChanges();$motionAmpel->Sync();
function publishMotionSignal(MotionTestGate $gate, WdTestAmpel $ampel): void {
    $GLOBALS['simVars'][80004]['value']=(int)$gate->values['Signal'];
    $ampel->MessageSink(time(),80004,VM_UPDATE,[]);
}
function checkMotionScene(WdTestAmpel $ampel,array $color,bool $pulse,string $name): void {
    foreach (['front','rear'] as $side) {
        $state=$ampel->docs[$side]['state'];
        $seg=$state['seg'][0]??[];
        check($state['on']===true && ($seg['col'][0]??null)===$color &&
            ($pulse ? ($seg['fx']??0)!==0 : ($seg['fx']??-1)===0),$name.' '.$side);
    }
}
$m->feedback(true,false);$m->event(36019);publishMotionSignal($m,$motionAmpel);
checkMotionScene($motionAmpel,[255,160,0,0],true,'EM172 AUF yellow pulse');
$m->feedback(false,false);$GLOBALS['simVars'][13220]['value']=true;$m->event(13220);publishMotionSignal($m,$motionAmpel);
checkMotionScene($motionAmpel,[0,255,0,0],false,'End AUF green');
$GLOBALS['simVars'][13220]['value']=false;
$m->feedback(false,true);$m->event(41452);publishMotionSignal($m,$motionAmpel);
checkMotionScene($motionAmpel,[255,0,0,0],true,'EM172 ZU red pulse');
$m->feedback(false,false);$GLOBALS['simVars'][21923]['value']=true;$m->event(21923);publishMotionSignal($m,$motionAmpel);
checkMotionScene($motionAmpel,[255,0,0,0],false,'End ZU red');
$GLOBALS['simVars'][21923]['value']=false;
$m->feedback(true,false);$m->event(36019);publishMotionSignal($m,$motionAmpel);
$GLOBALS['simVars'][53400]['value']=false;$m->event(53400);publishMotionSignal($m,$motionAmpel);
check(!$motionAmpel->docs['front']['state']['on']&&!$motionAmpel->docs['rear']['state']['on'],'Feedback loss disables both WLED controllers');
$m->feedback(true,false);$m->event(36019);publishMotionSignal($m,$motionAmpel);
checkMotionScene($motionAmpel,[255,160,0,0],true,'Feedback recovered');
$m->feedback(false,false);$m->event(36019);$m->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$m->Monitor();publishMotionSignal($m,$motionAmpel);
check(!$motionAmpel->docs['front']['state']['on']&&!$motionAmpel->docs['rear']['state']['on'],'Confirmed intermediate stop disables both WLED');


// Selectable alternate instance and event resubscription, without changing existing relay/LCN mappings.
$GLOBALS['simLCNModules'][]=14387;
$GLOBALS['simLCNParents'] += [80101=>14387,80102=>14387,80103=>14387];
mkVar(80101,VARIABLETYPE_BOOLEAN,true,false);mkVar(80102,VARIABLETYPE_BOOLEAN,false,false);mkVar(80103,VARIABLETYPE_BOOLEAN,true,false);
$m->props['MotionOpenVariable']=80101;$m->props['MotionCloseVariable']=80102;$m->props['MotionOnlineVariable']=80103;
$before=count($GLOBALS['simActions']);$m->ApplyChanges();
check($m->values['Signal']===1 && !isset($m->messages[36019]) && isset($m->messages[80101]),'Selectable mapping and subscriptions replace old ones');
check(count($GLOBALS['simActions'])===$before && isset($m->messages[35739]),'Changing mapping does not send movement or lose LCN');
$GLOBALS['simVars'][80103]['value']=false;$m->event(80103);
check(!$m->attrs['MotionFeedbackOK']&&$m->values['Signal']===0,'Selected online event handles outage');
$m->props['MotionFeedbackEnabled']=false;$m->ApplyChanges();
check(!isset($m->messages[80101])&&isset($m->messages[35739]),'Disable removes motion events only');


// Recreated Pro 3 output variables: upgrade existing configuration with obsolete IDs.
resetHardware();
$GLOBALS['simLCNModules']=[30888,14386,22849];
$GLOBALS['simLCNParents']=[35739=>30888,30888=>37682,37682=>0,23120=>22849,11571=>22849,28550=>22849,17585=>22849,13220=>22849,21923=>22849,36019=>14386,41452=>14386,53400=>14386];
mkVar(35739,VARIABLETYPE_STRING,'034002',false);
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
mkVar(36019,VARIABLETYPE_BOOLEAN,false,false);mkVar(41452,VARIABLETYPE_BOOLEAN,false,false);mkVar(53400,VARIABLETYPE_BOOLEAN,true,false);
$upgrade=new JVGaragentor();$upgrade->InstanceID=15957;$upgrade->Create();
check($upgrade->props['RelayOpenVariable']===23120 && $upgrade->props['RelayCloseVariable']===11571 && $upgrade->props['RelayStopVariable']===28550,'New relay defaults');
$upgrade->props['RelayOpenVariable']=44228;$upgrade->props['RelayCloseVariable']=56652;$upgrade->props['RelayStopVariable']=55944;
$upgrade->props['EnableControl']=true;$upgrade->props['LCNGarageEnabled']=true;
$upgrade->ApplyChanges();
check($upgrade->RelayMigrationReady(),'Legacy missing output IDs qualify for automatic migration');
check(count($GLOBALS['simActions'])===0,'Migration does not send relay actions');
check(!$upgrade->Command('AUF'),'Old invalid IDs block commands until migration');
$GLOBALS['simVars'][36019]['value']=true;check(!$upgrade->RelayMigrationReady(),'No automatic migration during actual motion');
$GLOBALS['simVars'][36019]['value']=false;
$GLOBALS['simVars'][28550]['value']=false;check(!$upgrade->RelayMigrationReady(),'No migration with open STOP contact');
$GLOBALS['simVars'][28550]['value']=true;
$GLOBALS['simLCNParents'][23120]=12345;check(!$upgrade->RelayMigrationReady(),'Wrong parent rejects migration');
$GLOBALS['simLCNParents'][23120]=22849;
$upgrade->props['RelayOpenVariable']=98765;check(!$upgrade->RelayMigrationReady(),'Manual unrelated mapping not overwritten');
$upgrade->props['RelayOpenVariable']=44228;
mkVar(44228,VARIABLETYPE_BOOLEAN,false);check(!$upgrade->RelayMigrationReady(),'Existing old object prevents automatic remap');unset($GLOBALS['simVars'][44228]);
$upgrade->InstanceID=12345;check(!$upgrade->RelayMigrationReady(),'Other instance not migrated');$upgrade->InstanceID=15957;
check($upgrade->RelayMigrationReady(),'Known safe mapping again qualifies');
$upgrade->props['RelayOpenVariable']=23120;$upgrade->props['RelayCloseVariable']=11571;$upgrade->props['RelayStopVariable']=28550;
$upgrade->ApplyChanges();
check(!$upgrade->RelayMigrationReady() && count($GLOBALS['simActions'])===0,'After configuration write migration is done without replay');
check($upgrade->Command('AUF') && end($GLOBALS['simActions'])===[23120,true],'New O1 used');
$GLOBALS['simVars'][23120]['value']=false;$GLOBALS['simVars'][36019]['value']=true;$upgrade->Monitor();
check($upgrade->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[28550,false],'New O3 used for actual motion STOP');
$GLOBALS['simVars'][28550]['value']=true;$GLOBALS['simVars'][36019]['value']=false;$GLOBALS['simVars'][21923]['value']=false;$upgrade->Monitor();$upgrade->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$upgrade->Monitor();$upgrade->attrs['LCNLastDispatch']='{}';
check($upgrade->ProcessLCNInput(35739,'034002') && end($GLOBALS['simActions'])===[11571,true],'New O2 used at standstill');


// One-time cosmetic change: all 12 known variables, no actions or ID changes.
resetHardware();
$GLOBALS['simLCNModules']=[22849,14386,30888];
$GLOBALS['simLCNParents']=[23120=>22849,11571=>22849,28550=>22849,13220=>22849,21923=>22849,17585=>22849,11135=>22849,34580=>22849,36019=>14386,41452=>14386,53400=>14386,41315=>14386,35739=>30888,30888=>37682,37682=>0];
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
mkVar(36019,VARIABLETYPE_BOOLEAN,false,false);mkVar(41452,VARIABLETYPE_BOOLEAN,false,false);mkVar(53400,VARIABLETYPE_BOOLEAN,true,false);
mkVar(11135,VARIABLETYPE_STRING,'192.168.103.73',false);mkVar(34580,VARIABLETYPE_STRING,'',false);mkVar(41315,VARIABLETYPE_STRING,'192.168.103.93',false);
mkVar(35739,VARIABLETYPE_STRING,'034002',false);
$names=[23120=>'Relais AUF (O1)',11571=>'Relais ZU (O2)',28550=>'Relais STOPP (O3)',13220=>'Endlage AUF (SW2)',21923=>'Endlage ZU (SW1)',17585=>'Erreichbar – Torsteuerung',11135=>'WLAN-IP-Adresse',34580=>'Ethernet-IP-Adresse',36019=>'Öffnungsfahrt (SW1)',41452=>'Schließfahrt (SW2)',53400=>'Erreichbar – Fahrtrichtung',41315=>'WLAN-IP-Adresse'];
$before=$GLOBALS['simVars'];
$foreign=new JVGaragentor();$foreign->InstanceID=12345;$foreign->Create();$foreign->ApplyChanges();
check($GLOBALS['simVars']===$before,'Other instance never renames Shelly variables');
$rename=new JVGaragentor();$rename->InstanceID=15957;$rename->Create();
$GLOBALS['simLCNParents'][41315]=999;
$rename->ApplyChanges();
check(IPS_GetName(41315)==='Standardname','Wrong parent skipped');
$GLOBALS['simLCNParents'][41315]=14386;$rename->ApplyChanges();
foreach($names as $id=>$name) check(IPS_GetName($id)===$name,'Expected display name #'.$id);
$after=$GLOBALS['simVars'];
foreach($after as &$entry) unset($entry['name']);unset($entry);
check($before===$after,'Names do not modify any variable ID, value, type or action');
check(count($GLOBALS['simActions'])===0,'Rename sends no relay commands');
check(count(json_decode($rename->attrs['ShellyNames113'],true))===12,'All successful renames recorded');
IPS_SetName(23120,'Mein manueller Name');$rename->ApplyChanges();
check(IPS_GetName(23120)==='Mein manueller Name','Later manual name stays unchanged');


// Watchdog regression: yellow keeps its phase on isolated read/renewal loss.
// The existing 5s lease remains unchanged; no scene or OFF command on retry.
resetHardware();mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$stable=new WdTestAmpel();$stable->Create();$stable->initWd();
$stable->props['SignalVariable']=80004;$stable->props['EnableAmpel']=true;
$stable->ApplyChanges();$stable->Sync();
$GLOBALS['simVars'][80004]['value']=1;$stable->MessageSink(time(),80004,VM_UPDATE,[]);
$stable->Sync();$stable->requests=[];$stable->dropReads['front']=1;
$stable->Sync();
check($stable->attrs['WatchdogRetryCount']===1 && $stable->attrs['WatchdogLastSignal']===1,'Isolated GET timeout does not restart yellow');
check(count($stable->requests)===1 && $stable->docs['front']['state']['on'] && $stable->docs['rear']['state']['on'],'Read timeout has no POST/OFF');
$stable->requests=[];$stable->Sync();
check($stable->attrs['WatchdogRetryCount']===0 && count($stable->requests)===2,'Verified retry renews lease');
foreach($stable->requests[1] as $req) check(!isset($req['body']['seg'],$req['body']['tb']) && !array_key_exists('seg',$req['body']) && !array_key_exists('tb',$req['body']) && $req['body']['np']===false,'Renewal has no scene or phase reset');
$stable->attrs['WatchdogLastSent']=time()-2;$stable->dropRenewals['rear']=1;$stable->requests=[];$stable->Sync();
check($stable->attrs['WatchdogRetryCount']===1 && $stable->docs['front']['state']['on'] && $stable->docs['rear']['state']['on'],'Single lease ACK failure does not force both off');
$stable->Sync();check($stable->attrs['WatchdogRetryCount']===0,'Renewal retried successfully');
$stable->dropReads['front']=2;$stable->Sync();$stable->Sync();
check(!$stable->docs['front']['state']['on']&&!$stable->docs['rear']['state']['on'],'Second unanswered read fails dark');
check(str_contains($stable->values['AmpelDiagnose'],'Verbindung/Identität gestört'),'Failure retained in diagnostic history');
$stable->Sync();$stable->Sync();$stable->Sync();
check($stable->docs['front']['state']['on']&&$stable->docs['rear']['state']['on'],'Recovery after verified reinitialization');
$stable->docs['front']['state']['seg'][0]['col'][0]=[255,160,0];
$stable->Sync();check($stable->docs['front']['state']['on'],'Equivalent RGB and RGBW zero are not mismatch');
$stable->docs['front']['state']['seg'][0]['col'][0]=[255,0,0,0];$stable->Sync();
check(!$stable->docs['front']['state']['on']&&!$stable->docs['rear']['state']['on'],'Real wrong color still fails dark immediately');
check(str_contains($stable->values['AmpelDiagnose'],'Segment col'),'Exact discrepancy logged');
$stable->Sync();$stable->Sync();
$stable->dropReads['rear']=1;$stable->attrs['WatchdogLeaseAtText']=sprintf('%.0f',microtime(true)*1000-4000);$stable->Sync();
check(!$stable->docs['front']['state']['on'],'No retry outside remaining lease budget');
$stable->Sync();$stable->Sync();$stable->Sync();
$stable->dropReads['front']=1;$GLOBALS['simVars'][80004]['value']=0;$stable->Sync();
check(!$stable->docs['rear']['state']['on'] && $stable->attrs['WatchdogSavedLighting']!=='','On release, reachable side restored immediately and unavailable side pending');
$stable->Sync();
check(!$stable->docs['front']['state']['on']&&!$stable->docs['rear']['state']['on']&&$stable->attrs['WatchdogSavedLighting']==='','Release completes on first successful retry without further lease renewal');
// Same fault scenario for red: unchanged signal and renewal must not replay its scene.
resetHardware();mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$red=new WdTestAmpel();$red->Create();$red->initWd();
$red->props['SignalVariable']=80004;$red->props['EnableAmpel']=true;
$red->ApplyChanges();$red->Sync();
$GLOBALS['simVars'][80004]['value']=3;$red->MessageSink(time(),80004,VM_UPDATE,[]);
$red->Sync();$red->requests=[];
$red->MessageSink(time(),80004,VM_UPDATE,[]);
check($red->requests===[],'Duplicate signal update produces no WLED traffic');
foreach($red->requests as $batch) foreach($batch as $req)
    check(!isset($req['body']['seg'])&&!isset($req['body']['tb'])&&($req['body']['on']??true)!==false,'Repeated red source event never restarts scene');
$red->requests=[];$red->dropReads['rear']=1;$red->Sync();
check(count($red->requests)===1&&$red->attrs['WatchdogLastSignal']===3&&$red->docs['front']['state']['on']&&$red->docs['rear']['state']['on'],'Single failed read keeps both red controllers lit');
$red->requests=[];$red->Sync();
check($red->attrs['WatchdogRetryCount']===0&&$red->attrs['WatchdogLastSignal']===3,'Red read recovers without scene restart');
foreach($red->requests as $batch) foreach($batch as $req)
    check(!isset($req['body']['seg'])&&!isset($req['body']['tb'])&&($req['body']['on']??true)!==false,'Red retry sends no scene or OFF');
$red->messages=[];$red->ApplyChanges();
check(($red->messages[80004]??0)===VM_UPDATE,'ApplyChanges restores existing amp event subscription');
$red->Sync();$red->dropReads['rear']=1;$red->Sync();
check($red->attrs['WatchdogRetryCount']===1,'Retry armed before delay');
$red->attrs['WatchdogLeaseAtText']=sprintf('%.0f',microtime(true)*1000-4300);$red->requests=[];$red->Sync();
check(!$red->docs['front']['state']['on']&&!$red->docs['rear']['state']['on'],'Late retry fails dark without extending expired budget');
foreach($red->requests as $batch) foreach($batch as $req)
    check(!isset($req['body']['playlist']) || $req['body']['playlist']['ps']===[],'Late retry never renews lease');
// Source-side brief all-off dip, no synthetic new command, no wrong color.
resetHardware();
$GLOBALS['simLCNModules']=[14386,22849,30888];
$GLOBALS['simLCNParents']=[36019=>14386,41452=>14386,53400=>14386,13220=>22849,21923=>22849,23120=>22849,11571=>22849,28550=>22849,17585=>22849,35739=>30888,30888=>37682,37682=>0];
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,false,false);
mkVar(36019,VARIABLETYPE_BOOLEAN,true,false);mkVar(41452,VARIABLETYPE_BOOLEAN,false,false);mkVar(53400,VARIABLETYPE_BOOLEAN,true,false);
mkVar(35739,VARIABLETYPE_STRING,'034002',false);
$dip=new MotionTestGate();$dip->InstanceID=15957;$dip->Create();$dip->props['EnableControl']=true;$dip->props['LCNGarageEnabled']=true;$dip->ApplyChanges();
$dip->feedback(false,false);$dip->event(36019);
$dip->timerChanges=[];$dip->event(36019);
check(!in_array(['MotionSettle',200],$dip->timerChanges,true),'Duplicate all-off does not restart settle timer');
check($dip->values['Signal']===1 && !$dip->attrs['MotionFeedbackOK'],'Transient all-off cannot send close');
check(!$dip->Command('ZU')&&count($GLOBALS['simActions'])===0,'During confirmation driving is blocked');
$dip->feedback(true,false);$dip->event(36019);
check($dip->values['Signal']===1&&$dip->attrs['MotionFeedbackOK']&&$dip->attrs['MotionZeroSinceText']==='0','Short interruption recovered without signal restart');
$dip->feedback(false,false);$dip->event(36019);
check($dip->ProcessLCNInput(35739,'034002')&&end($GLOBALS['simActions'])===[28550,false],'GT2 short during ambiguous stop sends STOP');
$dip->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$dip->Monitor();
check($dip->values['Signal']===0,'Confirmed intermediate stop switches off');
$dip->feedback(true,false);$dip->event(36019);$dip->feedback(false,false);$GLOBALS['simVars'][13220]['value']=true;$dip->event(13220);
check($dip->values['Signal']===2,'Target end without confirmation delay');
$GLOBALS['simVars'][13220]['value']=false;$dip->feedback(true,false);$dip->event(36019);$dip->feedback(false,false,false);$dip->event(53400);
check($dip->values['Signal']===0&&!$dip->attrs['MotionFeedbackOK'],'Offline immediate, no debounce');


// Fast path: all four colors are sent in the first parallel POST, no read or
// transition delay, pulse phase is bright on cold start and direction change.
resetHardware();mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$fast=new WdTestAmpel();$fast->Create();$fast->initWd();
$fast->props['SignalVariable']=80004;$fast->props['EnableAmpel']=true;
$fast->ApplyChanges();$fast->Sync();
foreach ([1,2,3,4,1,3,2,4] as $signal) {
    $fast->requests=[];$GLOBALS['simVars'][80004]['value']=$signal;
    $fast->MessageSink(time(),80004,VM_UPDATE,[]);
    $batch=[];
    foreach($fast->requests as $candidate) if(isset($candidate['front']['body']['seg'],$candidate['rear']['body']['seg'])) { $batch=$candidate;break; }
    check($batch!==[],'Scene POST exists');
    check(isset($batch['front'],$batch['rear']),'Both controllers receive immediate signal '.$signal);
    foreach ($batch as $req) {
        $body=$req['body']??[];
        check($req['path']==='/json/state' && ($body['on']??false)===true &&
            ($body['tt']??-1)===0 && ($body['transition']??-1)===0 &&
            ($body['seg'][0]['col'][0]??[])===$fast->presets['front'][$signal]['seg'][0]['col'][0],
            'First request contains correct color with zero transition '.$signal);
        check(in_array($signal,[1,3],true)?($body['tb']??-1)===1008:!isset($body['tb']),
            'Bright start only for pulsing scene '.$signal);
    }
    check($fast->attrs['WatchdogLastSignal']===$signal,'No timer wait for signal '.$signal);
}
// A new color must not be lost if a regular watchdog operation holds the lock.
$lock='JVWledWatchdog'.$fast->InstanceID;
$GLOBALS['simSemaphore'][$lock]=true;
$fast->requests=[];$GLOBALS['simVars'][80004]['value']=1;
$fast->MessageSink(time(),80004,VM_UPDATE,[]);
check($fast->requests===[]&&$fast->attrs['WatchdogPending'],'Contended color change retained, not sent concurrently');
$GLOBALS['simVars'][80004]['value']=3;
$fast->MessageSink(time(),80004,VM_UPDATE,[]);
unset($GLOBALS['simSemaphore'][$lock]);
$fast->CheckSignal();
check(!$fast->attrs['WatchdogPending']&&$fast->attrs['WatchdogLastSignal']===3 &&
    ($fast->requests[0]['front']['body']['seg'][0]['col'][0]??[])===[255,0,0,0],
    '250ms fallback dispatches newest pending color directly, not stale yellow');
$fast->requests=[];$fast->CheckSignal();
check($fast->requests===[],'No duplicate traffic once pending color is handled');


// Position estimator: exact elapsed time, stop/resume/reversal, calibration and loss.
class EstimateTestGate extends MotionTestGate {
    public int $clock=1800000000000;
    protected function EstimateNowMs(): float {return (float)$this->clock;}
    public function advance(int $ms): void {$this->clock+=$ms;}
}
resetHardware();
$GLOBALS['simLCNModules']=[14386,22849,30888];
$GLOBALS['simLCNParents']=[36019=>14386,41452=>14386,53400=>14386,13220=>22849,21923=>22849,23120=>22849,11571=>22849,28550=>22849,17585=>22849,35739=>30888,30888=>37682,37682=>0];
mkVar(13220,VARIABLETYPE_BOOLEAN,false,false);mkVar(21923,VARIABLETYPE_BOOLEAN,true,false);
mkVar(36019,VARIABLETYPE_BOOLEAN,false,false);mkVar(41452,VARIABLETYPE_BOOLEAN,false,false);mkVar(53400,VARIABLETYPE_BOOLEAN,true,false);
mkVar(35739,VARIABLETYPE_STRING,'034002',false);
$est=new EstimateTestGate();$est->InstanceID=15957;$est->Create();$est->props['EnableControl']=true;$est->ApplyChanges();
check($est->props['TravelOpenSeconds']===39 && $est->props['TravelCloseSeconds']===40,'Reference times prefilled 39/40');
check($est->values['PositionPercent']===100,'Closed calibration 100');
$est->valueWrites=[];$est->sent=[];$idleAttributes=$est->attrs;
for($i=0;$i<12;$i++) {$est->advance(1000);$est->Monitor();}
check($est->valueWrites===[] && $est->sent===[],'Closed idle: no variable writes or visualization messages');
check($est->attrs===$idleAttributes,'Closed idle: no persistent attribute churn');

$est->feedback(true,false);$est->event(36019);
check($est->attrs['EstimateRemaining']===39 && $est->values['PositionPercent']===100,'Opening ETA immediately 39 and confirmed starting end 100');
check((float)$est->attrs['EstimateAnchorMsText']>2147483647 && is_string($est->attrs['EstimateAnchorMsText']) &&
    $est->attrs['EstimateAnchorMs']===0 && $est->attrs['EstimateLastMs']===0,'Timestamp portable on 32-bit systems, no legacy ms writes');

$GLOBALS['simVars'][21923]['value']=false;
for($i=0;$i<13;$i++) {$est->advance(1000);$est->Monitor();}
check($est->values['PositionPercent']===67 && $est->attrs['EstimateRemaining']===26,'Opening after 13 s 67% and 26s');
$est->feedback(false,false);$est->event(36019);
$est->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$est->Monitor();
for($i=0;$i<5;$i++) {$est->advance(1000);$est->Monitor();}
check($est->values['PositionPercent']===67&&$est->attrs['EstimateRemaining']===-1,'Stop freezes position and clears ETA');
$est->valueWrites=[];$est->sent=[];$idleAttributes=$est->attrs;
for($i=0;$i<20;$i++) {$est->advance(1000);$est->Monitor();}
check($est->valueWrites===[]&&$est->sent===[]&&$est->attrs===$idleAttributes,'Intermediate standstill: no value writes, persistent attribute changes or broadcasts');

$est->feedback(false,true);$est->event(41452);
check($est->attrs['EstimateRemaining']===14,'Reversal uses closing reference, rounded upward');
for($i=0;$i<4;$i++) {$est->advance(1000);$est->Monitor();}
check($est->values['PositionPercent']===77&&$est->attrs['EstimateRemaining']===10,'Closing advances from stopped position');
$est->feedback(true,false);$est->event(36019);
check($est->values['PositionPercent']===77&&$est->attrs['EstimateRemaining']===30,'Direct direction reversal preserves position');
for($i=0;$i<31;$i++) {$est->advance(1000);$est->Monitor();}
check($est->values['PositionPercent']===1&&$est->attrs['EstimateRemaining']===0,'Estimated endpoint never claims 0 without switch');
$GLOBALS['simVars'][13220]['value']=true;$est->event(13220);
check($est->values['PositionPercent']===0&&$est->attrs['EstimateRemaining']===-1,'Physical open end calibrates immediately, even before motion relay releases');
$est->feedback(false,false);$est->event(36019);
check($est->values['PositionPercent']===0&&$est->attrs['EstimateAnchor']===0,'Open end resets absolute anchor');
$est->feedback(false,true);$est->event(41452);$GLOBALS['simVars'][13220]['value']=false;
for($i=0;$i<20;$i++) {$est->advance(1000);$est->Monitor();}
check($est->values['PositionPercent']===50&&$est->attrs['EstimateRemaining']===20,'Closing half');
$est->feedback(false,true,false);$est->event(53400);
check($est->values['PositionPercent']===-1&&$est->attrs['EstimateRemaining']===-1,'Offline invalidates estimate');
$est->feedback(false,true,true);$est->event(53400);
check($est->values['PositionPercent']===-1,'Intermediate recovery does not invent position');
$est->feedback(false,false);$GLOBALS['simVars'][21923]['value']=true;$est->event(21923);
check($est->values['PositionPercent']===100 && $est->attrs['EstimateAnchor']===100000,'Actual closed end recovers and resets absolute anchor');
$est->feedback(true,false);$est->event(36019);$GLOBALS['simVars'][21923]['value']=false;
$est->advance(7000);$est->Monitor();
check($est->values['PositionPercent']===-1,'Missed observation gap invalidates estimate');
$est->feedback(false,false);$GLOBALS['simVars'][13220]['value']=true;$est->event(13220);
check($est->values['PositionPercent']===0,'Recalibrate after timer gap');
check(count($GLOBALS['simActions'])===0,'Position calculation never sends relay command');
$est->props['TravelCloseSeconds']=50;$est->ApplyChanges();
$est->feedback(false,true);$est->event(41452);
check($est->attrs['EstimateRemaining']===50,'Edited travel time used immediately after calibration');
$est->advance(1000);$est->Monitor();
$est->feedback(false,false);$est->event(41452);$GLOBALS['simVars'][13220]['value']=false;
$est->attrs['MotionZeroSinceText']=sprintf('%.0f',microtime(true)*1000-250);$est->Monitor();
$before=$est->values['PositionPercent'];$est->ApplyChanges();
check($est->values['PositionPercent']===$before,'Reapply with same mapping and observed stop preserves estimate');
$est->buffers=[];$est->Monitor();
check($est->values['PositionPercent']===-1,'Lost runtime heartbeat: no invented intermediate position');
$GLOBALS['simVars'][21923]['value']=true;$est->event(21923);
check($est->values['PositionPercent']===100,'Physical end restores estimate after restart');
$est->feedback(true,false);$est->event(36019);$GLOBALS['simVars'][21923]['value']=false;
$est->advance(1000);$est->Monitor();$est->feedback(false,false);$est->event(36019);
$snap=json_decode(end($est->sent),true);
check($snap['transientWait']===true&&$snap['ready']===false,'Temporary hold is identified without unlocking movement');



// Manual lights: independent full state, no idle HTTP traffic, preserve across all four signals.
resetHardware();mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$ambient=new WdTestAmpel();$ambient->Create();$ambient->initWd();
$ambient->props['SignalVariable']=80004;$ambient->props['EnableAmpel']=true;
$ambient->docs['front']['state']['on']=true;$ambient->docs['front']['state']['bri']=97;
$ambient->docs['front']['state']['seg'][0]['col'][0]=[25,80,190,20];
$ambient->docs['front']['state']['seg'][0]['cct']=180;
$ambient->docs['front']['state']['udpn']=['send'=>true,'sgrp'=>1,'rgrp'=>1];
$ambient->docs['rear']['state']['on']=false;$ambient->docs['rear']['state']['bri']=151;
$ambient->docs['rear']['state']['seg'][0]['col'][0]=[220,70,30,0];
$original=$ambient->docs;
$ambient->ApplyChanges();$ambient->Sync();$ambient->Sync();
check($ambient->requests===[]&&$ambient->docs===$original,'Idle never touches manual light even when unprepared');
foreach([1,2,3,4] as $signal) {
    $GLOBALS['simVars'][80004]['value']=$signal;$ambient->MessageSink(time(),80004,VM_UPDATE,[]);
    check($ambient->attrs['WatchdogLastSignal']===$signal,'Ambient ownership phase '.$signal);
    if($signal===1)$saved=$ambient->attrs['WatchdogSavedLighting'];
    else check($ambient->attrs['WatchdogSavedLighting']===$saved,'No recapture of amp color '.$signal);
}
$GLOBALS['simVars'][80004]['value']=0;$ambient->Sync();
foreach(['front','rear'] as $side) {
    $s=$ambient->docs[$side]['state'];$o=$original[$side]['state'];
    check($s['on']===$o['on']&&$s['bri']===$o['bri']&&$s['seg']===$o['seg']&&$s['pl']===-1,'Original on/off, brightness and color restored '.$side);
    foreach(['send','sgrp','rgrp'] as $k)check($s['udpn'][$k]===$o['udpn'][$k],'Original sync restored '.$side.' '.$k);
}
check($ambient->attrs['WatchdogSavedLighting']==='','Ownership released after restoration');
$ambient->docs['front']['state']['on']=false;$ambient->docs['rear']['state']['on']=true;$ambient->requests=[];
$ambient->Sync();$ambient->CheckSignal();$ambient->Sync();
check($ambient->requests===[]&&!$ambient->docs['front']['state']['on']&&$ambient->docs['rear']['state']['on'],'Manual changes after release never overwritten');
$GLOBALS['simVars'][80004]['value']=3;$ambient->Sync();
$ambient->dropReads['rear']=1;$GLOBALS['simVars'][80004]['value']=0;$ambient->Sync();
check(!$ambient->docs['front']['state']['on'] && $ambient->attrs['WatchdogSavedLighting']!=='','One offline side retains restoration debt');
$ambient->docs['front']['state']['on']=true;$ambient->requests=[];$ambient->Sync();
check($ambient->docs['front']['state']['on'] && $ambient->docs['rear']['state']['on']&&$ambient->attrs['WatchdogSavedLighting']==='','Retry restores only pending side, never overwrites new manual front state');
foreach($ambient->requests as $batch)check(!isset($batch['front']),'Released side receives no retry');


// Audit: lost ACK/readback after release never replays the old manual color.
resetHardware();mkVar(80004,VARIABLETYPE_INTEGER,0,false);
$audit=new WdTestAmpel();$audit->Create();$audit->initWd();
$audit->props['SignalVariable']=80004;$audit->props['EnableAmpel']=true;
$audit->docs['front']['state']['on']=true;
$audit->docs['front']['state']['udpn']=['send'=>true,'sgrp'=>1,'rgrp'=>1];
$audit->ApplyChanges();$GLOBALS['simVars'][80004]['value']=1;$audit->Sync();
check(is_string($audit->attrs['WatchdogLeaseAtText']) && (float)$audit->attrs['WatchdogLeaseAtText']>2147483647 && $audit->attrs['WatchdogLeaseAtMs']===0,'Watchdog time portable');
$audit->dropReleaseVerify['front']=1;$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']!=='','Unverified release remains recorded');
$audit->docs['front']['state']['seg'][0]['col'][0]=[11,22,33,44];$audit->requests=[];$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']===''&&$audit->docs['front']['state']['seg'][0]['col'][0]===[11,22,33,44],'Readback confirms previous release without overwriting manual color');
foreach ($audit->requests as $batch) foreach ($batch as $req) check(!isset($req['body']),'Lost release readback retry is read-only when already released');
$GLOBALS['simVars'][80004]['value']=3;$audit->Sync();
$audit->ignoreRestore['front']=1;$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']!=='','False positive write ACK is not sufficient');
$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']===''&&$audit->docs['front']['state']['seg'][0]['col'][0]===[11,22,33,44],'Retry verifies original color');
$GLOBALS['simVars'][80004]['value']=1;$audit->Sync();
$audit->dropReads['rear']=1;$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
$audit->docs['front']['state']['seg'][0]['col'][0]=[45,67,89,0];
$GLOBALS['simVars'][80004]['value']=3;$audit->Sync();
$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
check($audit->docs['front']['state']['seg'][0]['col'][0]===[45,67,89,0]&&$audit->attrs['WatchdogSavedLighting']==='','New phase during partial release captures already released side afresh');
$GLOBALS['simVars'][80004]['value']=1;$audit->Sync();$originalSaved=$audit->attrs['WatchdogSavedLighting'];
$audit->ApplyChanges();
check($audit->attrs['WatchdogSavedLighting']===$originalSaved,'ApplyChanges during active phase retains original backup');
$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']==='','Restore after reapply');
$GLOBALS['simGateInstances']=[15957];$GLOBALS['simGateSignals']=[15957=>80004];$GLOBALS['simLCNParents'][80004]=15957;
$GLOBALS['simGateProps'][15957]=['MotionFeedbackEnabled'=>true,'MotionOpenVariable'=>36019,'MotionCloseVariable'=>41452,'MotionOnlineVariable'=>53400,'EndOpenVariable'=>13220,'EndCloseVariable'=>21923];
foreach([36019,41452,53400,13220,21923] as $id)mkVar($id,VARIABLETYPE_BOOLEAN,$id===53400,false);
$GLOBALS['simVars'][80004]['value']=3;$GLOBALS['simVars'][41452]['value']=true;$audit->Sync();
$GLOBALS['simVars'][53400]['value']=false;$GLOBALS['simVars'][80004]['value']=0;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']!==''&&!$audit->docs['front']['state']['on'],'Zero caused by i4 outage does not release ambient light');
$GLOBALS['simVars'][53400]['value']=true;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']!=='','Zero while motion still active not accepted');
$GLOBALS['simVars'][41452]['value']=false;$audit->Sync();
check($audit->attrs['WatchdogSavedLighting']===''&&$audit->docs['front']['state']['on'],'Confirmed standstill releases ambient after feedback recovers');

echo "PASS $cnt Prüfungen, Testsimulation ohne echte Tor-/WLED-Hardware.\n";
