Das Docker-Image betreibt einen dedizierten Rising-World-Server für Linux `amd64`. SteamCMD installiert und aktualisiert den Server beim Containerstart. Ein persistentes Volume bewahrt Serverdateien, Welten, Plugins und Konfiguration über Container-Neuerstellungen hinweg.

## Architektur

```text
Spieler ── TCP/UDP ──> Docker-Host ──> Rising-World-Container
                                           │
                                           └── persistentes Volume
                                               Welten · Plugins · Konfiguration · Backups
```

Du brauchst Docker mit Compose, einen `linux/amd64`-Host, genügend Speicherplatz und Netzwerkzugang für SteamCMD und Spieler. Das folgende Beispiel nutzt das veröffentlichte Image und dieselben Standardports wie die [offizielle Compose-Datei](https://github.com/Devidian/docker-rising-world/blob/main/compose.named-volume.yaml).

## Schnellstart

Speichere als `compose.yaml`:

```yaml
services:
  server:
    image: devidian/rising-world-docker:2.3.0
    platform: linux/amd64
    init: true
    restart: unless-stopped
    stop_grace_period: 2m
    environment:
      RW_UPDATE_ON_START: "true"
      RW_INSTALL_OZ_TOOLS: "true"
      RW_BACKUP_ON_START: "true"
    volumes:
      - rising-world-data:/appdata/rising-world/dedicated-server
    ports:
      - "4254-4259:4254-4259/udp"
      - "4254-4259:4254-4259/tcp"

volumes:
  rising-world-data:
```

Starte den Server und verfolge die Einrichtung:

```bash
docker compose up -d
docker compose logs -f server
```

Der erste Download kann einige Minuten dauern. Konfiguriere anschließend `server.properties` im persistenten Serververzeichnis. Standardmäßig liegt der Spielport bei 4255 und der Infoport bei 4254. Gib die benötigten Ports auf Host, Firewall und gegebenenfalls Router frei. Ändert sich `Server_Port`, passe auch die veröffentlichten Ports an.

## OZ-Plugins

`RW_INSTALL_OZ_TOOLS: "true"` installiert beim Start das neueste [OZ-Tools-Release](/plugins/oz-tools/releases). Downloadfehler erscheinen als Warnung und verhindern den Serverstart nicht. Prüfe deshalb die Logs. Für weitere Erweiterungen verwende als Administrator im Spiel `/ozt config` und folge der [Plugin-Installation](/guides/plugin-installation). Für eine einmalige manuelle Installation und das alternative Host-Verzeichnis siehe die [Anleitung des Images](https://github.com/Devidian/docker-rising-world#install-oz-tools). Plugin-Konfiguration und Daten liegen im persistenten Volume.

## Betrieb und Aktualisierung

| Einstellung | Standard | Wirkung |
| --- | --- | --- |
| `RW_UPDATE_ON_START` | `true` | SteamCMD prüft den Spielserver beim Start auf Updates. |
| `RW_VALIDATE` | `false` | Mit `true` werden Serverdateien bei SteamCMD geprüft. |
| `RW_BETA` | leer | Optionaler Steam-Branch. `public` wählt ausdrücklich den öffentlichen Branch. |
| `RW_INSTALL_OZ_TOOLS` | `false` | Bei `true` OZ Tools bei jedem Start installieren oder aktualisieren. |
| `RW_BACKUP_ON_START` | `true` | Vor dem Start Welten und Plugins sichern. |
| `RW_BACKUP_KEEP_DAYS` | `7` | Aufbewahrungsfenster der Start-Backups in Tagen. |
| `RW_BACKUP_KEEP` | leer | Optional zusätzliche Begrenzung der Archivanzahl. |
| `RW_COMPACT_PLUGIN_DBS_ON_START` | `false` | Optionale Komprimierung großer Plugin-SQLite-Datenbanken. |
| `RW_COMPACT_PLUGIN_DBS_MIN_MIB` | `512` | Mindestgröße für die Prüfung auf Komprimierung. |

Wahrheitswerte sind `true` oder `false`. Weitere Einzelheiten und Grenzen stehen in der [Image-Konfiguration](https://github.com/Devidian/docker-rising-world#configuration).

Beim Containerstart aktualisiert SteamCMD den Spielserver, sofern aktiviert. Für ein neues Container-Image aktualisiere den gewünschten Image-Tag in Compose und führe `docker compose pull` sowie `docker compose up -d` aus. Prüfe Kompatibilität und Release-Hinweise vor Updates. Plugin-Updates behandelt die [separate Anleitung](/guides/plugin-updates).

## Backups, Zustand und Fehler

Das Start-Backup sichert vorhandene `Worlds` und `Plugins` vor SteamCMD und dem Serverstart. Es läuft nicht regelmäßig während eines dauerhaft laufenden Containers. Es liegt im selben Volume unter `Backups/docker-rising-world/repository/`; kopiere Backups zusätzlich auf externen Speicher und teste die Wiederherstellung. Ein fehlgeschlagenes reguläres Start-Backup verhindert den Serverstart. Die optionale Datenbankkomprimierung erstellt vor Änderungen eine Sicherung und benötigt zusätzlichen freien Speicher. Die genaue Wiederherstellung steht in der [Backup-Dokumentation](https://github.com/Devidian/docker-rising-world#backups).

Der Healthcheck fragt den lokalen Info-Endpunkt auf `Server_Port - 1` ab. Ein `unhealthy`-Status allein löst keinen Neustart durch die Compose-Restartregel aus. Kontrolliere `docker compose ps`, die Logs, Speicherplatz und Netzwerkfreigaben. Der erste Start kann länger dauern. Ein Bind-Mount muss für UID/GID 1000 beschreibbar sein.

[Repository und vollständige Anleitung](https://github.com/Devidian/docker-rising-world) · [Container-Image](https://hub.docker.com/r/devidian/rising-world-docker) · [Plugin-Updates](/guides/plugin-updates)
