## v1.2.23 – Audit Beleuchtungsrückgabe

Rückgabe in zwei persistenten Stufen mit tatsächlicher Rücklesung: Lichtzustand, dann UDP/Übergang. Bereits freigegebene Seiten bleiben bei Wiederholung unberührt, neue Ampelphase übernimmt sie frisch. Bei bekannter JVGaragentor-Signalquelle muss tatsächlicher Stillstand und gültige Rückmeldung vorliegen, nicht lediglich ein Fehler-Signal 0. Watchdog-Millisekunden plattformunabhängig gespeichert. Bestehende UDP-Konfiguration wird nicht geraten oder automatisch geändert. Kein Eingriff in Torsteuerung, Kachel oder vorhandene Eigenschaften. Hardwareprüfung weiterhin erforderlich.

## v1.2.22 – Beleuchtung außerhalb der Ampelphase

Im lokalen Watchdog-Modus bei Signal 0 keine WLED-Abfragen oder Befehle, außer einer noch ausstehenden einmaligen Wiederherstellung. Vor der ersten Ampelfarbe wird der Istzustand beider Controller gesichert (Ein/Aus, Helligkeit, Farbe/CCT, Effekt, Segmentparameter, UDP-Sync); bei Farbwechseln bleibt er erhalten. Rückgabe nach gültigem Signal 0, bei Teilausfall nur offene Seite erneut versuchen. Lokaler 5-s-Watchdog bleibt während der Ampelphase aktiv; Boot-AUS unverändert. Erste Farbe benötigt eine zusätzliche parallele Istabfrage. Laufende externe Playlists/Realtime-Streams werden nicht übernommen; Altmodus ohne Watchdog bleibt unverändert. Keine Änderung der Torsteuerung oder Kachel.

## v1.2.18 – Positionsanzeige auf SymBox und ruhiger Stillstand

Unix-Millisekunden der Positionsschätzung und der kurzen Fahrtrichtungsbestätigung werden als portable Zeitstrings gespeichert, nicht als große Integer. Die laufende Beobachtung verwendet nur einen lokalen Laufzeitpuffer. Stabile Endlagen und Zwischenstopps erzeugen keine Positionsvariablen-Schreibvorgänge, persistenten Schätzattribute oder Kachel-Updates. Bei der Migration wird der Positionsanker neu an einer physischen Endlage referenziert. Kurze reguläre Befehlsverriegelungen werden nicht als Konfigurationsfehler dargestellt; echte Fehler und Sperren bleiben wirksam. Die Kachel nutzt eine relative Empfangsfrist, unabhängig von der Uhrzeit des Smartphones. Keine Änderung der WLED-Ampel, LCN-Zuordnung, Relais-IDs oder Zeitvorgaben.

## v1.2.17 – Torposition und Restfahrzeit

Neue Integer-Variable PositionPercent (Torposition (%) – Schließgrad), 0 = AUF, 100 = ZU, -1 = unbekannt. Referenzfahrzeiten AUF 39 s und ZU 40 s, beide im Formular änderbar. Lineare zeitbasierte Schätzung anhand tatsächlicher Fahrmeldungen, millisekundengenaue Integration; STOPP und Richtungswechsel erhalten die aktuelle Position, Endlagen kalibrieren, Ausfall/Beobachtungslücke invalidiert. Restzeit auf volle Sekunden aufgerundet, keine Schätzung als echte Endlage. Ergänzung nur im unteren Positionsfeld, keine Änderung der Tasten, Ampel oder WLED. Keine neue Konfiguration nötig. Die Schätzung berücksichtigt keine ungemessenen Sanftlauf-Geschwindigkeiten und ist keine Wegmessung.

## v1.2.16 – unverzögerter Farbwechsel

Bei vorbereitetem Watchdog erhält jede neue Szene sofort einen parallelen POST an beide Controller, ohne Vorab-GET und mit transition/tt=0. Breathe startet mit heller Phase. Trifft ein Farbwechsel während einer laufenden Watchdog-Abfrage ein, bleibt er bis zur Verarbeitung vorgemerkt; der lokale 250-ms-Fallback verarbeitet den neuesten Zustand, ohne veraltete Szenen zu puffern. Zusätzliche Simulation für alle vier Farben und konkurrierende Ereignisse. Keine geänderte Konfiguration, keine neuen externen Abfragen. Reale WLAN-/LED-Latenz nicht gemessen.

## v1.2.15 – Überwachungsaudit

Identische Ampel-Signalereignisse lösen im Watchdog-Modus keinen HTTP-Verkehr aus. Bestehende Ereignisregistrierungen werden bei ApplyChanges wiederhergestellt. Nachprüfung nur bis 3 s seit letzter bestätigter Lease-Anforderung, verspätete Nachprüfung vor POST ab 4,2 s abgewiesen. Wiederholte All-off-Ereignisse starten den 200-ms-Bestätigungstimer nicht neu. Keine Eigenschaft, ID, Variable oder Visualisierungsdatei entfernt. Hardwareprüfung erforderlich.

