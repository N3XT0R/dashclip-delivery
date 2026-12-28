# Barrierefreiheit

Maßstab ist WCAG 2.2, Stufe AA. Diese Checkliste hält fest, was geprüft ist, womit und was noch offen ist.
Die öffentliche Erklärung steht unter `/barrierefreiheit` (`lang/*/accessibility.php`). Ändert sich hier etwas
Wesentliches, muss auch sie angepasst werden.

## Automatische Prüfung

`tests/Accessibility/check.mjs` öffnet Seiten in Chrome, hell und dunkel sowie in Desktop- und Handybreite, und meldet:

- fehlende Sprache, Titel, Hauptbereich oder Hauptüberschrift und übersprungene Überschriftenebenen
- Bedienelemente und Bilder ohne Namen im Accessibility-Baum des Browsers
- Textkontrast unter AA
- Elemente, denen man den Tastaturfokus nicht ansieht
- zu kleine und zu eng stehende Klickziele sowie seitliches Scrollen

Die CI prüft damit die öffentlichen Seiten bei jedem Push. Lokal gegen eine laufende Instanz:

```bash
node tests/Accessibility/check.mjs http://localhost:8000 / /impressum
```

Texte auf Bildern und Verläufen kann das Werkzeug nicht bewerten, sie brauchen einen Blick von Hand.

## Checkliste (Stand 28.12.2026)

| Bereich | Automatisch, hell und dunkel | Tastatur | Offen |
|---|---|---|---|
| Öffentliche Seiten, Blog, Rechtliches | ohne Befund | Fokus sichtbar | Screenreader |
| Anmeldung, Registrierung, Passwort vergessen | ohne Befund | Fokus sichtbar | Screenreader |
| Upload mit Zeitleiste | ohne Befund | Griffe sind Schieberegler mit Namen, Zeitfelder als Alternative | Screenreader |
| Videos, Videoverlauf | ohne Befund | Fokus sichtbar | Screenreader |
| Meine Angebote | ohne Befund | Fokus sichtbar | Screenreader |
| Sichtung | ohne Befund | Öffnen und Blättern geprüft, Abspielen über Knopf oder Player | Screenreader |
| Statistik, Jahresrückblick | ohne Befund | Werte stehen in Tabellen mit Spaltenköpfen | Screenreader |
| Download-Center, Verlauf, Kanalauswahl, Team, Webhooks, WebDAV, Profil | ohne Befund | Fokus sichtbar | Screenreader |
| Kanaleinstellungen, Dialoge außer der Sichtung, Administration | nicht geprüft | nicht geprüft | vollständig |

## Bekannte Grenzen

- Eingereichte Videos haben keine Untertitel und keine Bildbeschreibung.
- Das Spiel verlangt schnelle Reaktionen. Keine Funktion der Plattform hängt davon ab.
- Ein Durchgang mit echten Screenreadern (NVDA, VoiceOver, TalkBack) steht aus.
