Stargate Network connects trusted Rising World servers for travel through Stargates. The plugin owns local positions and inventory custody, while the network coordinates addresses and transfers. Local gates also work without a network.

## Architecture

```text
Game server A ── WSS ──┐
                       ├── Stargate Network ── MongoDB
Game server B ── WSS ──┘
```

For server changes, the game servers must be reachable at their actual game addresses. The relay and plugins need compatible versions. [OZ Stargate](/plugins/oz-stargate) · [Installation](/guides/plugin-installation)

## Official network

The plugin ships with `wss://sgn.omega-zirkel.de/ws` as its default. Cross-server travel is disabled initially. Enable `network.enabled` on every participating game server. Use the network only with operators you trust. A network code groups servers and is not an authentication secret.

## Start an independent network

You need Docker Compose, persistent MongoDB storage and your own publicly reachable domain with a TLS proxy for WebSockets. The published relay supports this Compose setup. MongoDB stays on the internal Compose network and the relay port is bound to the host loopback interface.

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

Save this as `compose.yaml` and run `docker compose up -d`. Put a TLS reverse proxy with WebSocket upgrades for `/ws` in front of the relay. The [proxy example](https://github.com/Devidian/rw-stargate-network/blob/main/examples/nginx-ws.conf) also explains how to protect the `X-Real-IP` header. The example alone is not a public WSS service. For an existing MongoDB instance, point `MONGODB_URI` to it and choose a dedicated `MONGODB_DATABASE`.

## Connect game servers

Install OZ Tools and OZ Stargate. Edit `Plugins/OZStargate/settings.<world>.json` on each server. This fragment shows existing settings. Keep the remaining fields in your file.

```json
{
  "relay": {
    "url": "wss://stargate.example.org/ws",
    "advertisedHost": "game-a.example.org"
  },
  "network": { "enabled": true },
  "networkCode": { "override": "my-private-network" }
}
```

Replace the hostnames and network code with your own values. `relay.advertisedHost` is the game server address reachable by players, not the relay domain. If blank, the relay can detect a public IPv4 when the proxy is configured correctly. Use the same `relay.url` and shared `networkCode.override` for the group. With no override, automatic compatibility grouping applies. Changes to the world settings reload the settings and reconnect the network. Enable `web.useWebsockets` in OZ Tools.

## Authentication, privacy and verification

For authenticated server identities, the relay supports a separate random 64-character hexadecimal key per server. Configure `STARGATE_SERVER_KEYS_JSON` on the relay and the matching `STARGATE_SERVER_KEY` on each game server. Servers without an entry can still join without this authentication. For password-protected destinations the relay additionally needs a separate `STARGATE_CREDENTIAL_KEY`. The [credential and entry-gate guide](https://github.com/Devidian/rw-stargate-network#server-credentials-and-entry-gates) covers provisioning and trust boundaries. Store secrets outside the repository.

Players choose Stargate network consent in OZ Tools under `/ozt config`. Local gates remain usable without consent. After connecting, check the plugin info network status, relay logs with `docker compose logs stargate-network`, and the reachability of the advertised game servers. If connections fail, check the WSS certificate, proxy upgrade, port, world settings and network code.

## Switching networks, backups and updates

Pause travel, resolve active transfers and back up relay MongoDB together with the player and plugin databases of every participating server before switching. A different relay has its own data. Existing gate registrations, address books and pending transfers do not automatically move to the new relay database when changing its URL. Plan gate reconnection and verify addresses before resuming. Network-code migration within the same relay is a separate operation. An open or uncertain transfer must not be overwritten by restoring one database in isolation.

Upgrade the relay before the plugin, follow each version's release notes, and keep keys and MongoDB backups available. [Relay repository and releases](https://github.com/Devidian/rw-stargate-network) · [Docker image](https://hub.docker.com/r/devidian/rw-stargate-network) · [Plugin](https://github.com/Devidian/rw-plugin-oz-stargate)