## v1.2.14 – stabilere WLED-Fahrtanzeige

Ein einmaliger HTTP-Lese-/Erneuerungsfehler wird nur bei unverändertem Torsignal und innerhalb des vorhandenen 5-s-Watchdogs einmal nachgeprüft, ohne Szene/Phase neu zu senden. Echte Abweichungen, Identitätsfehler und Quellenverlust bleiben sofortige Abschaltgründe. Playlist-Erneuerung ohne erzwungenes Weiterschalten; RGB und RGBW mit W=0 werden gleich behandelt. Die neue Variable Ampel-Diagnose hält die letzten 16 Signalwechsel, Starts und Fehlergründe fest. Kurze reine All-off-Zwischenmeldungen werden 200 ms bestätigt, ohne Fahrbefehle freizugeben; Endlage/Offline/Fehler sofort. Keine Änderungen an WLED-Farbpresets, Nachleuchtzeiten, Tor-IDs, LCN-Zuordnung oder HTML-Kachel. Ursache vor Ort erst durch Diagnose sicher bestimmbar.

## v1.2.13 – eindeutige Shelly-Variablennamen

Einmalige kosmetische Umbenennung der 12 bestätigten Variablen von Shelly #22849 und #14386 durch Torinstanz #15957. IDs, Ident, Werte, Aktionen und Zuordnungen bleiben unverändert; abweichende Elternobjekte werden übersprungen, nachträglich manuell gesetzte Namen bleiben erhalten. Keine Änderung an der HTML-Kachel oder WLED-Logik.

## v1.2.12 – neu erzeugte Pro-3-Relaisvariablen

Shelly #22849: O1 AUF #23120, O2 ZU #11571, O3 STOP #28550. Alte gelöschte IDs 44228/56652/55944 werden ausschließlich bei Torinstanz #15957 und validierter Zuordnung in bestätigter Endlage/Stillstand automatisch in den Eigenschaften ersetzt. Keine Fahrbefehle beim Update. Endlagen #13220/#21923 unverändert; Namen sind unerheblich. Die Zuordnungen bleiben editierbar.

## v1.2.11 – native Symcon-Fahrtrückmeldung

ShellyDevice #14386: AUF #36019, ZU #41452, Erreichbar #53400. Alle drei IDs und die Fahrtrichtungs-/LCN-STOPP-Option sind im Konfigurationsformular editierbar, bei Torinstanz #15957 automatisch vorbelegt. VM_UPDATE für beide Richtungen, beide Endlagen und beide Online-Zustände; 1-s-Timer liest nur lokale Symcon-Variablen. Keine HTTP-Abfrage des i4 und keine zusätzliche MQTT-Verbindung. Bestehende Instanzen, LCN, Kachel, WLED-Presets und Nachleuchtzeiten unverändert. Die Symcon-Rückmeldung ersetzt keine Sicherheitseinrichtung und hängt von der Aktualität des ShellyDevice-Moduls ab. Die HTTP-Lösung der vorherigen Version ist ersetzt.

## v1.2.10 – Audit

Kachel-Fahrtsignal mit erneuerter Vier-Sekunden-Gültigkeit, solange reale Fahrtrichtung gemeldet wird. Bei fehlender Verbindung zur Kachel erlischt die Farbe lokal. Fahrtbefehle bei noch offenem STOP-Kontakt gesperrt. Keine Konfigurationsänderung erforderlich.

## v1.2.9 – EM 172 / reale Fahrtrichtung

Bestehende Garageninstanz #15957: lokale Shelly-i4-Rückmeldung automatisch über 192.168.103.93, SW1/ID 0 = AUF, SW2/ID 1 = ZU. Abfrage gemeinsam alle 500 ms, vor LCN-KURZ frisch. Die WLED-Signalvariable wird aus tatsächlicher Bewegung und vorhandenen Endlagen gebildet, nicht aus gesendeten Befehlen. Keine Änderungen an Relais-IDs, Freigaben, WLED-Presets oder Nachleuchtzeiten. Zwischenstopp = Signal 0. Bei ungültiger Rückmeldung keine Fahrt, KURZ = STOP; bei nachgewiesenem Stillstand KURZ = ZU, LANG weiterhin AUF. C1 bleibt unverändert. Kein automatischer Fahrimpuls beim Update. Fremde Instanzen bleiben im Altmodus, bis eine IP explizit konfiguriert wird. Die Rückmeldung dient der Anzeige/Bedienlogik und ersetzt keine Sicherheitsfunktion der CS320. Vor Ort mit intakten Sicherheitseinrichtungen prüfen.

# JV Garagentor v1.2.1 – IP-Symcon 9.0

Eigenständige IP-Symcon-Bibliothek mit **zwei getrennten Gerätemodulen**:

- **JVGaragentor**: AUF / STOP / ZU über Shelly Pro 3, Endlagen- und Timeoutüberwachung, mobile Kachel mit großen Bedientasten und eigener farbiger Positionsanzeige.
- **JVAmpel**: übernimmt **ausschließlich** das vom Tormodul berechnete Ampel-Signal (0–4) und schaltet darüber beide WLED-Controller getrennt. Kein Torbefehl möglich.

