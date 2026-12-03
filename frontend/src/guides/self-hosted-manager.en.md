An independent Rising World Manager consists of the web frontend, backend and MongoDB. Your instance needs public HTTPS addresses and can use its own map renderer.

## Architecture and requirements

```text
Browser → static frontend (HTTPS)
        → Manager backend (HTTPS/WSS) → MongoDB
        → optional tile host (HTTPS)

Game server with OZ Tools → Manager backend (WSS)
Optional: Renderer → game server with Admin Utils (terrain polling)
          Renderer → tile host → Manager backend (metadata)
```

The [frontend](https://github.com/Devidian/devidian-rw-manager) supplies the interface and map view. The [backend](https://github.com/Devidian/rw-manager-backend) manages server data, authentication and WebSockets. MongoDB stores enabled data. Server merges require MongoDB transactions and a replica set. Back up the database and backend data before updating.

## Backend and database

Install Docker Engine with Compose and provide MongoDB. The backend repository includes [Compose examples](https://github.com/Devidian/rw-manager-backend#docker-compose-examples). The examples are starting points and must be completed with a database connection and your actual proxy configuration. `ENABLE_STORAGE=true` requires `MONGODB_URI`. Transactions require a replica set. Configure the replica set using the MongoDB documentation and provide your own credentials and private keys.

If you lack registry access, build the backend with the [repository Dockerfile](https://github.com/Devidian/rw-manager-backend/blob/main/Dockerfile). Use the local image name in the Compose example.

```sh
docker build -t local/rw-manager-backend .
```

Configure the backend, including:

- `ENABLE_DATA=true`, `ENABLE_STORAGE=true` and `MONGODB_URI` for data and storage. `MONGODB_DATABASE` selects the database name.
- `ENABLE_AUTH=true`, `FORCE_AUTH` as appropriate for protected routes, and your own strong `AUTH_SESSION_SECRET`.
- `STEAM_OPENID_RETURN_ORIGIN=https://manager.example.org` set to the frontend's actual public HTTPS origin. Optionally the backend uses `STEAM_API_KEY` to resolve Steam display names.
- A private random `GAME_CONNECTOR_CREDENTIAL_KEY` of at least 32 characters and `GAME_CONNECTOR_TRUSTED_PROXY_IPS` containing the exact trusted reverse proxy IP addresses.

For the example address `manager.example.org`, let the proxy serve the frontend and forward `/api/`, `/health` and `/ws` to the backend. Enable WebSocket upgrades for `/ws` and the live API routes. For the game connector, the trusted proxy sets `X-Real-IP` on `/ws` to the actual client IP. The connector refuses provisioning without its key or trusted proxy. Keep MongoDB on a private network and protect credentials.

## Set up the frontend

The frontend uses `VITE_FIXED_BACKEND_URL` for the backend HTTPS base URL. `VITE_FIXED_BACKEND_ADMIN` optionally identifies the frontend superadmin by Steam ID. Vite values are embedded when building the frontend. Provide the address during your own build.

```sh
npm ci
VITE_FIXED_BACKEND_URL=https://manager.example.org npm run build
```

Publish the build output under your frontend address. The [frontend Dockerfile](https://github.com/Devidian/devidian-rw-manager/blob/main/Dockerfile) builds without a `VITE_FIXED_BACKEND_URL` build argument. Setting an environment value on a running container does not change the already-built browser application. An independent address therefore requires an appropriately configured custom build.

## Connect a game server

Install [OZ Tools](/plugins/oz-tools). Set `Server_WebserverExposePlugins=true` in the game server `server.properties` and restart the game server after that change. In `Plugins/OZTools/settings.<world>.json`, update the existing entries. Use your public backend address and the `/ws` WebSocket path.

```json
{
  "web.useWebsockets": true,
  "web.wsTargetUrl": "wss://manager.example.org/ws"
}
```

This is an excerpt. Merge the keys into the existing file rather than replacing it. The administrator settings provide access as well. Tools generates and manages connector credentials locally. Optionally `OZ_TOOLS_GAME_CONNECTOR_CREDENTIAL_KEY` overrides the local encryption key. When migrating from an environment-key deployment, retain the old key until the credential is deliberately reset and paired again. Settings reload depends on the applicable configuration. Check Tools and backend logs for connection and provisioning. Automatic pairing requires a unique match between the trusted proxy's observed public peer IP, the game port and the master list.

## Maps, operations and checks

Optionally configure [OZ Admin Utils and the map renderer](/infrastructure/map-rendering). Set the complete world-specific `nativeMapUrl` so the backend can fetch `metadata.json`. Make sure the backend and browser can reach the relevant public addresses.

Check backend `/health`, HTTPS certificates, proxy logs, WebSocket upgrades, MongoDB connectivity, Steam return and the server listing. Regularly back up MongoDB and `APP_DATA_ROOT` and test restoration. Back up before updating images or frontend, then check logs and connections. If pairing fails, verify the proxy peer IP, game port, master list and keys without publishing credentials. Player consent for Manager and maps remains separate.

The repositories provide examples for individual services. A single fully integrated Compose stack configured for every domain is not currently documented there. Use the individual documentation and verify the actual proxy and database setup before public operation.

[Manager overview](/infrastructure/rising-world-manager) · [Backend documentation](https://github.com/Devidian/rw-manager-backend) · [Frontend documentation](https://github.com/Devidian/devidian-rw-manager)
