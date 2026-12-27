# Verteilung der Videos

Aktivitätsdiagramm zu `AssignmentDistributor::distribute()`.

```mermaid
flowchart TD
    start([assign:distribute]) --> batch[Batch vom Typ assign starten]
    batch --> pool[Pool sammeln:<br/>neue, nicht zugewiesene,<br/>abgelaufene und erneut<br/>eingereichte Videos]
    pool --> empty{Pool leer?}
    empty -- ja --> abort([Batch beenden, nichts zu tun])
    empty -- nein --> split[Pool nach Team oder<br/>Uploader aufteilen]
    split --> each{Nächster<br/>Uploader-Pool?}
    each -- keiner --> finish[Batch mit Statistik beenden] --> ende([Ende])
    each -- ja --> bundles[Bundles vervollständigen]
    bundles --> channels[Kanäle und<br/>Wochenquoten vorbereiten]
    channels --> groups[Gruppen bilden:<br/>Videos eines Bundles bleiben zusammen]
    groups --> preload[Vorladen: aktive Sperren,<br/>bereits angebotene Kanäle,<br/>bevorzugter Kanal]
    preload --> group{Nächste Gruppe?}
    group -- keine --> each
    group -- ja --> pref{Bevorzugter Kanal<br/>gesetzt und frei?}
    pref -- ja --> assignpref[Diesem Kanal anbieten<br/>via_preferred_channel]
    pref -- nein --> pick[Kanal auslosen, gesperrte,<br/>pausierte und volle Kanäle auslassen]
    pick --> found{Kanal gefunden?}
    found -- nein --> group
    found -- ja --> assign[Angebot anlegen<br/>oder nächste Runde öffnen]
    assignpref --> assign
    assign --> quota[Quote des Kanals hochzählen]
    quota --> group

    split -. Fehler im Pool .-> warn[Warnung loggen,<br/>Videos als fehlgeschlagen zählen] -.-> each
```

Für jede Gruppe wird neu gelost. Den Vorrang hat der Kanal mit dem kleinsten Wert aus (Angebote dieser
Woche + Zufallszahl unter 1) * Gewicht. Bei gleichem Gewicht geht also vor, wer in dieser Woche weniger
Angebote hatte, und bei Gleichstand entscheidet das Los. Ein höheres Gewicht stellt einen Kanal zurück:
Mit 3 bekommt er etwa ein Drittel so viele Angebote wie ein Kanal mit 1, mit 999 praktisch nur, was kein
anderer nehmen kann. Kanäle, die ein Video noch nie
hatten, werden vor denen gelost, die es in einer weiteren Runde noch einmal bekommen könnten.

Ein Angebot wird innerhalb einer Transaktion angelegt, die das Video sperrt. Wurde das Video
inzwischen gelöscht, bricht die Anlage mit `VideoUnavailableForOfferException` ab.