Die Architektur wurde anhand der Schiebetor-Skripte und der Visualisierungsverknüpfungen aus dem SymBox-Backup vom 07.11.2026 vereinfacht. Das bestehende Schiebetor wird nicht verändert.

## Zeiten und Signale (voreingestellt, editierbar)

| Tatsächlicher Zustand | Positionstext in IP-Symcon | Ampel-Signal | WLED vorne | Beleuchtung der Positionskachel | Dauer |
|---|---|---:|---|---|---|
| AUF-Befehl erfolgreich | `LÄUFT AUF` | 1 | Preset 1: gelb pulsierend | **Gelb, sanft pulsierend** | Bis obere Endlage, maximal **120 s** |
| Obere Endlage bestätigt | `AUF` | 2 | Preset 2: grün statisch | **Grün leuchtend** | **10 s** |
| ZU-Befehl erfolgreich | `LÄUFT ZU` | 3 | Preset 3: rot pulsierend | **Rot, sanft pulsierend** | Bis untere Endlage, maximal **120 s** |
| Untere Endlage bestätigt | `ZU` | 4 | Preset 4: rot statisch | **Rot leuchtend** | **5 s** |
| STOP, Timeout oder abgelaufene Nachleuchtzeit | `GESTOPPT` bzw. weiter `AUF` oder `ZU` | 0 | WLED **AUS** | **Neutral, keine Beleuchtung** | Sofort bzw. nach Ablauf |

**Alle Zeiten werden ausschließlich in der JVGaragentor-Torsteuerungsinstanz bearbeitet** (nicht in JVAmpel):

- `MovementTimeoutSeconds`: Default **120 Sekunden**, 5–120 Sekunden; eine Konfiguration oberhalb 120 wird im Code auf 120 begrenzt.
- `OpenHoldSeconds`: Default **10 Sekunden**, 0–120 Sekunden.
- `CloseHoldSeconds`: Default **5 Sekunden**, 0–120 Sekunden.
- `BlinkPeriodMs`: Default **1600 Millisekunden** je Pulszyklus, 500–4000 ms; verändert **nur die Smartphone-Kachel**, nicht die WLED-Presetgeschwindigkeit.

**Bei Ende der Nachleuchtzeit geht die WLED-Ampel aus und der Farbhintergrund der Kachel wird wieder weiß.** Der Positionstext bleibt `AUF` oder `ZU`, bis eine neue Meldung oder ein neuer Befehl vorliegt.

Die Tor-Instanz besitzt dazu eine zusätzliche Integer-Variable **„Ampel-Signal“** (0=AUS, 1=gelb pulsierend, 2=grün, 3=rot pulsierend, 4=rot statisch). Sie ist der **einzige** Eingang der separaten JVAmpel-Instanz. Dieselbe Information mit Ablaufzeit steuert die Positionskachel. Auch ohne eine Statusmeldung wird die Browser-Farbe am Ablaufzeitpunkt lokal ausgeblendet. Beim ersten Modulstart wird eine bereits anliegende Endlage **ohne künstliches Nachleuchten** übernommen.

**Wichtige Abgrenzung:** Ablauf der maximalen 120 Sekunden bedeutet, dass die **Softwareanzeige** auf `GESTOPPT` geht, die Ampel ausgeschaltet wird und weitere Fahrbefehle bis zu STOP gesperrt sind. Das ist **kein elektrischer Stopp und kein Nachweis, dass der Antrieb tatsächlich steht**. Die Marantec CS320-FU ist separat sicherheitstechnisch auszulegen. Bei Netzwerk- oder WLED-Ausfall ist das Ausschalten der realen LED nicht garantiert. Die Ampel ist nur eine zusätzliche Informationsanzeige, keine Sicherheitseinrichtung.

## Installation / Aktualisierung

1. **IP-Symcon → Module Control → Hinzufügen**. Quelle: `https://github.com/johannes-veit/JVGaragentor`, Branch **`main`**. Bei bestehender Installation die Bibliothek aktualisieren.
2. Die Geräteinstanzen **JVGaragentor** und **JVAmpel** anlegen bzw. bestehende Instanzen übernehmen.
3. **JVGaragentor:** Shelly-Variablen kontrollieren, **beide tatsächlichen Endlagenrückmeldungen** zuweisen und die Laufzeit-/Nachleuchtzeiten einstellen. Die Toransteuerung ist standardmäßig gesperrt.
4. **JVGaragentor-Kachel:** In die Symcon-Kachelvisualisierung einbinden. Linke Spalte: große AUF-/STOP-/ZU-Tasten; rechte Spalte: Status und synchron zur Ampel animierter Farbhintergrund.
5. **JVAmpel:** Das Modul verbindet sich **automatisch** mit der Integer-Variable „Ampel-Signal“ der Torsteuerung, wenn genau **eine** JVGaragentor-Torinstanz vorhanden ist. Ein leerer manueller Eingang bedeutet **automatische Erkennung**, kein Fehler. Bei mehreren Torinstanzen muss die gewünschte Integer-Variable ausdrücklich ausgewählt werden. Die String-Variable „Position“ ist nicht geeignet.
6. WLED-Ausgänge prüfen: vorne Presets **#46199**, Ein/Aus **#29605**, hinten Presets **#17676**, Ein/Aus **#16055**. Vor direkter Ansteuerung UDP-Synchronisierung zwischen beiden ausschalten und an beiden Controllern identische Preset-Bedeutungen prüfen (1–4, inklusive Einschalten). Danach hintere Presets in der Ampelinstanz freigeben. Ungeprüfte hintere Presets werden nicht aufgerufen.
7. Nach realem Prüfablauf für Ampel und Tor **getrennt** die Automatikfreigaben setzen. Bis dahin beide deaktiviert lassen.

