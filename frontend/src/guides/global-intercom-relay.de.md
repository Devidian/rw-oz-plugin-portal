Der Global Intercom Relay Service (GIRS) verbindet die Chatkanäle mehrerer Spielserver. Der Relay verwaltet Kanalmitgliedschaften und leitet Nachrichten weiter. Jeder teilnehmende Server benötigt [OZ Global Intercom](/plugins/oz-global-intercom) und OZ Tools.

## Architektur

```text
Spielserver A ── WSS ──┐
                       ├── GIRS ── JSON-Zustandsdatei
Spielserver B ── WSS ──┘     └──── Discord (optional)
```

Für ein eigenes Netzwerk betreibst du einen GIRS-Dienst und stellst alle teilnehmenden Spielserver auf dessen WSS-Adresse ein. Das offizielle Relay ist unter `wss://rw-gi.omega-zirkel.de/ws` erreichbar. Der ausgelieferte Plugin-Standard lautet `wss://rwgi.omega-zirkel.de/ws`.

## Eigenes Relay starten

Du brauchst Docker Compose, ein dauerhaftes Volume und eine eigene Domain mit TLS-Reverse-Proxy für `/ws`. Das [offizielle Compose-Beispiel](https://github.com/Devidian/rw-girs/blob/v0.2.2/docker-compose.example.yml) enthält zusätzlich einen WebSocket-Healthcheck. Dieses Grundgerüst bindet den Port an den lokalen Host und setzt für geschützte Kanäle ein eigenes Geheimnis voraus.

```yaml
services:
  rw-girs:
    image: devidian/rw-girs:0.2.2
    restart: unless-stopped
    ports:
      - "127.0.0.1:47015:47015"
    environment:
      GIRS_HOST: 0.0.0.0
      GIRS_PORT: 47015
      GIRS_PERSISTENCE_PATH: /app/data/relay-state.json
      GIRS_CHANNEL_SECRET: ${GIRS_CHANNEL_SECRET:?Set a private channel secret}
    volumes:
      - rw-girs-data:/app/data
volumes:
  rw-girs-data:
```

Speichere die Datei als `compose.yaml`. Setze `GIRS_CHANNEL_SECRET` in der geschützten Umgebung und starte `docker compose up -d`. Der Proxy muss TLS bereitstellen und WebSocket-Upgrades an `127.0.0.1:47015/ws` weiterleiten. Server und Proxy müssen gegenseitig erreichbar sein. Stelle sicher, dass ausschließlich vertrauenswürdige Teilnehmer den Relay-Endpunkt erreichen können. Der dokumentierte Relay-Vertrag bietet kein allgemeines Schlüsselverfahren zur Authentifizierung der Spielserver. Kanalpasswörter ersetzen keine Serverauthentifizierung.

Alternativ kann GIRS laut [Repository](https://github.com/Devidian/rw-girs) mit Node.js 24 und Yarn 4 betrieben werden. MongoDB wird für die JSON-basierte Relay-Speicherung nicht benötigt.

## Spielserver verbinden

Trage auf jedem Server in `Plugins/OZGlobalIntercom/settings.<world>.json` die Adresse ein. Das folgende Fragment zeigt vorhandene Einstellungen. Erhalte die übrigen Felder der Datei.

```json
{
  "general": {
    "webSocketURI": "wss://intercom.example.org/ws",
    "defaultChannel": "global",
    "joinDefault": false
  }
}
```

Ersetze die Domain durch deine eigene. `defaultChannel` legt den Standardkanal fest. Mit `joinDefault: true` treten Spieler diesem automatisch bei. Die Weltdatei wird nach Änderungen neu geladen und die Relay-Verbindung neu aufgebaut. Dieselben Einstellungen sind über die Plugin-Admin-Einstellungen erreichbar. OZ Tools benötigt aktivierte WebSockets (`web.useWebsockets`).

## Einwilligung und Discord

Spieler entscheiden unter `/ozt config` im Bereich externe Datenverarbeitung über Global Intercom. Das Relay speichert Spieler- und Kanalzustände in seiner Zustandsdatei, Nachrichten laufen laut Relay-Dokumentation nur im Speicher durch. Der Relay kann Discord optional selbst anbinden. Dafür dienen `GIRS_DISCORD_BOT_TOKEN` und `GIRS_DISCORD_CHANNELS`, Details stehen im [Relay-Repository](https://github.com/Devidian/rw-girs#configuration).

Bei Relay-seitiger Discord-Weiterleitung ist eine gesonderte Prüfung der Discord-Freigabe an dieser Relay-Grenze im dokumentierten Plugin-Vertrag nicht nachgewiesen. Kläre vor Aktivierung die Einwilligung für Nachrichten von und zu Discord. Spieler benötigen dafür weder ein Discord-Konto noch eine Servermitgliedschaft.

## Prüfung und Wartung

Prüfe den Verbindungsstatus in der Plugin-Info, `docker compose ps` und `docker compose logs rw-girs`. Teste mit zustimmenden Spielern auf zwei Servern denselben Kanal. Bei Fehlern kontrolliere WSS-Zertifikat, Proxy-Upgrade, Port, Endpunkt, lokale WebSocket-Freigabe und Kanalwahl. Sichere das Volume `/app/data` und das Kanalgeheimnis. Ein Austausch des Geheimnisses kann vorhandene Kanalpasswort-Prüfwerte unbrauchbar machen. Beim Umzug zu einem anderen Relay werden dessen eigene Kanäle und Mitgliedschaften verwendet.

Für neue Versionen beachte die [Release-Hinweise](https://github.com/Devidian/rw-girs/releases) und sichere den Zustand vor dem Update. [Relay-Repository](https://github.com/Devidian/rw-girs) · [Docker-Image](https://hub.docker.com/r/devidian/rw-girs) · [Plugin](/plugins/oz-global-intercom)
