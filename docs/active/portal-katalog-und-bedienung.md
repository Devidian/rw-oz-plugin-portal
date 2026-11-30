# Portal-Erweiterung nach der Erstveröffentlichung

## Ziel und Zuständigkeiten

Das Portal erhält die verifizierten öffentlichen OZ-Plugins, zweisprachige
Bedienung und Installationshinweise, ein eigenes Banner und Logo sowie
schnellere Projekt- und Patch-Notes-Ansichten. Plugin-Repositories bleiben
die Quelle für ihre technischen Anforderungen und Releases.

- [x] Bedienung und Installation in Deutsch und Englisch prüfen.
- [x] Theme- und Sprachschalter, Banner, Logo und breite Ansicht prüfen.
- [x] Öffentliches Repository-Inventar in Vorschau und Paket ausliefern.
- [x] Cache-Zugriff, Pagination und Aktualisierung nach Refresh prüfen.
- [x] Frontend- und PHP-Checks sowie das vollständige lokale Paket prüfen.

## Katalog und Installation

Die Allowlist enthält 16 öffentliche OZ-Plugin-Repositories mit README
und mindestens einem veröffentlichten GitHub Release. Sie umfasst auch
OZ Factions und OZ Service NPC. Portal, Relays, Dienste, Java-Vorgänger
und Maven-Template gehören nicht zur Unity-Plugin-Liste. Die drei
bereits verwendeten Slugs bleiben gültig.

Die Projektseiten zeigen eine allgemeine Anleitung auf Deutsch und
Englisch. Die Standarddatei `docs/installation.md` war bei der Prüfung
in keinem der 16 Repositories vorhanden. Projektanleitungen und
Anforderungen bleiben in ihren jeweiligen Repositories. Die Installation
verlinkt die README und zeigt vorhandene offizielle Release-Dateien.
[Installationshinweise des Rising-World-Entwicklers](https://forum.rising-world.net/thread/12670-help-getting-plugins-for-new-version/)

## Bildmaterial

Banner und Logo wurden mit dem integrierten ImageGen erzeugt und für den
Webroot als WebP kodiert.

**Banner-Prompt**

> Use case: stylized-concept. Generate an original wide web banner background for the OZ Plugin Portal, a community portal for sandbox server extensions. Wide cinematic panoramic composition, seen from a grounded elevated angle over a lush believable forest valley and rocky sandstone cliffs, a crafted stone circular gateway with restrained emerald light on the right side, a few timber constructions in the distance, atmospheric evening light with subtle emerald and deep slate palette. Left half is quieter and dark enough for overlaid white HTML title text. Rich high-quality game-environment illustration, not a screenshot or recreation of a particular game or existing asset. Important details centered vertically for a shallow responsive crop. No text, no letters, no logo, no watermark.

**Logo-Prompt**

> Use case: logo-brand. Create an original compact square portal logo mark for the OZ Plugin Portal. Center an angular stone gateway emblem enclosing a simple vivid emerald diamond, with deep slate opaque shapes and clean crisp bold edges. Flat contemporary emblem suitable for a 32–48px sidebar badge or favicon, readable in light or dark themes. Keep a balanced compact silhouette with generous transparent exterior padding, genuinely transparent background, no drop shadow outside the mark, no letters, no text, no watermark.

## Cache und Nachweise

Die bisherige Produktion lieferte bei einem einzelnen GPS-Messpaar
die Projektantwort in 2,55 / 0,22 Sekunden und Patch Notes in
10,94 / 0,25 Sekunden. Die zweite Anfrage traf den vorhandenen Cache.

Der neue Stand zeigt bereits bekannte Projektdaten vor der
GitHub-Metadatenantwort. PHP verwendet den Latest-Endpunkt für die
stabile Version und speichert die normalisierte Patch-Historie über
alle Seiten hinweg. GitHubs Tag-Liste löst mehrere Release-Tags pro
Anfrage auf. Fehlende Tags werden einzeln geprüft. GitHub-Objekte,
Vergleiche und Commit-Seiten mit festem SHA können innerhalb derselben
Refresh-Generation wiederverwendet werden.
[GitHub List repository tags](https://docs.github.com/en/rest/repos/repos#list-repository-tags)

Der HTTP-Fixture reduzierte die kalte Patch-Historie von 19 auf 11
GitHub-Anfragen. Wiederholung und Folgeseite benötigten keine weitere
GitHub-Anfrage. In der lokalen Vorschau mit echten GitHub-Daten fiel
ein kalter GPS-Abruf von 13,45 auf 8,07 Sekunden. Wiederholung und
Folgeseite lagen bei je 0,002 Sekunden. Diese lokale Stichprobe ist
keine STRATO-Messung. Bei vollständigem Cache-Miss bleiben GitHub-Abrufe nötig.

Chromium bestätigte 16 Einträge, breite Desktop-Ansicht, fehlenden
horizontalen Überlauf auf Mobilgeräten, sichtbare Bilder sowie Themen-,
Sprach-, README- und Download-Navigation. Alle 16 READMEs wurden lokal
über die API mit echten GitHub-Daten geprüft. Veröffentlichte Release-
Assets wurden zusätzlich für Factions und Service NPC bestätigt.

34 Frontend-Tests, 13 PHP-HTTP-Tests, PHP-Fixtures, Build und der lokale
Apache-/PHP-Pakettest bestanden.

## Rollout und Rückfall

Die Paket-Allowlist bildet den freigegebenen Katalog ab. Eine im privaten
`config/local.php` ausdrücklich gesetzte Projektliste hat weiterhin
Vorrang. Beim nächsten genehmigten Deployment muss der bestehende
Drei-Projekte-Override entfallen, damit die Paket-Allowlist wirksam wird.
Die privaten GitHub- und Refresh-Zugangsdaten bleiben in dieser Datei.
Der [STRATO-Plan](../policies/strato-deployment.md) beschreibt Rückfall
und Prüfung der Zielpfade.