**Kein Hardwaretest möglich:** Das Modul ist mit PHP-Mocks und JavaScript-Tests geprüft, aber nicht auf der echten SymBox und nicht mit der realen CS320-FU gefahren. Der Shelly Pro 3 wurde zuletzt als elektrisch noch nicht an die CS320 angeschlossen gemeldet. Daher keine Freigabe zum automatischen Torbetrieb ohne reale Abnahme.

## Vorbelegte Symcon-IDs

Shelly Pro 3 Garagentor: Instanz **22849**, IP `192.168.103.73`.

| Befehl | Shelly | Symcon-Variable | Impuls |
|---|---|---:|---|
| AUF | O1, `Status` | **23120** | EIN, Auto-OFF nach 1 s |
| ZU | O2, `Status 1` | **11571** | EIN, Auto-OFF nach 1 s |
| STOP | O3, `Status 2` | **28550** | AUS, Auto-ON nach 1 s |
| Erreichbar | – | **17585** | Boolean |

**Bestätigt am 25.11.2026:** Shelly-Instanz 22849, Endlage AUF: SW2 / `Eingangsstatus 1` **13220**, Endlage ZU: SW1 / `Eingangsstatus` **21923**. Beide sind Boolean (TRUE bei erreichter Endlage). Ab v1.2.2 sind diese IDs vorbelegt. Bei bestehenden Instanzen mit gespeicherten Nullwerten wird das bestätigte Paar nur bei passender Relais-/Online-Zuordnung und überprüfter Elterninstanz automatisch verwendet. Explizite abweichende Zuordnungen werden nicht überschrieben; ungültige, doppelte, vertauschte bekannte IDs oder Relais-/Online-IDs werden nicht als Endlage ausgewertet. Fahrbefehle ohne gültige Rückmeldungen bleiben bei aktivierter Endlagensperre gesperrt.

## WLED-Ampel

- WLED Garage vorne: **192.168.103.91**, Instanz **17732**, Preset **46199**, Power **29605**.
- WLED Garage hinten: **192.168.103.92**, Instanz **31076**, Preset **17676**, Power **16055**; ab v1.2.3 getrennte Ansteuerung. 2-s-Prüfung bei aktivem Signal oder Fehler, sonst 10 s. Symcon-Gateway/Verbindungsstatus wird getrennt geprüft. Bei Wiederverbindung wird nur der aktuelle Sollzustand gesendet; ein vollständig offline befindlicher Controller kann dennoch sein letztes Lichtsignal halten. Kein lokaler Watchdog enthalten; die Anzeige ist keine Sicherheitseinrichtung.
- Presets in WLED-Master über **„Voreinstellungen“** einblenden. Diese Integer-Variable verarbeitet die Werte 1, 2, 3 und 4. Die Werte 0 und 5 werden für das Tor nicht verwendet.

Die Blinkfrequenz der realen WLED-Ampel wird innerhalb der Presets festgelegt. Die Handy-Kachel verwendet dieselben **Farben und Zustandsdauern**, nicht zwangsläufig exakt dieselbe Blinkphase.

## LCN-GT2 (für spätere Inbetriebnahme vorbereitet)

Die zentrale Befehlsschnittstelle kann sowohl von der Kachel als auch von Skripten aufgerufen werden:

```php
JVG_Command($garagentorInstanzID, 'ZU');  // später kurzer GT2-Tastendruck
JVG_Command($garagentorInstanzID, 'AUF'); // später langer GT2-Tastendruck
JVG_Command($garagentorInstanzID, 'STOP');
```

Die konkrete Zuordnung des LCN-GT2 erfolgt erst nach Bekanntgabe der Tastenobjekte. Beim fahrenden Tor wird ein Richtungswechsel ohne vorherigen STOP gesperrt.

## Sicherheitsgrenzen

Das Modul überprüft Freigabe, Onlinezustand, schaltbare Relais, eindeutig zugeordnete IDs, Endlagen, Richtungsumkehr und Impulsrückfall. Nach Timeout wird die Anzeige `GESTOPPT`, das WLED-Signal 0 und bis zu einem STOP-Befehl keine weitere Fahrt angenommen. **Bei widersprüchlichen Endlagen bleibt die Bedienung gesperrt**.

