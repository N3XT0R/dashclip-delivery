# Abläufe

## Upload und Verarbeitung

```mermaid
sequenceDiagram
    autonumber
    actor E as Einsender
    participant UI as Bereich für Einsender
    participant UC as UploadVideoUseCase
    participant DB as Datenbank
    participant EV as VideoQueuedForIngest
    participant L as DispatchVideoIngestJobListener
    participant Q as Horizon
    participant J as ProcessVideoIngestJob
    participant P as IngestPipeline
    participant N as NotifyUserVideoCompleted

    E->>UI: Datei, Start und Ende wählen
    UI->>UC: handle(file, startSec, endSec, user)
    UC->>DB: Video im aktuellen Team und Clip anlegen (Transaktion)
    UC-)EV: dispatch(video, user)
    EV->>L: handle()
    L->>Q: ProcessVideoIngestJob einstellen
    UC-->>UI: Video
    UI-->>E: "Wird verarbeitet"
    Q->>J: handle()
    J->>P: handle(IngestContext)
    loop Schritte
        P->>P: prüfen, validieren, Hash, ähnliche Videos,<br/>Vorschau, Hochladen
    end
    P-)N: VideoCompleted
    N-->>E: Benachrichtigung und Mail
```

WebDAV-Uploads laufen über `ZipUploadedListener` und `ProcessWebDavZipJob`: das ZIP wird entpackt,
und jede enthaltene Datei geht in denselben Ablauf. `AssignWebDavUploaderUseCase` ordnet neue Videos dem
in der CSV genannten Konto zu, sonst dem Hochladenden. Das Team bekommt ein importiertes Video über
`VideoService::assignVideoToOwnTeam`: es ist das Team, in dem der Einsender zuletzt gearbeitet hat, sonst sein
persönliches Team. Im Upload-Formular kann sich der Einsender Clipbereiche um plötzliche Bildwechsel
vorschlagen lassen (`SceneSuggestionService`, lokal mit FFmpeg).

## Wochenlauf: verteilen und benachrichtigen

```mermaid
sequenceDiagram
    autonumber
    participant S as Zeitplaner (Mo 08:00)
    participant W as weekly:run
    participant X as AssignmentRepository
    participant D as AssignmentDistributor
    participant N as OfferNotifier
    participant M as MailService
    actor K as Kanal

    S->>W: starten
    W->>W: assign:uploader
    W->>X: assign:expire
    X->>X: fällige Angebote auf expired,<br/>ChannelVideoBlock setzen
    W->>D: assign:distribute
    D->>D: Batch(assign) starten
    D->>D: Pool sammeln, nach Uploader teilen,<br/>Bundles bilden, Kanäle wählen
    D->>X: Angebote (queued) anlegen
    W->>W: videos:mark-distributed
    W->>N: notify:offers
    N->>X: bereite Angebote je Kanal auf notified,<br/>expires_at setzen
    N->>M: sendNewOfferMail(channel, batch, expiry)
    M-->>K: Mail mit signiertem Angebotslink
    N->>N: Batch(notify) mit Mail-Zahl anlegen
```

## Angebotsseite aus der Mail

```mermaid
sequenceDiagram
    autonumber
    actor K as Kanal
    participant OC as OfferController
    participant ZC as ZipController
    participant PS as OfferDownloadPreparationService
    participant Q as Horizon
    participant BJ as BuildZipJob
    participant ZS as ZipService
    participant C as DownloadCacheService
    participant R as Reverb

    K->>OC: GET /offer/{batch}/{channel} (signiert)
    OC-->>K: Angebotsliste mit Vorschau
    K->>ZC: POST /zips/{batch}/{channel} (Auswahl)
    ZC->>PS: prepare(request, channel, ids, batch)
    PS->>C: init(jobId)
    PS->>Q: BuildZipJob einstellen
    PS-->>K: jobId, Einzel-Links, progressUrl, downloadUrl
    Q->>BJ: handle()
    BJ->>BJ: nicht verfügbare Angebote als skipped melden
    BJ->>ZS: build(batch, channel, items, jobId)
    loop jede Datei
        ZS->>C: Dateistatus setzen
        ZS-)R: ZipProgressUpdated
        R-)K: Fortschritt
    end
    ZS->>ZS: info.csv anlegen, ZIP schließen
    ZS->>C: Status ready
    K->>ZC: GET /zips/{id}/download
    ZC->>ZC: Angebote als picked_up markieren,<br/>Download-Einträge schreiben
    ZC-->>K: ZIP-Datei
    K->>OC: POST /offer/{batch}/{channel}/unused
    OC-->>K: nicht verwendete Videos auf rejected
```

