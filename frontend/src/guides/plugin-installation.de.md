[OZ Tools](/plugins/oz-tools/installation) stellt die gemeinsame Grundlage für OZ-Plugins bereit. Installiere zuerst OZ Tools und anschließend die gewünschten Erweiterungen.

## Voraussetzungen

Du brauchst Rising World Unity, Zugriff auf den `Plugins`-Ordner der Spielinstallation oder des dedizierten Servers und für die Verwaltung im Spiel Administratorrechte. Wähle Releases, die zu deiner Spiel- und Pluginversion passen. Prüfe Abhängigkeiten und weitere Voraussetzungen in der README des jeweiligen Plugins.

## 1. OZ Tools manuell installieren

1. Lade das ZIP-Paket des aktuellen stabilen Releases von [OZ Tools auf GitHub](https://github.com/Devidian/rw-plugin-oz-tools/releases) herunter.
2. Entpacke den enthaltenen Pluginordner in `Plugins/` deiner Spiel- oder Serverinstallation. Der Pfad zur JAR muss anschließend `Plugins/OZTools/OZTools.jar` lauten. Die mitgelieferten Unterordner einschließlich `lib` bleiben im Ordner `OZTools`.
3. Starte das Spiel beziehungsweise den dedizierten Server und öffne deine Welt. Prüfe das Startprotokoll, falls OZ Tools nicht geladen wird.

## 2. Weitere Plugins im Spiel installieren

Als Administrator öffnest du mit `/ozt config` die Plugin-Einstellungen. Das Pluginmenü unter `/ozt open` führt ebenfalls zu den Einstellungen. Wähle **Auf Updates prüfen**, damit der Katalog und die verfügbaren Releases geprüft werden. Wähle anschließend in der Liste ein verfügbares OZ-Plugin und **Installieren**. Bestätige den Dialog. Nach der Installation lädt OZ Tools die Plugins neu. Beachte die Rückmeldung im Spiel und prüfe bei Problemen das Serverprotokoll.

```text
OZ Tools installieren → Welt starten → /ozt config
→ Auf Updates prüfen → Plugin auswählen → Installieren → Plugins werden neu geladen
```

Der Katalog enthält freigegebene Projekte. Installiere erforderliche Abhängigkeiten vor dem abhängigen Plugin und beachte dessen dokumentierte Kompatibilität. Bei externen Plugins gelten eigene Freigabe- und Quellenanforderungen.

## Alternative manuelle Installation

Lade das veröffentlichte ZIP des gewünschten Plugins aus dessen Release-Bereich herunter. Entpacke den Pluginordner unter `Plugins/`. Enthält das Archiv JAR und Begleitdateien direkt, erstelle dafür einen eigenen Pluginordner und halte die Dateien und Unterordner zusammen. Installiere alle erforderlichen Abhängigkeiten. Starte den Server neu oder lade Plugins nach den Anweisungen des Projekts neu und prüfe die Startmeldungen.

Die [Pluginübersicht](/) verlinkt die Projektseiten mit Releases und den jeweiligen READMEs. Für Container siehe [Docker Game Server](/infrastructure/docker-game-server). Hinweise für bestehende Installationen findest du unter [Plugin-Updates](/guides/plugin-updates).