Kein Ersatz für die CS320-Sicherheitseinrichtungen: Lichtgitter, Schaltleisten, Endlagen, Not-Halt und motorseitige Fahrzeitüberwachung müssen hardwareseitig funktionieren. **Eine zeitbasierte Anzeige darf nie als sicherer Stillstand oder als bestätigte Endlage interpretiert werden.**

## Prüfungen

```sh
php -l JVGaragentor/module.php
php -l JVAmpel/module.php
php tests/simulate.php
node tests/visual_mock.js
```

GitHub Actions prüft zusätzlich JSON und die JavaScript-Syntax. Reale Endlagen, Controller-Verfügbarkeit, WLED-Preset-Synchronisierung und die elektrische Sicherheit müssen vor dem Echtbetrieb vor Ort geprüft werden.

## Automatische Konfiguration (v1.1.1)

- Vorbelegt: Shelly O1 AUF **23120**, O2 ZU **11571**, O3 STOP **28550**, Online **17585**.
- Vorbelegt: WLED Garage vorne Presets **46199**, Ein/Aus **29605**, hinten Presets **17676**, Ein/Aus **16055** (ab v1.2.3, Freigabe nach Preset-Prüfung).
- Die **Ampel-Signal-Variable** wird automatisch aus der **einzigen** JVGaragentor-Instanz ermittelt. Ihre Objekt-ID ist erst nach Erstellung dieser Instanz bekannt. Die Verbindung wird auch dann gefunden, wenn die Torinstanz später angelegt wird (10-Sekunden-Timer).
- Bei mehreren Torinstanzen oder einer bewusst gesetzten, aber ungültigen manuellen Variable erfolgt **keine** automatische Wahl irgendeiner Quelle.
- Vorbelegt und anhand realer Endlagen bestätigt: AUF **13220**, ZU **21923**. Fahrbefehle erst nach realer Prüfung freigeben; die Standard-Sicherheitssperre bleibt aktiv.
- **Keine Doppelung der Zeiten:** 120/10/5 Sekunden und Smartphone-Puls stehen im Konfigurationsformular von **JVGaragentor (Torsteuerung)**. JVAmpel hat keine eigenen Zeitwerte.

## Fehlerkorrektur v1.1.2 – Torsteuerungsinstanz im Instanzdialog

Die bisher intern definierte Methode `SetStatus(string, int, int)` kollidierte mit der öffentlichen und von IP-Symcon bereitgestellten Basisklassenmethode `SetStatus(int)`. Dies verhindert das Laden der Klasse `JVGaragentor` in IP-Symcon und erklärt, weshalb unter **Instanz hinzufügen** nur **JV Garagentor Ampelsteuerung** angeboten wurde.

Die interne Zustandsfunktion heißt ab v1.1.2 `UpdateGateState`. Die Testumgebung bildet die reale Basisklassenmethode nun nach, sodass diese konkrete Regression im CI-Test einen PHP-Klassenladefehler auslöst und künftige Veröffentlichungen blockiert. Nach Aktualisierung der GitHub-Bibliothek auf **main/v1.1.2** im Symcon Module Control sollten unter Hersteller **JV** beide Gerätetypen zur Auswahl stehen: **JVGaragentor** und **JV Garagentor Ampelsteuerung**. Die Ampelinstanz nicht löschen oder doppelt anlegen. Der Hardwarebetrieb bleibt weiterhin bis zur Endlagen- und CS320-Prüfung gesperrt.

## Korrektur v1.1.3 – Positionsanzeige auf Smartphones

- Die rechte Positionsspalte verwendet jetzt eine nach der tatsächlichen Spaltenbreite skalierende Schrift.
- `GESTOPPT` wird **kleiner, zentriert und einzeilig** dargestellt, damit es nicht mehr rechts aus dem Feld ragt.
- `LÄUFT AUF` und `LÄUFT ZU` werden über zwei zentrierte Zeilen mit angepasster Schriftgröße angezeigt.
- `AUF` und `ZU` bleiben bewusst groß. Bestehende Ampel-, Farb-, Zeitschalt- und Shelly-Funktionen wurden nicht verändert.
- Drei zusätzliche Visualisierungs-Regressionstests prüfen die Schriftklassen und die Breitenbegrenzung.

## LCN-GT2: Zwei Tasten für Garagentor und Schiebetor (v1.2.0)

Die Torinstanz `JVGaragentor` hat nun unten zwei unabhängige Kanäle:
- **Taste 1 – Garagentor**: LCN-Modul wählen (z. B. M51), die dazugehörige Stringvariable `Host-Kommando → Befehl` wählen, Tastentabelle A/B/C/D, Taste 1–8, Aktion für **Kurz**, **Lang**, **Los** wählen. Voreinstellung **C2**: kurz ZU, lang AUF, los keine Aktion.
- **Taste 2 – Schiebetor**: eigenes (oder dasselbe) LCN-Modul, eigene Host-Kommando-Variable (bei derselben Quelle dieselbe Variable auswählen), Tastentabelle/Taste sowie Kurz/Lang/Los. Voreinstellung **C1**: kurz ZU, lang AUF, los keine Aktion. Vorhandene Symcon-Skripte AUF #12119, ZU #26612, STOP #29055 sind als Standard aus dem Backup 07.11.2026 vorbelegt. Vor Freigabe aktuellen Objektbaum prüfen.

