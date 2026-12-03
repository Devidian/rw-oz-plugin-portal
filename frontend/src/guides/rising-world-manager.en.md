Rising World Manager offers a public server directory with status, statistics and available maps. Players can discover servers, while verified administrators can access features granted to them.

[Open the official Rising World Manager](https://rw-manager.omega-zirkel.de)

| Example | Where to find it |
| --- | --- |
| Discover a game server | Public server list with available status data |
| Explore a world | Map on the server detail page when the operator publishes tiles |
| Manage your own server | After Steam sign-in and verification of your server permissions |

## Find and connect a server

The Manager reads the public master list and refreshes available status data. A server can participate through an authenticated OZ Tools WebSocket, by adding `[rw-servers]` to its server description, or by approval from a verified Steam contact signed in to the dashboard. The Manager's “Join as a server” page describes these routes.

For the connector install [OZ Tools](/plugins/oz-tools). Enable `web.useWebsockets` in the world-specific `Plugins/OZTools/settings.<world>.json` or administrator settings. `web.wsTargetUrl` identifies the Manager WebSocket. The Tools default `wss://rw-servers.omega-zirkel.de/ws` points to the official service. Set `Server_WebserverExposePlugins=true` in the game server `server.properties` and restart the game server after this change. The game server needs an outbound connection and must be identifiable through its publicly reachable master-list entry for automatic provisioning. Check connection and provisioning logs after enabling it.

## Maps and sign-in

An interactive world map is available when a server exports map data and a renderer publishes tiles. [Set up the map renderer](/infrastructure/map-rendering). A verified Steam login enables the features authorized for that player or confirmed server administrator.

Players choose separately in game for purposes such as Manager data and map positions. They can review or withdraw choices with `/ozt privacy`. Players can continue playing without optional consent. Private or unchecked player identities are protected in public views. See the [Manager privacy policy](https://rw-manager.omega-zirkel.de/privacy).

## Run your own Manager

An independent instance needs its own frontend, backend and database. The [self-hosting guide](/infrastructure/rising-world-manager/self-hosted) covers setup, game server connections and optional maps.

[Frontend on GitHub](https://github.com/Devidian/devidian-rw-manager) · [Backend on GitHub](https://github.com/Devidian/rw-manager-backend) · [OZ Tools](/plugins/oz-tools) · [OZ Admin Utils](/plugins/oz-admin-utils)
