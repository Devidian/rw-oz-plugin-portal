Your [PluginAPI entry point](/developers/maven-template) can offer commands independently of OZ. For example, add a faction rank to a profile when the provider is available.

## Discover the provider on demand

This helper compiles with just the PluginAPI. Call the [public faction method](https://github.com/Devidian/rw-plugin-oz-factions/blob/main/src/de/omegazirkel/risingworld/PlayerFactions.java) on the server thread.

```java
import net.risingworld.api.Plugin;

final class FactionLookup {
    static String role(Plugin owner, int playerDbId) {
        try {
            Plugin provider = owner.getPluginByName("OZ - Factions");
            if (provider == null) return null;
            var method = provider.getClass()
                .getMethod("getPlayerFactionRole", int.class);
            Object result = method.invoke(provider, playerDbId);
            return result instanceof String role ? role : null;
        } catch (ReflectiveOperationException | LinkageError | SecurityException ex) {
            return null;
        }
    }
}
```

Call `FactionLookup.role(owner, playerDbId)` when opening a profile. On `null`, show the ordinary profile without a rank. Missing membership, an absent provider and an incompatible method all leave permissions unconfirmed. Log technical failures in a production adapter and deny privileged actions until authorization is confirmed.

## Bridges and lifecycle

- Keep optional types out of the entry class, its fields, signatures and static initializers. Maven's `provided` scope excludes a library from packaging but cannot prevent missing-class failures.
- The [template](https://github.com/Devidian/rw-plugin-maven-template/blob/main/docs/optional-oz.md) creates one `OzIntegration` per enable cycle. It resolves the Tools `WalletBridge` by reflection and rechecks transfer support when the provider changes. Direct bridge calls need Tools at compile time. Load that adapter only after checking availability.
- Call `close()` on registrations during shutdown. Discard old instances and methods after reload. Test with an absent or older provider too.
- Check the [Wallet API](/developers/ecosystem-apis) before payment. Deliver only on confirmed success. If the result is uncertain, reconcile the booking and reuse the same correlation ID for the same order. Never issue a fallback debit or grant the purchase for free.