**Wichtige technische Korrektur:** Ein vollständig unprogrammierter LCN-Taster liefert dem IP-Symcon-LCN-Modul keinen eigenen Tastencode. In LCN-PRO **muss** auf der betreffenden Tastenfunktion ein Host-Kommando eingerichtet werden. Für jede genutzte Taste werden in LCN-PRO (Funktion *Freie Eingabe*, Ziel PCHK Host-ID, meist M004) die passenden `57 XX YY`-SKH-Kommandos hinterlegt. Der Taster benötigt damit **kein Tor als LCN-Ziel**, wohl aber diese reine Meldung an Symcon.

Beispiel für einen GT2 mit C-Tabelle:
| Taste | Ereignis | LCN-PRO freie Eingabe | Symcon-String `Befehl` |
|---|---|---|---|
| C1 | Kurz | `57 21 02` | `033002` |
| C1 | Lang | `57 21 01` | `033001` |
| C1 | Los | `57 21 00` | `033000` |
| C2 | Kurz | `57 22 02` | `034002` |
| C2 | Lang | `57 22 01` | `034001` |
| C2 | Los | `57 22 00` | `034000` |

Bei klassischen LCN-Tastentabellen gibt es **A1–A8, B1–B8, C1–C8 und D1–D8**. Beim GT12 verteilen sich zwölf physische Tasten auf mehrere Tabellen, es gibt keine A9–A12.

In Symcon: **LCN Konfigurator → das sendende LCN-Modul → Host-Kommando erstellen**; danach in der Torinstanz dessen Stringvariable `Befehl` auswählen. Die Modulwahl und die Befehl-Variable müssen zum **gleichen** LCN-Modul gehören. Die Software prüft vor der Auslösung die Objekt-Hierarchie. Ein Host-Kommando-Update löst ohne Polling die Auswertung aus. Fremde, fehlerhafte oder mehrdeutige Codes werden ignoriert.

**Diagnose ohne Bewegung:** Die LCN-Zuordnungen zunächst mit beiden Schaltern **deaktiviert** lassen. Trotzdem wird die Stringvariable bei Aktualisierung überwacht. Unter `LCN letzte Tastenmeldung` wird das erkannte Ereignis inklusive Tastenkennung angezeigt, aber noch kein Fahrbefehl gesendet. Erst wenn beide Tasten korrekt zugeordnet, Endanschläge/CS320 und Schutzfunktionen geprüft sind, den jeweiligen LCN-Tastenkanal freigeben.

**Torfahrten:** Garagentor-Kommandos laufen unverändert durch dieselbe `Command()`-Prüfung wie die Smartphone-Kachel (Freigabe, Relais, Online, ggf. Endlagen). Schiebetor-Kommandos starten **ausschließlich** die bisherigen IP-Symcon-Skripte, niemals direkt das Shelly-Relais. Beide Kanäle sind standardmäßig **AUS**; identische Mehrfachmeldungen innerhalb 500 ms werden unterdrückt.

Das LCN-Host-Kommando ist kein zertifizierter Sicherheitseingang. Für Torbewegungen, insbesondere Schließen aus Bereichen ohne Sicht auf das Tor, müssen die CS320 und die Schiebetorsteuerung ihre erforderlichen Sicherheitseinrichtungen eigenständig bereitstellen.

### Freie Eingabe in LCN-PRO

Im normalen Kommandodialog gibt es **keinen** Eintrag „Sende Kommando an Host“. Für SKH muss im Menü **Optionen → Einstellungen → Rechte & Lizenzen** der Administratormodus aktiviert werden. Erst danach steht das Kommando **Freie Eingabe** zur Verfügung. Die Codes `57 XX YY` sind dabei Hex-Bytes. Die Anleitung findest du unter https://wiki.my-gekko.com/de/index/installation_5/lcnlegacy/anhang_1/lcn-tastenpr/lcn-tastenpr.html.

Das normale Kommando **Sende Tasten** ist kein nachgewiesener Ersatz für SKH in der IP-Symcon Host-Kommando-Stringvariablen-Schnittstelle; deshalb wird es von diesem Modul nicht als Eingabe vorausgesetzt.

**GT2-Belegung:** Laut LCN-Installationsanleitung verwendet der GT2 ab Werk eigene Peripherietasten. Zur Bedienung über C1/C2 muss das GT2-Tastenfeld ausdrücklich auf die C-Tabelle umgestellt werden. Bei unveränderter Peripherietasten-Konfiguration müssen die zugehörigen SKH-Codes auf den entsprechenden physischen Tasten parametriert werden. Die Einstellung `C1`/`C2` im JV-Modul beschreibt die per SKH gesendeten Codekennungen und muss nicht zwingend der ursprünglichen Tastentabelle entsprechen.