## Export in "Meine Angebote"

```mermaid
sequenceDiagram
    autonumber
    actor K as Kanalbetreiber
    participant MO as MyOffers (Filament)
    participant EX as OfferExporter
    participant Q as Horizon
    participant BJ as BuildOfferExportZipJob
    participant ZS as ZipService
    participant FS as OfferExportFileService
    participant CJ as OfferExportCompletionJob
    participant NO as OfferDownloadReadyNotification
    participant DC as OfferExportDownloadController

    K->>MO: Angebote wählen, "Herunterladen"
    MO->>EX: Export starten (channel_id)
    MO-->>K: "Download wird vorbereitet"
    EX->>Q: BuildOfferExportZipJob einstellen
    Q->>BJ: handle()
    BJ->>ZS: buildArchive(path, channel, items, jobId)
    ZS-->>BJ: gepackte Angebote
    BJ->>FS: writePackedIds(export, ids)
    BJ->>BJ: Zeilenzahlen am Export speichern
    Q->>CJ: handle()
    CJ->>NO: notify(user)
    NO-->>K: Glocke (Reverb) und Mail "Download bereit"
    K->>DC: GET /offers/exports/{id}/download
    DC->>DC: gepackte Angebote als picked_up markieren
    DC-->>K: ZIP mit Videos und info.csv
```

## Kanalzugang beantragen und freigeben

```mermaid
sequenceDiagram
    autonumber
    actor E as Einsender
    actor A as Admin
    actor K as Kanal-Mailadresse
    participant CA as CreateChannelApplication
    participant AA as ApproveChannelApplication
    participant T as ActionToken
    participant H as HandleChannelAccessApproval
    participant AC as ApproveChannelAccess

    E->>CA: Antrag für neuen oder bestehenden Kanal
    CA->>CA: ChannelApplication(pending)
    A->>AA: Antrag auf approved setzen
    alt neuer Kanal
        AA->>AA: Kanal anlegen, Rolle channel_operator vergeben
    else bestehender Kanal
        AA-)K: ChannelAccessRequested, Mail mit Bestätigungslink
        K->>T: Link öffnen und bestätigen
        T-)H: ActionTokenConsumed
        H->>AC: handle(application)
    end
    AC->>AC: Benutzer dem Kanal zuordnen, Antrag approved
    AC-->>E: ChannelAccessApprovedNotification
```

## REST-API mit OAuth

```mermaid
sequenceDiagram
    autonumber
    participant C as API-Client
    participant O as OAuth-Server
    participant MW as Middleware
    participant AC as Api-Controller
    participant S as Dienste und Anwendungsfälle

    C->>O: Token anfordern (Scopes z. B. offers:read)
    O-->>C: Access-Token
    C->>MW: GET /api/v1/offers (Bearer)
    MW->>MW: auth:api, scope:offers:read,<br/>standard.permission:View:MyOffers
    alt nicht berechtigt
        MW-->>C: 401 oder 403
    else berechtigt
        MW->>AC: index()
        AC->>S: Angebote laden, filtern, sortieren
        S-->>AC: Daten
        AC-->>C: 200 JSON
    end
```

## Team anlegen und per E-Mail einladen

```mermaid
sequenceDiagram
    autonumber
    actor O as Teambesitzer
    actor I as Eingeladene Person
    participant RT as RegisterTeam
    participant TR as TeamRepository
    participant TM as TeamMembers
    participant MS as TeamMembershipService
    participant IC as TeamInvitationController

    O->>RT: Team "Familie Müller" anlegen,<br/>optional bisherige Videos übernehmen
    RT->>TR: createTeamForOwner(owner, name)
    RT->>TR: copyChannelSelection(persönliches Team, neues Team)
    opt Videos übernehmen
        RT->>RT: Videos des persönlichen Teams verschieben
    end
    RT->>TR: rememberCurrentTeam(owner, team)
    O->>TM: E-Mail-Adresse einladen
    TM->>MS: invite(team, owner, email)
    MS->>MS: nur Besitzer, nie das persönliche Team,<br/>keine bestehenden Mitglieder
    MS-)I: TeamInvitationMail mit Link (nur Hash gespeichert)
    I->>IC: GET /team-invitations/{token} (angemeldet)
    IC->>MS: accept(token, user)
    MS->>MS: Link gültig und an diese Adresse?
    MS-->>I: Mitglied, Team erscheint im Teammenü
```

