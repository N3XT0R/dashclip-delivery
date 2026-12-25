# Zeitplan

Geplante Befehle aus `routes/console.php`.

```mermaid
gantt
    title Tagesablauf der geplanten Befehle
    dateFormat HH:mm
    axisFormat %H:%M

    section Täglich
    Datenbank aufräumen            :t1, 02:00, 15m
    Abgelaufene Angebote beenden   :t2, 03:00, 15m
    Verteilte Videos markieren     :t3, 03:30, 15m
    Gelöschte Videos bereinigen    :t4, 04:00, 15m
    Inaktive Benutzer erinnern     :t5, 09:00, 15m

    section Montags
    Wochenlauf                     :t6, 08:00, 30m
```

| Takt              | Befehle                                                                           |
|-------------------|-----------------------------------------------------------------------------------|
| jede Minute       | Geplante Blogbeiträge veröffentlichen, Dropbox-Token bei Bedarf erneuern          |
| alle 5 Minuten    | Horizon-Snapshot                                                                  |
| alle 10 Minuten   | Uploader zuordnen, Mail-Antworten einlesen                                        |
| alle 15 Minuten   | Videos Teams zuordnen, WebDAV einlesen, hängende, fehlgeschlagene und nie gestartete Verarbeitungen neu einstellen |
| stündlich         | FFmpeg-Temp, abgelaufene ZIPs und Nicht-ZIP-Dateien im WebDAV aufräumen           |
| täglich           | Fehlende Ingest-Schritte neu einstellen und die Zeiten oben                       |
| montags 08:00     | `weekly:run`: assign:uploader, assign:expire, assign:distribute, videos:mark-distributed, notify:offers, danach der Wochenbericht |

Befehle, die gemeinsame Daten ändern, laufen mit `--isolated`: ein zweiter Start desselben Befehls endet
mit `ALREADY_RUNNING` und wird geloggt, die Sperre verfällt nach einer Stunde. Erfolg und Fehlschlag
jedes geplanten Befehls hält `ScheduledTaskRun` für die Systemübersicht fest.

```mermaid
flowchart LR
    weekly([weekly:run]) --> u[assign:uploader] --> x[assign:expire] --> d[assign:distribute] --> m[videos:mark-distributed] --> n[notify:offers] --> r[Wochenbericht<br/>einmal je Kalenderwoche]
```

Scheitert ein Schritt, bricht der Lauf dort ab und verschickt trotzdem den Wochenbericht. Ausnahmen:
ein Schritt, der schon anderswo läuft, wird übersprungen, und scheitert `assign:distribute` nur für
einzelne Einsender, geht es mit den verfügbaren Angeboten weiter. `notify:offers` läuft nur in der
Produktion.