**Verbindliche Voreinstellung nach deiner LCN-PRO-Aufnahme:** C1 = Schiebetor, C2 = Garagentor. Die beiden Felder werden entsprechend vorausgewählt. Das erste SKH-Kommandofeld für C1 KURZ lautet `57 21 02`. Vor der Auslösung müssen die LCN-Tastenkanäle einzeln explizit aktiviert werden; bis dahin sind die Ereignisse nur zur Diagnose sichtbar.

### Kein myGEKKO notwendig

Die myGEKKO-Seite wird hier **nur als technische Dokumentation** der LCN-SKH-Telegramme genutzt. Das SKH-Telegramm `57 XX YY` ist **kein** an myGEKKO gebundener Befehl. Die LCN-PCHK-Installationsanleitung erklärt, dass die PCHK die an ihre eigene Modul-ID adressierten Befehle an **alle** verbundenen Programme weiterleitet – dazu kann IP-Symcon gehören. Maßgeblich ist deshalb die tatsächliche **LCN-Kopplungs-/Host-ID**, nicht pauschal M004. Siehe https://www.lcn.eu/download/installationsanleitung-lcn-pchk/ und https://community.symcon.de/t/lcn-tastersignale-auswerten/132194?page=2.

Falls zusätzlich eine myGEKKO-Installation mit derselben PCHK verbunden ist, kann diese denselben SKH-Code sehen. Deshalb nur **unbenutzte Codes** festlegen und die Empfänger vor Freigabe testen. Die Beispielcodes C1/C2 sind eine frei vereinbarte Kennung unseres Moduls und werden nicht von LCN automatisch als physische Taste C1/C2 abgeleitet.

Die LCN-Verbindung in der SymBox ist erst dann bestätigt, wenn bei einer realen Betätigung die `Host-Kommando → Befehl`-Stringvariable unter dem **sendenden** LCN-Modul in IP-Symcon aktualisiert wird und unser Diagnosefeld das richtige Ereignis zeigt. Ohne diesen Test keine LCN-Fahrbefehle freigeben.

## M51 Host-Kommando: korrekte Instanz und Vorbelegung (v1.2.1)

Die **SymBox** zeigt das LCN-Modul M51 nicht als normale auswählbare Geräteinstanz, sondern als **Kategorie** `EG Bad Tür (000,051)` mit ID **37682**. Darin sind bereits enthalten:

- **Host-Kommando**, Typ *LCN Daten*, **Instanz 30888** (diese als Modul-/Quelleninstanz auswählen).
- **Befehl**, Typ *String*, **Variable 35739** (diese als Ereignisvariable auswählen).

Beide LCN-Kanäle sind für **30888 / 35739** neu vorbelegt. Schon bestehende Torinstanzen mit leeren (0-)Eigenschaften nutzen diese IDs auch ohne manuelles Neusetzen, sofern der tatsächliche Elternpfad bestätigt ist. Eine bewusst anders gewählte gültige ID hat Vorrang. Damit bleibt die Wahl anderer LCN-Module möglich, ohne die vorhandene Konfiguration zu überschreiben.

Die PCHK-ID 4 wurde auf der LCN-VISU unter `192.168.103.60/pchk` vom Nutzer bestätigt. LCN-PRO-Ziel **M4** für beide GT2-Tasten bleibt deshalb korrekt.

**Tastencode nach deiner aktuellen LCN-PRO-Belegung:** C1 Schiebetor (kurz `033002`, lang `033001`), C2 Garagentor (kurz `034002`, lang `034001`). Die Variable **35739** zeigt im zuletzt aufgenommenen Objektbaum den Wert `Nie`; ein reales SKH-Telegramm ist damit noch nicht nachgewiesen. LCN-Tastenfreigaben aus lassen, SKH-Konfiguration an M51 übertragen und danach den GT2 physisch drücken. Erst wenn 35739 den erwarteten sechsstelligen Wert meldet, ist der Empfang bestätigt.

## v1.2.4 – lokale WLED-Lease und echte Synchronprüfung
Standardmäßig direkte parallele JSON-Ansteuerung der zwei bekannten An-Penta-Plus (0.15.0-b7, MAC und IP geprüft). Vorhandene Frontpresets 1–4 werden als Szenenvorlage für beide Seiten gelesen und auf Grundfarbe/Effekt geprüft; keine vorhandenen Farbpresets werden überschrieben. Je Gerät werden zwei freie Slots 200–250 mit Namen JV Ampel Watchdog AUS/HALTEN eingerichtet und zurückgelesen; der eigene AUS-Slot wird Boot-Preset. Laufzeit-UDP-Gruppen werden isoliert. Start mit Übergang 0 direkt bei Signalwechsel, anschließend Vergleich der tatsächlichen JSON-Felder für Farbe, Effekt, Helligkeit und aktive lokale Playlist. Bei Abweichung beide AUS anfordern und aktuellen Zustand erneut senden. Die lokale Wiedergabeliste endet nach nominell 5 Sekunden ohne Verlängerung im AUS-Slot; Verlängerung ca. alle 2 s. Keine Garantie für Firmware-Hänger oder reale Lichtausgabe; vor Nutzung WLAN-Ausfall, Boot-AUS und Effektkontinuität an beiden Controllern testen. Testsimulation ersetzt keinen Hardwaretest. Die alten Preset-Freigabefelder gelten nur im optionalen Altmodus ohne Watchdog.

