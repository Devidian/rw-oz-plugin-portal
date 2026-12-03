The Global Intercom Relay Service (GIRS) connects chat channels across game servers. The relay manages channel membership and forwards messages. Every participating server needs [OZ Global Intercom](/plugins/oz-global-intercom) and OZ Tools.

## Architecture

```text
Game server A ── WSS ──┐
                       ├── GIRS ── JSON state file
Game server B ── WSS ──┘     └──── Discord (optional)
```

For an independent network, operate a GIRS service and point all participating servers to its WSS address. The official relay is available at `wss://rw-gi.omega-zirkel.de/ws`. The plugin ships with `wss://rwgi.omega-zirkel.de/ws` as its default.

## Start an independent relay

You need Docker Compose, a persistent volume, and your own domain with a TLS reverse proxy for `/ws`. The [official Compose example](https://github.com/Devidian/rw-girs/blob/v0.2.2/docker-compose.example.yml) also includes a WebSocket health check. This setup binds the port to the local host and requires your own secret for protected channels.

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

Save this as `compose.yaml`. Set `GIRS_CHANNEL_SECRET` in a protected environment and run `docker compose up -d`. The proxy must provide TLS and forward WebSocket upgrades to `127.0.0.1:47015/ws`. The proxy and game servers need connectivity to the relay. Restrict access to trusted participants. The documented relay protocol does not provide general key-based game-server authentication. Channel passwords do not authenticate game servers.

Alternatively, the [repository](https://github.com/Devidian/rw-girs) supports Node.js 24 and Yarn 4. MongoDB is not required for the JSON-based relay storage.

## Connect game servers

On every server, edit `Plugins/OZGlobalIntercom/settings.<world>.json`. This fragment shows existing settings. Keep the remaining fields in your file.

```json
{
  "general": {
    "webSocketURI": "wss://intercom.example.org/ws",
    "defaultChannel": "global",
    "joinDefault": false
  }
}
```

Replace the domain with your own. `defaultChannel` selects the default channel. With `joinDefault: true`, players join it automatically. Changes to the world settings are reloaded and reconnect the relay. These settings are also available through the plugin's admin settings. Enable WebSockets (`web.useWebsockets`) in OZ Tools.

## Consent and Discord

Players choose Global Intercom consent under external data processing in `/ozt config`. The relay stores player and channel state in its state file. According to the relay documentation, messages are relayed in memory only. The relay can optionally connect to Discord itself. Configure `GIRS_DISCORD_BOT_TOKEN` and `GIRS_DISCORD_CHANNELS` as described in the [relay repository](https://github.com/Devidian/rw-girs#configuration).

A separate Discord consent check at the relay's Discord forwarding boundary has not been established by the documented plugin protocol. Clarify consent for messages sent to and received from Discord before enabling forwarding. Players need neither a Discord account nor server membership for this permission.

## Verification and maintenance

Check connection status in the plugin info, `docker compose ps` and `docker compose logs rw-girs`. Test the same channel with consenting players on two servers. If connections fail, check the WSS certificate, proxy upgrade, port, endpoint, WebSocket setting and channel selection. Back up the `/app/data` volume and channel secret. Changing the secret can make existing channel password hashes unusable. A different relay uses its own channels and memberships.

Read the [release notes](https://github.com/Devidian/rw-girs/releases) and back up state before updating. [Relay repository](https://github.com/Devidian/rw-girs) · [Docker image](https://hub.docker.com/r/devidian/rw-girs) · [Plugin](/plugins/oz-global-intercom)
