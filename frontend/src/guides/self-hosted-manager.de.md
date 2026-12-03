Ein eigener Rising World Manager besteht aus dem Web-Frontend, dem Backend und MongoDB. Eine eigene Instanz benötigt öffentliche HTTPS-Adressen und kann einen eigenen Kartenrenderer verwenden.

## Architektur und Voraussetzungen

```text
Browser → statisches Frontend (HTTPS)
        → Manager-Backend (HTTPS/WSS) → MongoDB
        → optionaler Kachelhost (HTTPS)

Spielserver mit OZ Tools → Manager-Backend (WSS)
Optional: Renderer → Spielserver mit Admin Utils (Terrain-Abruf)
          Renderer → Kachelhost → Manager-Backend (Metadaten)
```

Das [Frontend](https://github.com/Devidian/devidian-rw-manager) stellt Oberfläche und Kartenansicht bereit. Das [Backend](https://github.com/Devidian/rw-manager-backend) übernimmt Serverdaten, Authentifizierung und WebSockets. MongoDB speichert die aktivierten Daten. Für Serverzusammenführungen sind MongoDB-Transaktionen und ein Replica Set erforderlich. Sichere Datenbank und Backend-Daten vor Updates.

## Backend und Datenbank

Installiere Docker Engine mit Compose und stelle MongoDB bereit. Das Backend-Repository enthält [Compose-Beispiele](https://github.com/Devidian/rw-manager-backend#docker-compose-examples). Die Beispiele sind Ausgangspunkte und müssen um eine passende Datenbankverbindung und die tatsächliche Proxy-Konfiguration ergänzt werden. `ENABLE_STORAGE=true` verlangt `MONGODB_URI`. Für Transaktionen ist ein Replica Set nötig. Richte das Replica Set nach der MongoDB-Dokumentation ein und verwende eigene Zugangsdaten und private Schlüssel.

Wenn du keinen Registry-Zugriff hast, baue das Backend mit dem [Dockerfile des Repositories](https://github.com/Devidian/rw-manager-backend/blob/main/Dockerfile). Verwende im Compose-Beispiel den lokalen Image-Namen.

```sh
docker build -t local/rw-manager-backend .
```

Konfiguriere im Backend unter anderem:

- `ENABLE_DATA=true`, `ENABLE_STORAGE=true` und `MONGODB_URI` für Daten und Speicherung. `MONGODB_DATABASE` legt den Datenbanknamen fest.
- `ENABLE_AUTH=true`, `FORCE_AUTH` passend zu den benötigten geschützten Routen und ein eigenes starkes `AUTH_SESSION_SECRET`.
- `STEAM_OPENID_RETURN_ORIGIN=https://manager.example.org` mit der tatsächlichen öffentlichen HTTPS-Origin des Frontends. Optional verwendet das Backend `STEAM_API_KEY` zur Auflösung von Steam-Anzeigenamen.
- `GAME_CONNECTOR_CREDENTIAL_KEY` als privaten zufälligen Schlüssel mit mindestens 32 Zeichen und `GAME_CONNECTOR_TRUSTED_PROXY_IPS` mit den exakten IP-Adressen der vertrauenswürdigen Reverse-Proxys.

Für die Beispieladresse `manager.example.org` liefert der Proxy das Frontend aus. Leite `/api/`, `/health` und `/ws` an das Backend weiter. Erlaube WebSocket-Upgrades auf `/ws` und auf den API-Live-Routen. Für den Game-Connector setzt der vertrauenswürdige Proxy auf `/ws` die tatsächliche Client-IP in `X-Real-IP`. Der Connector verweigert ohne Schlüssel oder vertrauenswürdigen Proxy die Kopplung. Halte MongoDB im privaten Netz und schütze die Zugangsdaten.

## Frontend einrichten

Das Frontend verwendet `VITE_FIXED_BACKEND_URL` für die HTTPS-Basisadresse des Backends. `VITE_FIXED_BACKEND_ADMIN` bestimmt optional die Steam-ID des Frontend-Superadmins. Die Vite-Werte werden beim Erstellen des Frontends eingebunden. Stelle deshalb beim eigenen Build die Adresse bereit, beispielsweise:

```sh
npm ci
VITE_FIXED_BACKEND_URL=https://manager.example.org npm run build
```

Veröffentliche das Build-Ergebnis unter deiner Frontend-Adresse. Das [Frontend-Dockerfile](https://github.com/Devidian/devidian-rw-manager/blob/main/Dockerfile) führt den Build ohne eigene Build-Argumente für `VITE_FIXED_BACKEND_URL` aus. Ein Umgebungswert am laufenden Container ändert die bereits gebaute Browser-Anwendung nicht. Bei einer eigenen Adresse ist deshalb ein entsprechend konfigurierter eigener Build erforderlich.

## Spielserver verbinden

Installiere [OZ Tools](/plugins/oz-tools). Setze `Server_WebserverExposePlugins=true` in der `server.properties` des Spielservers und starte den Spielserver nach dieser Änderung neu. Öffne `Plugins/OZTools/settings.<world>.json` und ändere die vorhandenen Einträge. Verwende deine öffentliche Backend-Adresse und den WebSocket-Pfad `/ws`.

```json
{
  "web.useWebsockets": true,
  "web.wsTargetUrl": "wss://manager.example.org/ws"
}
```

Dies ist ein Ausschnitt. Ersetze die Datei nicht durch den Ausschnitt, sondern übernimm die Schlüssel in ihre vorhandene Struktur. Die Admin-Einstellungen bieten ebenfalls Zugriff. Tools erzeugt und verwaltet das Connector-Zugangsmaterial lokal. Optional überschreibt `OZ_TOOLS_GAME_CONNECTOR_CREDENTIAL_KEY` den lokalen Verschlüsselungsschlüssel. Beim Wechsel von einer Umgebungsschlüssel-Installation muss der frühere Schlüssel bis zur gezielten Neuverbindung erhalten bleiben. Änderungen werden abhängig von der jeweiligen Einstellungen-Konfiguration neu geladen. Prüfe danach Tools- und Backend-Logs auf erfolgreichen Verbindungsaufbau und Provisionierung. Die automatische Kopplung verlangt einen eindeutigen Match aus durch den vertrauenswürdigen Proxy ermittelter öffentlicher Quell-IP und Spielport in der Masterliste.

## Karten, Betrieb und Kontrolle

Für Karten richte optional [OZ Admin Utils und den Kartenrenderer](/infrastructure/map-rendering) ein. Setze die vollständige weltbezogene `nativeMapUrl`, damit das Backend `metadata.json` abrufen kann. Stelle sicher, dass Backend und Browser die jeweiligen öffentlichen Adressen erreichen.

Prüfe `/health` am Backend, HTTPS-Zertifikat, Proxy-Logs, WebSocket-Upgrades, MongoDB-Verbindung, Steam-Rücksprung und die Serveranzeige. Sichere MongoDB und `APP_DATA_ROOT` regelmäßig und prüfe die Wiederherstellung. Aktualisiere Images und Frontend nach Sicherung und kontrolliere anschließend Logs und Verbindungen. Bei fehlgeschlagener Kopplung prüfe Proxy-Quell-IP, Port, Masterliste und Schlüssel, ohne Zugangsdaten zu veröffentlichen. Spielerzustimmungen für Manager und Karte gelten weiterhin getrennt.

Die Repositories liefern Beispiele für einzelne Dienste. Ein vollständig zusammengeführter und für jede Domain vorkonfigurierter Compose-Stack ist dort derzeit nicht dokumentiert. Nutze die jeweiligen Dokumentationen und prüfe die konkrete Proxy- und Datenbankkonfiguration vor öffentlichem Betrieb.

[Manager-Übersicht](/infrastructure/rising-world-manager) · [Backend-Dokumentation](https://github.com/Devidian/rw-manager-backend) · [Frontend-Dokumentation](https://github.com/Devidian/devidian-rw-manager)
