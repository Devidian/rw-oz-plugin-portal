Stargate Network verbindet vertrauenswürdige Rising-World-Server für Reisen durch Stargates. Das Plugin verwaltet lokale Positionen und Inventarzustände, das Netzwerk koordiniert Adressen und Transfers. Lokale Tore funktionieren auch ohne Netzwerk.

## Architektur

```text
Spielserver A ── WSS ──┐
                       ├── Stargate Network ── MongoDB
Spielserver B ── WSS ──┘
```

Für Serverwechsel müssen die Spielserver einander über ihre tatsächlich erreichbaren Spieladressen erreichen. Das Relay und die Spielserver benötigen kompatible Versionen. [OZ Stargate](/plugins/oz-stargate) · [Installation](/guides/plugin-installation)

## Offizielles Netzwerk

Das Plugin enthält `wss://sgn.omega-zirkel.de/ws` als Standard. Cross-Server-Reisen sind zunächst abgeschaltet. `network.enabled` muss auf jedem teilnehmenden Spielserver eingeschaltet sein. Nutze das Netzwerk nur mit Servern, deren Betreiber du vertraust. Ein Netzwerkcode gruppiert Server und ist kein Zugangsgeheimnis.

## Eigenes Netzwerk starten

Du brauchst Docker Compose, dauerhaften Speicher für MongoDB und eine eigene öffentlich erreichbare Domain mit TLS-Proxy für WebSockets. Die veröffentlichte Relay-Version unterstützt folgendes Compose-Grundgerüst. Die MongoDB bleibt im internen Compose-Netz, der Relay-Port ist nur auf dem Host erreichbar.

```yaml
services:
  stargate-network:
    image: devidian/rw-stargate-network:0.6.0
    restart: unless-stopped
    environment:
      PORT: 47016
      MONGODB_URI: mongodb://stargate-mongo:27017
      MONGODB_DATABASE: rw_stargate_network
    ports:
      - "127.0.0.1:47016:47016"
    depends_on:
      - stargate-mongo
  stargate-mongo:
    image: mongo:7
    restart: unless-stopped
    volumes:
      - stargate-mongo-data:/data/db
volumes:
  stargate-mongo-data:
```

Speichere die Datei als `compose.yaml` und starte sie mit `docker compose up -d`. Richte vor dem Relay einen TLS-Reverse-Proxy mit WebSocket-Upgrade für `/ws` ein. Die [Proxy-Vorlage](https://github.com/Devidian/rw-stargate-network/blob/main/examples/nginx-ws.conf) beschreibt auch den Schutz des `X-Real-IP`-Headers. Ohne Proxy ist das Beispiel noch kein öffentlicher WSS-Dienst. Für bestehendes MongoDB kann `MONGODB_URI` auf die eigene Instanz und `MONGODB_DATABASE` auf eine eigene Datenbank zeigen.

## Spielserver verbinden

Installiere OZ Tools und OZ Stargate. Passe auf jedem Server `Plugins/OZStargate/settings.<world>.json` an. Das folgende Fragment zeigt vorhandene Einstellungen. Erhalte alle weiteren Felder der Datei.

```json
{
  "relay": {
    "url": "wss://stargate.example.org/ws",
    "advertisedHost": "game-a.example.org"
  },
  "network": { "enabled": true },
  "networkCode": { "override": "mein-privates-netz" }
}
```

Ersetze Hostnamen und Netzwerkcode durch eigene Werte. `relay.advertisedHost` bezeichnet die von anderen Spielern erreichbare Adresse des jeweiligen Spielservers, nicht die Relay-Domain. Ein leerer Wert kann über den korrekt konfigurierten Proxy ermittelt werden. Dieselbe `relay.url` und ein gemeinsam gewählter `networkCode.override` verbinden die Server zur selben Gruppe. Ohne Override erfolgt die automatische Kompatibilitätsgruppierung. Änderungen an der Weltdatei laden die Einstellungen neu und verbinden das Netzwerk erneut. Die Option `web.useWebsockets` muss in OZ Tools aktiviert sein.

## Zugang, Datenschutz und Prüfung

Für abgesicherte Serveridentitäten erlaubt das Relay separate, zufällige 64-stellige Hex-Schlüssel pro Server. Konfiguriere `STARGATE_SERVER_KEYS_JSON` im Relay und den passenden `STARGATE_SERVER_KEY` im jeweiligen Spielserver. Ohne Eintrag kann ein Server weiterhin ohne diese Authentifizierung beitreten. Für passwortgeschützte Zielserver benötigt das Relay zusätzlich den separaten `STARGATE_CREDENTIAL_KEY`. Die [Schlüssel- und Entry-Gate-Anleitung](https://github.com/Devidian/rw-stargate-network#server-credentials-and-entry-gates) beschreibt Zuordnung und Vertrauensgrenzen. Sichere Geheimnisse außerhalb des Repositories.

Spieler entscheiden in OZ Tools unter `/ozt config` über die Stargate-Netzwerkfreigabe. Ohne Zustimmung bleiben lokale Tore nutzbar. Prüfe nach dem Verbinden den Netzwerkstatus in der Plugin-Info, die Relay-Logs mit `docker compose logs stargate-network` und die Erreichbarkeit der angegebenen Spielserver. Bei Fehlern kontrolliere WSS-Zertifikat, Proxy-Upgrade, Port, Weltdatei und Netzwerkcode.

## Wechsel, Sicherung und Updates

Vor einem Netzwerkwechsel Reisen pausieren, laufende Transfers abschließen und Relay-MongoDB sowie Spieler- und Plugin-Datenbanken aller beteiligten Server zusammen sichern. Ein anderes Relay hat einen eigenen Datenbestand. Bestehende Gate-Registrierungen, Adressbücher und offene Transfers werden beim Wechsel der Relay-Adresse nicht automatisch in dessen Datenbank übernommen. Plane die Neuanbindung der Tore und kontrolliere Adressen vor Wiederaufnahme. Netzwerkcode-Migration innerhalb desselben Relays ist ein eigener Vorgang. Ein offener oder ungeklärter Transfer darf nicht durch einen isolierten Datenbank-Rollback überschrieben werden.

Aktualisiere das Relay vor dem Plugin, beachte die Hinweise der jeweiligen Version und halte Schlüssel und MongoDB-Sicherungen verfügbar. [Relay-Repository und Releases](https://github.com/Devidian/rw-stargate-network) · [Docker-Image](https://hub.docker.com/r/devidian/rw-stargate-network) · [Plugin](https://github.com/Devidian/rw-plugin-oz-stargate)
