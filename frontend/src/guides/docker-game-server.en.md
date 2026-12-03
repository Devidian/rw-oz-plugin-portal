The Docker image runs a dedicated Rising World server on Linux `amd64`. SteamCMD installs and updates the server at container startup. A persistent volume keeps server files, worlds, plugins and configuration across container replacements.

## Architecture

```text
Players ── TCP/UDP ──> Docker host ──> Rising World container
                                            │
                                            └── persistent volume
                                                worlds · plugins · configuration · backups
```

You need Docker with Compose, a `linux/amd64` host, sufficient disk space and network access for SteamCMD and players. This example uses the published image and the same default ports as the [official Compose file](https://github.com/Devidian/docker-rising-world/blob/main/compose.named-volume.yaml).

## Quickstart

Save as `compose.yaml`:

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

Start the server and follow its setup:

```bash
docker compose up -d
docker compose logs -f server
```

The first download may take several minutes. Then configure `server.properties` in the persistent server directory. By default the game port is 4255 and the information port is 4254. Allow the required ports on the host, firewall and router where applicable. If you change `Server_Port`, adjust the published ports as well.

## OZ plugins

`RW_INSTALL_OZ_TOOLS: "true"` installs the latest [OZ Tools release](/plugins/oz-tools/releases) at startup. Download failures are logged as warnings and do not prevent server startup, so inspect the logs. To add other extensions, sign in as an administrator, open `/ozt config`, and follow [Plugin Installation](/guides/plugin-installation). For a one-off manual installation and a host-directory alternative, see the [image instructions](https://github.com/Devidian/docker-rising-world#install-oz-tools). Plugin configuration and data live in the persistent volume.

## Operation and updates

| Setting | Default | Effect |
| --- | --- | --- |
| `RW_UPDATE_ON_START` | `true` | SteamCMD checks for game-server updates on startup. |
| `RW_VALIDATE` | `false` | With `true`, SteamCMD validates server files. |
| `RW_BETA` | empty | Optional Steam branch. `public` explicitly selects the public branch. |
| `RW_INSTALL_OZ_TOOLS` | `false` | When `true`, installs or updates OZ Tools at each start. |
| `RW_BACKUP_ON_START` | `true` | Back up worlds and plugins before startup. |
| `RW_BACKUP_KEEP_DAYS` | `7` | Startup backup retention window in days. |
| `RW_BACKUP_KEEP` | empty | Optional additional archive-count limit. |
| `RW_COMPACT_PLUGIN_DBS_ON_START` | `false` | Optional compaction of large plugin SQLite databases. |
| `RW_COMPACT_PLUGIN_DBS_MIN_MIB` | `512` | Minimum database size for compaction. |

Boolean values are `true` or `false`. See [image configuration](https://github.com/Devidian/docker-rising-world#configuration) for details and limits.

On container startup SteamCMD updates the game server when enabled. To update the container image, change the desired image tag in Compose and run `docker compose pull` and `docker compose up -d`. Review compatibility and release notes before updates. See [Plugin Updates](/guides/plugin-updates) for plugins.

## Backups, health and troubleshooting

The startup backup archives existing `Worlds` and `Plugins` before SteamCMD and the server start. It does not run periodically while a container stays running. It resides in the same volume under `Backups/docker-rising-world/repository/`. Copy backups to external storage and test restores. A failed normal startup backup prevents startup. Optional database compaction takes a backup before making changes and requires additional free space. Follow the [backup documentation](https://github.com/Devidian/docker-rising-world#backups) for recovery.

The healthcheck queries the local information endpoint at `Server_Port - 1`. An `unhealthy` status alone does not trigger a restart under the Compose restart policy. Inspect `docker compose ps`, logs, disk space and network rules. The first startup may take longer. A bind mount must be writable by UID/GID 1000.

[Repository and complete instructions](https://github.com/Devidian/docker-rising-world) · [Container image](https://hub.docker.com/r/devidian/rising-world-docker) · [Plugin Updates](/guides/plugin-updates)
