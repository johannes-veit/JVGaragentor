<?php
declare(strict_types=1);

require_once __DIR__ . '/WledWatchdog.php';

/** JV Ampel: zwei getrennte WLED-Master (Tor und CS320 unberührt). */
class JVAmpel extends IPSModuleStrict
{
    use JVWledWatchdogTrait;

    private const GATE_MODULE_ID = '{8193BC5B-9A6A-48A3-A70C-B69A73472328}';

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean('EnableAmpel', false);
        $this->RegisterPropertyBoolean('UseLocalWatchdog', true);
        $this->RegisterAttributeString('WatchdogSetup', '');
        $this->RegisterAttributeString('WatchdogSavedLighting', '');
        $this->RegisterAttributeInteger('WatchdogLastSignal', -1);
        $this->RegisterAttributeInteger('WatchdogLastSent', 0);
        $this->RegisterAttributeInteger('WatchdogLeaseAtMs', 0); // retained for compatibility
        $this->RegisterAttributeString('WatchdogLeaseAtText', '0');
        $this->RegisterAttributeInteger('WatchdogRetryCount', 0);
        $this->RegisterAttributeBoolean('WatchdogPending', false);
        $this->RegisterAttributeString('AmpelTraceLast', '');
        $this->RegisterAttributeInteger('FastObservedSignal', -2);
        $this->RegisterAttributeBoolean('FastObservedOnline', false);
        $this->RegisterAttributeInteger('WatchdogStartMs', 0);
        $this->RegisterPropertyInteger('SignalVariable', 0);
        $this->RegisterPropertyInteger('PresetVariable', 46199);
        $this->RegisterPropertyInteger('PowerVariable', 29605);
        $this->RegisterPropertyInteger('RearPresetVariable', 17676);
        $this->RegisterPropertyInteger('RearPowerVariable', 16055);
        $this->RegisterPropertyBoolean('RearPresetsVerified', false);
        $this->RegisterPropertyInteger('GateOnlineVariable', 17585);
        $this->RegisterAttributeInteger('LastFrontSignal', -1);
        $this->RegisterAttributeInteger('LastRearSignal', -1);
        $this->RegisterAttributeInteger('BlockedGateSignal', -1);
        $this->RegisterAttributeInteger('SubscribedVariable', 0);
        $this->RegisterVariableString('CentralOffStatus','Zentral AUS RGB intern',[],100);
        IPS_SetHidden($this->GetIDForIdent('CentralOffStatus'),true);
        $this->RegisterVariableString('AmpelStatus', 'Ampel-Status', [], 0);
        $this->RegisterVariableString('AmpelDiagnose', 'Ampel-Diagnose (letzte Ereignisse)', [], 1);
        $this->RegisterTimer('Synchronize', 10000, 'JVGA_Sync($_IPS["TARGET"]);');
        $this->RegisterTimer('FastSignal', 0, 'JVGA_CheckSignal($_IPS["TARGET"]);');
    }

    /**
     * Bei genau einer gültigen JVGaragentor-Instanz wird deren Integer-
     * Variable Signal automatisch verwendet. Eine explizite Auswahl hat
     * immer Vorrang. Bei 0 oder mehreren passenden Quellen keine Vermutung.
     *
     * @return array{0: int, 1: string}
     */
    private function FindSignal(): array
    {
        $manual = $this->ReadPropertyInteger('SignalVariable');
        if ($manual > 0) {
            if ($this->IsVariable($manual, VARIABLETYPE_INTEGER)) {
                return [$manual, 'Manuell gewählt: Signalvariable #' . $manual];
            }
            return [0, 'Manuelle Signalvariable #' . $manual . ' ist ungültig.'];
        }
        $matches = [];
        foreach (IPS_GetInstanceListByModuleID(self::GATE_MODULE_ID) as $gateID) {
            if (!IPS_InstanceExists((int)$gateID)) {
                continue;
            }
            try {
                $signalID = IPS_GetObjectIDByIdent('Signal', (int)$gateID);
            } catch (Throwable $e) {
                continue; // Torinstanz ist evtl. noch in Erstellung.
            }
            if ($this->IsVariable((int)$signalID, VARIABLETYPE_INTEGER)) {
                $matches[(int)$gateID] = (int)$signalID;
            }
        }
        if (count($matches) === 1) {
            $gateID = (int)array_key_first($matches);
            return [$matches[$gateID], 'Automatisch: Torinstanz #' . $gateID .
                ' -> Ampel-Signal #' . $matches[$gateID]];
        }
        if (count($matches) > 1) {
            return [0, 'Mehrere Torinstanzen gefunden: Ampel-Signal bitte manuell auswählen.'];
        }
        return [0, 'Keine JVGaragentor-Torinstanz mit Ampel-Signal gefunden. Zuerst Torinstanz erstellen.'];
    }

    /**
     * Erneute Suche im 10-Sekunden-Timer: Funktioniert auch, wenn die
     * Torinstanz erst nach der Ampelinstanz erstellt wird.
     */
    private function UpdateSignalSubscription(bool $restore = false): int
    {
        [$signalID, $note] = $this->FindSignal();
        $previous = $this->ReadAttributeInteger('SubscribedVariable');
        if ($previous !== $signalID || $restore) {
            if ($previous > 0) {
                $this->UnregisterMessage($previous, VM_UPDATE);
            }
            if ($signalID > 0) {
                $this->RegisterMessage($signalID, VM_UPDATE);
            }
            $this->WriteAttributeInteger('SubscribedVariable', $signalID);
            $this->SendDebug('Ampel Signal', $note, 0);
        }
        return $signalID;
    }

    public function GetConfigurationForm(): string
    {
        $form = json_decode((string)file_get_contents(__DIR__ . '/form.json'), true);
        if (!is_array($form)) {
            return '{"elements":[],"actions":[]}';
        }
        [, $note] = $this->FindSignal();
        array_splice($form['elements'], 3, 0, [
            ['type' => 'Label', 'caption' => 'Verbindung: ' . $note]
        ]);
        return json_encode($form, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->RegisterVariableString('CentralOffStatus','Zentral AUS RGB intern',[],100);
        IPS_SetHidden($this->GetIDForIdent('CentralOffStatus'),true);
        // No independently queued OFF command is persisted or replayed.
        if ($this->GetValue('CentralOffStatus')!=='AUS nach Ampel' || $this->WdSaved()===[])
            $this->SetValue('CentralOffStatus','');
        $this->RegisterVariableString('AmpelStatus', 'Ampel-Status', [], 0);
        $this->RegisterVariableString('AmpelDiagnose', 'Ampel-Diagnose (letzte Ereignisse)', [], 1);
        $this->UpdateSignalSubscription(true);
        $this->WriteAttributeInteger('LastFrontSignal', -1);
        $this->WriteAttributeInteger('LastRearSignal', -1);
        $this->WriteAttributeInteger('WatchdogLastSignal', -1);
        $this->WriteAttributeString('WatchdogLeaseAtText', '0');
        $this->WriteAttributeInteger('WatchdogRetryCount', 0);
        $this->SetTimerInterval('Synchronize', 10000);
        $this->SetTimerInterval('FastSignal', $this->ReadPropertyBoolean('EnableAmpel') ? 250 : 0);
        $this->WriteAttributeInteger('FastObservedSignal', -2);
        $this->Sync();
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message === VM_UPDATE && $SenderID > 0 &&
            $SenderID === $this->ReadAttributeInteger('SubscribedVariable')) {
            // Duplicate updates in watchdog mode must not trigger extra WLED HTTP requests.
            if ($this->ReadPropertyBoolean('UseLocalWatchdog')) $this->CheckSignal();
            else $this->Sync();
        }
    }

    /** Local-variable fallback only. No extra WLED traffic while the signal is unchanged. */
    public function CheckSignal(): void
    {
        if (!$this->ReadPropertyBoolean('EnableAmpel')) return;
        $source=$this->ReadAttributeInteger('SubscribedVariable');
        $raw=$this->IsVariable($source,VARIABLETYPE_INTEGER)?GetValueInteger($source):-1;
        $onlineID=$this->ReadPropertyInteger('GateOnlineVariable');
        $online=$this->IsVariable($onlineID,VARIABLETYPE_BOOLEAN)&&GetValueBoolean($onlineID);
        if ($raw!==$this->ReadAttributeInteger('FastObservedSignal') ||
            $online!==$this->ReadAttributeBoolean('FastObservedOnline') ||
            ($this->ReadPropertyBoolean('UseLocalWatchdog') && $this->ReadAttributeBoolean('WatchdogPending'))) $this->Sync();
    }

    /** Snapshot-only transaction. Called by the RGB module while its manual
     * semaphore is held. Never sends WLED HTTP or invokes gate commands. */
    public function SetCentralOffSnapshot(): string
    {
        $lock='JVWledWatchdog'.$this->InstanceID;
        if (!IPS_SemaphoreEnter($lock,0)) return '';
        try {
            $source=$this->ReadAttributeInteger('SubscribedVariable');
            $raw=$this->IsVariable($source,VARIABLETYPE_INTEGER)?GetValueInteger($source):-1;
            if (!in_array($raw,[1,2,3,4],true) || !$this->WdCurrent($source,$raw)) return '';
            $saved=$this->WdSaved();
            if (!isset($saved['front']['body'],$saved['rear']['body'])) return '';
            $mask=[];
            foreach (['front','rear'] as $side) {
                $entry=$saved[$side];
                if (($entry['restored']??false)||($entry['releaseSent']??false)||
                    !is_bool($entry['body']['on']??null)) return '';
                $mask[]=$entry['body']['on'];
            }
            foreach ($saved as &$side) {
                $changed=$side['body']['on']!==false||($side['body']['nl']['on']??false)!==false;
                $side['body']['on']=false;
                $side['body']['nl']['on']=false;
                if ($changed) { $side['bodyDone']=false; $side['releaseSent']=false; }
            }
            unset($side);
            if (!$this->WdCurrent($source,$raw)) return '';
            $this->WdSave($saved);
            $this->SetValue('CentralOffStatus','AUS nach Ampel');
            $this->AmpelTrace('Zentral AUS – manuelle Beleuchtung für Rückgabe auf AUS gesetzt');
            return json_encode($mask,JSON_THROW_ON_ERROR);
        } catch (Throwable $e) { return ''; }
        finally { IPS_SemaphoreLeave($lock); }
    }

    /** -2 = no amp ownership; caller must use the RGB confirmed observation. */
    public function GetCentralLightingState(): int
    {
        $saved=$this->WdSaved();
        $source=$this->ReadAttributeInteger('SubscribedVariable');
        $raw=$this->IsVariable($source,VARIABLETYPE_INTEGER)?GetValueInteger($source):-1;
        if ($saved===[]) return $raw===0 ? -2 : -1;
        if (!$this->WdCurrent($source,$raw)) return -1;
        foreach ($saved as $entry) if (($entry['restored']??false)||($entry['releaseSent']??false)) return -1;
        $a=$saved['front']['body']['on']??null;
        $b=$saved['rear']['body']['on']??null;
        return is_bool($a)&&is_bool($b)?(($a||$b)?1:0):-1;
    }

    public function Sync(): void
    {
        $source = $this->UpdateSignalSubscription();
        if (!$this->ReadPropertyBoolean('EnableAmpel')) {
            if ($this->WdSaved()!==[]) { $this->SyncWatchdog($source,0,0,''); return; }
            $this->WriteAttributeInteger('LastFrontSignal', -1);
            $this->WriteAttributeInteger('LastRearSignal', -1);
            $this->SetTimerInterval('Synchronize', 10000);
            $this->SetStatusText('Automatik AUS');
            return;
        }
        $validSource = $this->IsVariable($source, VARIABLETYPE_INTEGER);
        $raw = $validSource ? GetValueInteger($source) : -1;
        $signal = in_array($raw, [0, 1, 2, 3, 4], true) ? $raw : 0;
        $note = $validSource && $raw === $signal ? '' : 'Signalquelle ungültig; ';
        $online = $this->ReadPropertyInteger('GateOnlineVariable');
        $gateOnline = $this->IsVariable($online, VARIABLETYPE_BOOLEAN) && GetValueBoolean($online);
        if ($raw!==$this->ReadAttributeInteger('FastObservedSignal') || $gateOnline!==$this->ReadAttributeBoolean('FastObservedOnline')) {
            $this->AmpelTrace('Tor-Signal '.$this->ReadAttributeInteger('FastObservedSignal').' → '.$raw.' | Pro 3 '.($gateOnline?'online':'offline'));
        }
        $this->WriteAttributeInteger('FastObservedSignal',$raw);
        $this->WriteAttributeBoolean('FastObservedOnline',$gateOnline);
        if (!$gateOnline || !$validSource || $raw !== $signal) {
            // Nach Verlust der Torquelle nicht denselben möglicherweise alten Zustand neu aktivieren.
            $this->WriteAttributeInteger('BlockedGateSignal', $signal > 0 ? $signal : -1);
            $signal = 0;
            if (!$gateOnline) $note .= 'Tor-Shelly nicht erreichbar; ';
        } else {
            $blocked = $this->ReadAttributeInteger('BlockedGateSignal');
            if ($blocked > 0 && $signal === $blocked) {
                $signal = 0;
                $note .= 'Warte auf neues Torsignal nach Ausfall; ';
            } else {
                $this->WriteAttributeInteger('BlockedGateSignal', -1);
            }
        }
        if ($this->ReadPropertyBoolean('UseLocalWatchdog') || $this->WdSaved()!==[]) {
            $this->SyncWatchdog($source, $raw, $signal, $note);
            return;
        }
        $fp = $this->ReadPropertyInteger('PresetVariable');
        $fw = $this->ReadPropertyInteger('PowerVariable');
        $rp = $this->ReadPropertyInteger('RearPresetVariable');
        $rw = $this->ReadPropertyInteger('RearPowerVariable');
        // Nie zwei Seiten auf dieselben Variablen oder dasselbe Gerät schalten.
        if (count(array_unique([$fp,$fw,$rp,$rw])) !== 4 ||
            ($this->IsVariable($fw, VARIABLETYPE_BOOLEAN) && $this->IsVariable($rw, VARIABLETYPE_BOOLEAN) &&
             IPS_GetParent($fw) === IPS_GetParent($rw))) {
            $this->SetTimerInterval('Synchronize', 2000);
            $this->SetStatusText('Konfigurationsfehler: WLED vorne/hinten nicht eindeutig getrennt.');
            return;
        }
        $rearReady = $this->ReadPropertyBoolean('RearPresetsVerified');
        // Ungeprüfte hintere Presets nie aufrufen. AUS bleibt auch ohne Preset möglich.
        [$rearOK, $rear] = $this->SyncSide($rp, $rw, $rearReady ? $signal : 0, 'LastRearSignal');
        [$frontOK, $front] = $this->SyncSide($fp, $fw, $signal, 'LastFrontSignal');
        $this->SetTimerInterval('Synchronize', ($signal !== 0 || !$frontOK || !$rearOK) ? 2000 : 10000);
        $this->SetStatusText($note . 'Signal ' . $signal . ' | vorne: ' . $front .
            ' | hinten: ' . $rear . ($rearReady ? '' : ' (Presets noch nicht freigegeben)'));
    }

    /** Verbindungsstatus einschließlich Gateway und WebSocket, nicht nur gespeicherte Variablen. */
    private function ConnectionActive(int $instance): bool
    {
        if ($instance <= 0) return false;
        $visited = [];
        while ($instance > 0) {
            if (isset($visited[$instance]) || !IPS_InstanceExists($instance)) return false;
            $visited[$instance] = true;
            $info = IPS_GetInstance($instance);
            if ((int)$info['InstanceStatus'] !== 102) return false;
            $instance = (int)$info['ConnectionID'];
        }
        return true;
    }

    /** @return array{0: bool, 1: string} */
    private function SyncSide(int $preset, int $power, int $signal, string $lastKey): array
    {
        if (!$this->IsVariable($power, VARIABLETYPE_BOOLEAN)) {
            $this->WriteAttributeInteger($lastKey, -1);
            return [false, 'Ein/Aus fehlt'];
        }
        try {
            $parent = IPS_GetParent($power);
            if (!$this->ConnectionActive($parent)) {
                $this->WriteAttributeInteger($lastKey, -1);
                return [false, 'Verbindung gestört – tatsächlicher LED-Zustand unbekannt'];
            }
            $presetValid = $this->IsVariable($preset, VARIABLETYPE_INTEGER) && IPS_GetParent($preset) === $parent;
            if ($signal !== 0 && !$presetValid) {
                // Bei fehlender Preset-Zuordnung bestmöglich ausschalten, nicht blind einschalten.
                RequestAction($power, false);
                $this->WriteAttributeInteger($lastKey, -1);
                return [false, 'Preset fehlt – AUS angefordert'];
            }
            $last = $this->ReadAttributeInteger($lastKey);
            $on = GetValueBoolean($power);
            $matches = $signal === 0 ? !$on : $on && GetValueInteger($preset) === $signal;
            if ($matches && $last === $signal) {
                return [true, $signal === 0 ? 'AUS (Rückmeldung)' : 'Preset ' . $signal . ' (Rückmeldung)'];
            }
            // Bei neuem Sollsignal oder Wiederverbindung auch dann senden, wenn Variablen
            // noch den alten gecachten Sollwert zeigen. Niemals alte Befehle puffern.
            $ok = $signal === 0 ? RequestAction($power, false) : RequestAction($preset, $signal);
            if (!$ok) {
                $this->WriteAttributeInteger($lastKey, -1);
                if ($signal !== 0) {
                    try { RequestAction($power, false); } catch (Throwable $ignored) {}
                }
                return [false, 'Befehl fehlgeschlagen – Zustand nicht bestätigt'];
            }
            $this->WriteAttributeInteger($lastKey, $signal);
            return [true, $signal === 0 ? 'AUS angefordert' : 'Preset ' . $signal . ' angefordert'];
        } catch (Throwable $e) {
            $this->WriteAttributeInteger($lastKey, -1);
            if ($signal !== 0) {
                try { RequestAction($power, false); } catch (Throwable $ignored) {}
            }
            return [false, 'Fehler: ' . $e->getMessage()];
        }
    }

    private function IsVariable(int $id, int $type): bool
    {
        return $id > 0 && IPS_VariableExists($id) &&
            (int) IPS_GetVariable($id)['VariableType'] === $type;
    }

    private function AmpelTrace(string $event): void
    {
        if ($event===$this->ReadAttributeString('AmpelTraceLast')) return;
        $this->WriteAttributeString('AmpelTraceLast',$event);
        $old=explode("\n",(string)$this->GetValue('AmpelDiagnose'));
        array_unshift($old,date('H:i:s').' '.$event);
        $this->SetValue('AmpelDiagnose',implode("\n",array_slice(array_filter($old),0,16)));
        $this->SendDebug('Ampel Diagnose',$event,0);
    }

    private function SetStatusText(string $text): void
    {
        if ((string)$this->GetValue('AmpelStatus') !== $text) {
            $this->SetValue('AmpelStatus', $text);
        }
    }
}
