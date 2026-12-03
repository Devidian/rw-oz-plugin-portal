The renderer turns explored terrain into map tiles for one or more game servers. The [Rising World Manager](/infrastructure/rising-world-manager) is optional.

## Architecture

```text
Players → game server with OZ Admin Utils
                   ↑ terrain polling
                Renderer → tile host
                            ├─ metadata → Manager backend → Browser
                            └─ tiles ──────────────────────→ Browser
```

Admin Utils stores world-specific source data. The renderer polls the native map routes directly and creates PNG tiles. The browser loads the published files. The optional satellite layer becomes available once Admin Utils supplies captures and the renderer publishes the corresponding tiles.

## Installation

You need OZ Tools, OZ Admin Utils 0.10.2 or newer for terrain export, network access to the game server HTTP interface, persistent renderer storage and a web server for the tiles. The public HTTPS setup requires Docker Engine with Compose, your own DNS name and reachable TCP ports 80 and 443.

The [official Compose quickstart](https://github.com/Devidian/rw-map-rendering#docker-hub-quick-start-https-map-host) provides the renderer, Caddy and the related `compose.yml`, `.env`, `server-config.json`, `Caddyfile` and `empty.png` files. [Linux and Windows native setup guides](https://github.com/Devidian/rw-map-rendering#native-host-setup) are also available.

For the missing-tile fallback, generate a transparent 1×1 PNG beside the Compose file. This also replaces any opaque placeholder in an older quickstart.

```sh
printf '%s' 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=' | base64 -d > empty.png
```

1. Create the files from the quickstart and configure `MAP_HOSTNAME` and `ACME_EMAIL`.
2. Set `ip` and `port` in `server-config.json` to the public game server address and game port. `baseUrl` is the HTTP interface, for example `http://game.example.org:4254`. The renderer must be able to reach it.
3. Keep the persistent volume for `MAP_ROOT_DIR` and start the services.

Example `server-config.json` for one game server:

```json
[
  { "ip": "203.0.113.10", "port": 4255, "baseUrl": "http://203.0.113.10:4254", "name": "My game world" }
]
```

```sh
docker compose up -d
docker compose ps
docker compose logs -f renderer web
```

## Connect the game server and Manager

Enable game server plugin web routes with `Server_WebserverExposePlugins=true` in `server.properties` and restart the server after changing it. In the [OZ Admin Utils](/plugins/oz-admin-utils) admin settings, set `enableMapGen=true` and `exposeMapData=true`. `general.onlyAdminMapGen` restricts capture to administrators. The renderer can then read terrain without authentication through the native map route. Use `GET /plugins/oz---admin-utils/map?limit=1` to verify it on a world whose terrain may be shared.

For Manager discovery enable `exposeNativeInfo`, set `general.nativeMapUrl` to the full world-specific map address and `general.nativeAdminUid` to the operator's numeric Steam ID. Optionally add administrators with `general.nativeAdmins`. Use the administrator menu or the world-specific `Plugins/OZAdminUtils/settings.<world>.json` file and retain its existing JSON structure. [Admin Utils configuration](https://github.com/Devidian/rw-plugin-oz-admin-utils#native-webserver-test-route)

The server tile ID is derived from the exact game server IP and game port in the renderer configuration. Calculate the hash with your own values.

```sh
printf '203.0.113.10:4255' | sha256sum | cut -c1-24
```

Prefix the result with `server-` and check `https://map.example.org/<server-id>/metadata.json`. Set `nativeMapUrl` to `https://map.example.org/<server-id>`. The Manager uses the tile URL in the metadata.

## Maintenance and troubleshooting

If tiles are missing, check capture settings, explored areas, export availability, connectivity, renderer and web server logs, DNS and TLS. Back up the renderer volume, configuration and world database before updating.

Admin Utils can optionally remove acknowledged source data after seven days. This uses `general.mapSourceCleanupEnabled`, `general.mapRendererAckToken` and the same private value as the renderer's `mapAckToken`. Enable cleanup only after a complete sync and successful acknowledgement. Use one authoritative renderer per world. If the renderer volume is lost, removed sources become available again when players revisit them. See the [renderer documentation](https://github.com/Devidian/rw-map-rendering). `docker compose down` stops the services while retaining volumes.

[Renderer on GitHub](https://github.com/Devidian/rw-map-rendering) · [Container image](https://hub.docker.com/r/devidian/rw-map-rendering) · [Docker game server](/infrastructure/docker-game-server) · [OZ Admin Utils](/plugins/oz-admin-utils)