## v1.2.5 – einmalige LCN-GT2-Freigabe für bestehende Garage
Nur Instanz #15957 mit bestätigtem M51-Host #30888, String #35739, C2 KURZ=ZU/LANG=AUF/LOS=NONE und exakter Shelly-Zuordnung. Einmalig wird über einen separaten Timer C2 aktiviert und die Endlagenprüfung mit #13220/#21923 gespeichert, wenn die bereits freigegebene Steuerung online ist, das Tor in eindeutiger Endlage ruht, die Fahrrelais AUS und STOP-Relais EIN sind und keine andere Tastenbelegung kollidiert. Kein Torbefehl beim Update, keine Wiederholung alter Host-Telegramme. Masterfreigabe und C1 bleiben unverändert. Spätere manuelle Deaktivierung bleibt erhalten. Andere Instanzen bleiben im Auslieferungszustand gesperrt. Realen GT2-Test unter Sichtkontakt und CS320-Sicherheitsprüfung weiterhin vor Ort durchführen.

## v1.2.6 – schneller Lichtbeginn aus AUS
VM_UPDATE bleibt der primäre Auslöser. Ein lokaler 250-ms-Check der Signal-/Onlinevariablen fängt verspätete Meldungen ab, ohne zusätzliche WLED-Abfragen bei unverändertem Zustand. Blink/Breathe/Fade starten mit berechneter heller Pulsphase (WLED 0.15.0-b7). Beim Wechsel aus AUS wird die Zeitbasis nach der ersten parallelen Einschaltanforderung erneut gesetzt, weil WLED sie beim Einschalten zurücksetzt. Keine Änderung der Farben, Pulsfrequenz, Nachleuchtzeit oder Torsteuerung. Die erste Verifikation erfolgt nach 250 ms. Der Status zeigt die API-Dauer, nicht die gemessene optische Latenz. Lokaler Watchdog bleibt beim Phasenbefehl unverändert. Realen Lichtbeginn und Synchronität vor Ort prüfen.

## v1.2.7 – C2-Regression und Endlagen-ID-Korrektur
Die eindeutig bekannte Instanz #15957 kann alte, bekannte falsche Status-/Endlagen-IDs nur mit vollständiger geprüfter Zuordnung zu Shelly #22849 auf #13220 (AUF) und #21923 (ZU) korrigieren. Unbekannte IDs und andere Instanzen werden nicht automatisch umgedeutet. Einmalige C2-Freigabe erneut vorgesehen, bestehende Masterfreigabe und tatsächliche Endlagen-/STOPP-Sperren bleiben wirksam. Host-Variable #35739 wird bei ApplyChanges erneut für VM_UPDATE registriert. Auswertung des tatsächlichen Ereigniswertes statt erneutem Lesen einer eventuell bereits durch LOS überschriebenen Variablen. Fehlende Ereignisdaten werden nicht als Fahrt gewertet. LCN-Diagnose enthält auch den Grund eines abgelehnten Torbefehls. Keine Änderung am WLED-Modul oder der C1-Belegung. Realer Funktionstest erforderlich.

## v1.2.8 – iPhone/WebKit-Kachelkorrektur
Nur die Darstellung der AUF-, STOP- und ZU-Icons geändert. Native Button-Inhaltsausrichtung und Container-Höheneinheiten werden für Icons nicht mehr verwendet. Je ein absolut positioniertes SVG mit quadratischer ViewBox und xMidYMid meet hält Kreis und Symbol innerhalb der jeweiligen Karte. Farben, Tastenaufteilung, Positionsanzeige, Bedienbarkeit sowie Tor-, LCN- und Ampellogik unverändert. Automatische HTML/JS-Regressionstests ergänzt. Realen iPhone-WebView nach Update neu öffnen und optisch prüfen.

## 1.2.26 / Build 32

C1 KURZ (Schiebetor): bei bestätigtem Stillstand ZU, bei Fahrt AUF/ZU, widersprüchlicher oder fehlender Rückmeldung STOP. Verwendet die vorhandenen Statusvariablen #56511, #32243 und #20465 des Shelly #46468 sowie die vorhandenen Schiebetor-Skripte. Keine neue Freigabe und keine Änderung bestehender LCN-Freigaben, C2, Garagentor-Bedienung, GPS oder Sicherheitskreise. C1 LANG und LOS unverändert. Kein Fahrbefehl bei Modulupdate.
