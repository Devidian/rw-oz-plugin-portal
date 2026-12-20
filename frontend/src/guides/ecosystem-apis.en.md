Choose the features your plugin needs. Direct calls require matching API classes at build time and a loaded provider on the server. For [optional integrations](/developers/optional-oz), check methods at runtime. The template is optional.

## [OZ Tools](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/OZTools.java)

For shared UI, language, logging and player settings, the adapter needs compatible Tools. Read the language with `OZTools.getPlayerLanguage(player)` and use `OZTools.playerSettings()` for personal preferences. Use `OZTools.logger()` for shared logging.

## [Wallet](https://github.com/Devidian/rw-plugin-oz-wallet#public-api)

With Tools and `OZ - Wallet`, call `listCurrencies()` to discover currencies. Register one with `registerCurrency` and your plugin identifier. Read a player account via `balance(playerDbId, currencyIdentifier)` or a system account via `systemAccountBalances(accountId)`. Use `deposit` and `withdraw` for individual bookings. For player payments use `transferIdempotent` with payer, payee, positive integer amount, reason, currency, plugin identifier and stable correlation ID. Check the result before delivery.

## [Shop](https://github.com/Devidian/rw-plugin-oz-shop#public-api)

Once Tools and `OZ - Shop` are loaded, call `registerOffer` with ID, title, description, price, currency, icon, plugin identifier and a `ShopPurchaseCallback`. Purchases require Wallet. Deliver in the synchronous callback after payment and report failure so Shop can attempt a reversal. Remove runtime offers with `unregisterOffers(pluginIdentifier)` on shutdown.

## [Mail](https://github.com/Devidian/rw-plugin-oz-mail/blob/main/src/de/omegazirkel/risingworld/OZMail.java)

Tools and `OZ - Mail` suffice for plugin messages. Check `canReceivePluginMail(recipientDbId)`. Pass sending plugin, recipient ID and name, subject, body and correlation ID to `sendPluginMail`. `sendPluginMailWithAttachments` adds parallel arrays for item names, variants, quantities, durabilities, statuses, modifiers and colors. Check the send result before closing the order.

## [Player Factions](https://github.com/Devidian/rw-plugin-oz-factions/blob/main/src/de/omegazirkel/risingworld/PlayerFactions.java)

With Tools and `OZ - Factions`, use `getPlayerFactionId(playerDbId)` and `getPlayerFactionRole(playerDbId)` to display membership and role. Treat `null` as unconfirmed. Use `isPlayerFactionLeader(playerDbId)` for leadership checks. Displaying a role needs no account access.

## [EventBridge](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/tools/bridge/EventBridge.java)

The Tools `EventBridge` passes audit events to a registered provider such as [OZ Events](https://github.com/Devidian/rw-plugin-oz-events). `publish(Supplier<AuditEvent>)` builds the event only when a provider exists. A `true` result confirms callback handoff only. Persistence and forwarding remain optional.