Es gibt keine Auswahl aus der Benutzerliste: wer eingeladen wird, entscheidet allein die E-Mail-Adresse.
Das Teammenü erscheint erst mit einem geteilten Team; ohne eines bietet das Benutzermenü "Team
anlegen" an.

## Webhook-Zustellung

```mermaid
sequenceDiagram
    autonumber
    participant OB as VideoObserver /<br/>DownloadObserver
    participant ES as WebhookVideoEventService
    participant PB as WebhookPublisher
    participant Q as Horizon
    participant J as SendWebhookDeliveryJob
    participant DS as WebhookDeliveryService
    participant G as WebhookUrlGuard
    participant E as Empfangendes System

    OB->>ES: Upload fertig, Status geändert<br/>oder Download durch Kanal
    ES->>PB: publish(team, event, data)
    PB->>PB: WebhookDelivery(pending) je<br/>aktivem, abonniertem Endpunkt
    PB->>Q: SendWebhookDeliveryJob einstellen (nach Commit)
    Q->>J: handle()
    J->>DS: attempt(delivery)
    DS->>G: resolveTarget(url)
    alt Adresse in privatem Netz
        G-->>DS: abgelehnt
        DS-->>J: failed, kein neuer Versuch
    else öffentliche HTTPS-Adresse
        DS->>E: POST JSON, X-Dashclip-Signature,<br/>X-Dashclip-Delivery (ohne Weiterleitungen)
        alt 2xx
            DS->>DS: succeeded
        else Fehler oder Zeitüberschreitung
            DS-->>J: Ausnahme, neuer Versuch<br/>nach 1, 5, 15, 60 Minuten
        end
    end
```

Die Signatur ist `HMAC-SHA256(secret, timestamp + "." + body)`. Das Geheimnis wird erzeugt oder vom
Teambesitzer selbst vergeben und verschlüsselt gespeichert.

### Testsendung beim Anbinden

```mermaid
sequenceDiagram
    autonumber
    actor O as Teambesitzer
    participant WR as WebhookResource
    participant TS as WebhookTestService
    participant DS as WebhookDeliveryService
    participant E as Empfangendes System

    O->>WR: "Testereignis senden", Ereignis wählen
    WR->>TS: samplePayload(event)
    TS-->>WR: Beispieldaten in echter Form, "test": true
    WR-->>O: Vorschau des JSON
    O->>WR: "Jetzt senden"
    WR->>TS: send(webhook, event)
    TS->>DS: attempt(delivery), sofort und einmal
    DS->>E: POST
    E-->>DS: Antwort
    TS-->>WR: succeeded oder failed
    WR-->>O: "Zugestellt, HTTP 200" oder Fehlergrund
```

## Ähnliche Videos erkennen und prüfen

```mermaid
sequenceDiagram
    autonumber
    participant P as IngestPipeline
    participant ST as DetectSimilarVideosStep
    participant FS as VideoFingerprintService
    participant DS as VideoSimilarityDetectionService
    participant SS as VideoSimilarityService
    participant R as VideoSimilarityRepository
    actor A as Admin

    P->>ST: handle(context)
    ST->>DS: detect(video, path)
    DS->>FS: fingerprint(path): 1 Bild je Sekunde,<br/>Differenz-Hash je Bild (FFmpeg)
    DS->>R: Fingerabdruck speichern
    loop frühere Videos mit Fingerabdruck
        DS->>SS: score(neu, früher)
        SS->>SS: Vorprüfung, dann Vergleich<br/>über verschobene Abschnitte
    end
    DS->>R: VideoSimilarityMatch(open) ab Wert 0,8
    A->>A: Seite "Ähnliche Videos" öffnen
    A->>R: bestätigen oder verwerfen
```

Erkannt werden neu kodierte, verkleinerte, farblich veränderte und gekürzte Kopien. Der Schritt hält den
Ingest nie auf: scheitert er, wird nur eine Warnung geloggt.
