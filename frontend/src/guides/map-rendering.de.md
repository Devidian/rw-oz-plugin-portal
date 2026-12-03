Der Renderer erzeugt aus erkundeten Terrain-Daten Kartenkacheln für einen oder mehrere Spielserver. Der [Rising World Manager](/infrastructure/rising-world-manager) ist optional.

## Architektur

```text
Spieler → Spielserver mit OZ Admin Utils
                   ↑ Terrain-Abruf
                Renderer → Kachelhost
                            ├─ Metadaten → Manager-Backend → Browser
                            └─ Kacheln ────────────────────→ Browser
```

Admin Utils speichert die Rohdaten der Welt. Der Renderer fragt die nativen Kartenrouten direkt ab und erzeugt PNG-Kacheln. Der Browser lädt die veröffentlichten Dateien. Die optionale Satellitenebene steht zur Verfügung, sobald Admin Utils Aufnahmen liefert und der Renderer daraus Kacheln veröffentlicht hat.

## Installation

Voraussetzungen sind OZ Tools, OZ Admin Utils ab Version 0.10.2 für den Terrain-Export, Netzwerkzugriff auf die HTTP-Schnittstelle des Spielservers, persistenter Speicher und ein Webserver für die Kacheln. Die öffentliche HTTPS-Variante benötigt Docker Engine mit Compose, einen eigenen DNS-Namen und erreichbare TCP-Ports 80 und 443.

Der [offizielle Compose-Schnellstart](https://github.com/Devidian/rw-map-rendering#docker-hub-quick-start-https-map-host) enthält Renderer, Caddy und die zusammengehörigen Dateien `compose.yml`, `.env`, `server-config.json`, `Caddyfile` und `empty.png`. Für Installationen ohne Docker gibt es [Anleitungen für Linux und Windows](https://github.com/Devidian/rw-map-rendering#native-host-setup).

Erzeuge für fehlende Kacheln eine transparente 1×1-PNG neben der Compose-Datei. Sie ersetzt einen eventuell undurchsichtigen Platzhalter aus einem älteren Schnellstart.

```sh
printf '%s' 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=' | base64 -d > empty.png
```

1. Erstelle die Dateien aus dem Schnellstart und konfiguriere `MAP_HOSTNAME` und `ACME_EMAIL`.
2. Trage in `server-config.json` unter `ip` und `port` die öffentliche Spielserver-Adresse und den Spielport ein. `baseUrl` ist die HTTP-Schnittstelle, beispielsweise `http://game.example.org:4254`. Der Renderer muss sie erreichen können.
3. Verwende das persistente Volume für `MAP_ROOT_DIR` und starte den Dienst.

Beispiel für `server-config.json` mit einem Spielserver:

```json
[
  { "ip": "203.0.113.10", "port": 4255, "baseUrl": "http://203.0.113.10:4254", "name": "Meine Spielwelt" }
]
```

```sh
docker compose up -d
docker compose ps
docker compose logs -f renderer web
```

## Spielserver und Manager verbinden

Aktiviere die Plugin-Webserverrouten des Spielservers mit `Server_WebserverExposePlugins=true` in `server.properties` und starte ihn nach dieser Änderung neu. Setze in den Admin-Einstellungen von [OZ Admin Utils](/plugins/oz-admin-utils) `enableMapGen=true` und `exposeMapData=true`. `general.onlyAdminMapGen` beschränkt die Erfassung auf Administratoren. Der Renderer erhält anschließend Geländedaten ohne Anmeldung. Prüfe die Route mit `GET /plugins/oz---admin-utils/map?limit=1` für eine Welt, deren Terrain veröffentlicht werden darf.

Für die Manager-Erkennung aktiviere `exposeNativeInfo` und setze `general.nativeMapUrl` auf die vollständige weltbezogene Kartenadresse und `general.nativeAdminUid` auf die numerische Steam-ID des Serverbetreibers. Optional ergänzt `general.nativeAdmins` weitere Administratoren. Die Werte werden im Admin-Menü oder der weltbezogenen Datei `Plugins/OZAdminUtils/settings.<world>.json` gesetzt. Erhalte die bestehende JSON-Struktur. [Admin-Utils-Konfiguration](https://github.com/Devidian/rw-plugin-oz-admin-utils#native-webserver-test-route)

Die Server-ID der Kacheln wird aus exakt der konfigurierten Spielserver-IP und dem Spielport abgeleitet. Berechne den Hash mit deinen eigenen Werten.

```sh
printf '203.0.113.10:4255' | sha256sum | cut -c1-24
```

Stelle `server-` vor das Ergebnis und prüfe `https://map.example.org/<server-id>/metadata.json`. Setze `nativeMapUrl` auf `https://map.example.org/<server-id>`. Der Manager verwendet die in den Metadaten angegebene Kachel-URL.

## Wartung und Fehlersuche

Prüfe bei fehlenden Kacheln die Kartenerfassung, erkundete Gebiete, die Exportfreigabe, Erreichbarkeit, Renderer- und Webserver-Logs sowie DNS und TLS. Sichere Renderer-Volume, Konfiguration und Welt-Datenbank vor Updates.

Admin Utils kann bestätigte Quelldaten optional nach sieben Tagen bereinigen. Dazu dienen `general.mapSourceCleanupEnabled`, `general.mapRendererAckToken` und derselbe private Wert im Renderer als `mapAckToken`. Aktiviere die Bereinigung erst nach vollständiger Synchronisierung und erfolgreicher Bestätigung. Verwende einen maßgeblichen Renderer je Welt. Bei Verlust des Renderer-Volumes stehen entfernte Quellen erst nach erneuter Erkundung zur Verfügung. Details stehen in der [Renderer-Dokumentation](https://github.com/Devidian/rw-map-rendering). `docker compose down` stoppt die Dienste und erhält die Volumes.

[Renderer auf GitHub](https://github.com/Devidian/rw-map-rendering) · [Container-Image](https://hub.docker.com/r/devidian/rw-map-rendering) · [Docker-Spielserver](/infrastructure/docker-game-server) · [OZ Admin Utils](/plugins/oz-admin-utils)
