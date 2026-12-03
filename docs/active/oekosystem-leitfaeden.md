# Leitfäden für das OZ-Ökosystem

## Ziel und Grenzen

Die Portalnavigation erschließt Installation, Updates und die
Infrastruktur des OZ-Ökosystems. Bestehende Projektlinks, GitHub-Inhalte,
Releases und Patch Notes bleiben kompatibel. Der Auftrag umfasst lokale
Implementierung und Validierung.

## Zuständigkeiten und Ablauf

- [x] Portalstruktur und technische Quellen der beteiligten Repositories bestimmen.
- [x] Navigation und Routen mit themenabhängigen Statusfarben umsetzen.
- [x] Deutsche und englische Leitfäden anhand der Owner-Quellen prüfen.
- [x] Links zwischen Leitfäden und Projektseiten ergänzen.
- [x] Build, Tests, Direktaufrufe und Bedienung in beiden Themes prüfen.

Die Leitfäden bündeln komponentenübergreifende Schritte und verlinken
kanonische Referenzen. Game-Server-Image, Renderer, Manager, Relays und
Plugins besitzen ihre technischen Verträge. Die Plugin-Dokumente bleiben
über den bestehenden, GitHub-gestützten Abruf erreichbar. Portal-Leitfäden
werden mit Vue ausgeliefert und verwenden denselben Markdown-Parser und
Sanitizer. Ihre Linkregeln gelten ausschließlich für versionierte Leitfäden.

## Risiken und Akzeptanz

Die öffentlich unterstützten Konfigurationen und Artefakte bestimmen die
Beispiele. Abweichungen zwischen gewünschtem Ablauf und vorhandenem
Code sind anhand der zuständigen Repositories zu dokumentieren.
Beispiele verwenden generische Adressen, Ports und Platzhalter für
Zugangsdaten. Die vorhandenen Plugin- und Rechtstext-Routen, Tastatur-
und Touch-Bedienung sowie helles und dunkles Theme werden geprüft.

## Abnahme am 2. Dezember 2026

- Acht Leitfäden in zwei Sprachen und zwei Einstiegsrouten. Chromium
  bestätigte alle Direktaufrufe, die Rücknavigation, aktive und
  aufgeklappte Einträge, Tastaturfokus, mobile Darstellung und den Zugriff
  bei ausgefallener Katalog-API. Aktive Navigationstexte lagen in den
  geprüften Zuständen in beiden Themes über 4,5:1.
- 36 Vue-Tests, 13 PHP-HTTP-Tests, Lint, Typecheck, Build, CodeMap und der
  lokale Apache/PHP-Pakettest bestanden. Die Compose-Beispiele für
  Spielserver, Stargate, GIRS und den kanonischen Renderer-Schnellstart
  wurden mit `docker compose config` geprüft. Die offiziellen und die
  in den Plugins voreingestellten Relay-Endpunkte sowie der voreingestellte
  Manager-WebSocket beantworteten den Handshake mit HTTP 101.
- Windows-Updates sind im aktuellen OZ Tools standardmäßig deaktiviert und
  können über `allowWindowsUpdate` eingeschaltet werden. Die Anleitung
  erklärt Dateisperren und den manuellen Updatepfad.
- Der Manager-Leitfaden dokumentiert Source-Builds und die vorhandenen
  Einzelbeispiele. Ein vollständiger öffentlicher Manager-Compose-Stack
  fehlt. Die verlinkten GitHub-Quellen waren erreichbar; bei zwei
  vorübergehenden HTTP-503-Antworten bestätigte die Raw-Ansicht die Dateien.
- Die gesonderte Discord-Einwilligung an der Relay-Bridge ist anhand des
  dokumentierten GIRS-Protokolls nicht belegt.

Die Abnahme umfasst Quellcode, Konfigurationsbeispiele, öffentliche
Verbindungsprüfungen und das lokale Portal. Eine praktische Installation
im Spiel und Starts eigener Infrastrukturinstanzen stehen noch aus.

Der nachfolgend beauftragte STRATO-Upload und die Live-Prüfung sind im
[Rollout-Nachweis](../handoff/strato-rollout.md#ökosystem-leitfäden-vom-2-dezember-2026)
festgehalten.
