Ein eigener [PluginAPI-Einstieg](/developers/maven-template) kann seine Befehle unabhängig von OZ anbieten. Ergänze zum Beispiel einen Fraktionsrang in einer Profilansicht, wenn der Anbieter verfügbar ist.

## Anbieter erst beim Aufruf suchen

Diese Hilfsklasse benötigt zum Kompilieren nur die PluginAPI. Sie fragt die [öffentliche Fraktionsmethode](https://github.com/Devidian/rw-plugin-oz-factions/blob/main/src/de/omegazirkel/risingworld/PlayerFactions.java) auf dem Serverthread ab.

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

Rufe `FactionLookup.role(owner, playerDbId)` beim Öffnen des Profils auf. Bei `null` zeigst du das normale Profil ohne Rang. Fehlende Mitgliedschaft, ein fehlender Anbieter und eine inkompatible Methode erlauben keine Aussage über Rechte. Protokolliere technische Fehler im produktiven Adapter und verweigere privilegierte Aktionen, bis eine Berechtigung bestätigt ist.

## Brücken und Lebenszyklus

- Halte optionale Typen aus der Einstiegsklasse, ihren Feldern, Signaturen und statischen Initialisierern heraus. Maven-`provided` spart die Bibliothek im Paket, schützt aber nicht vor dem Laden fehlender Klassen.
- Die [Vorlage](https://github.com/Devidian/rw-plugin-maven-template/blob/main/docs/optional-oz.md) erzeugt je Aktivierung eine `OzIntegration`. Sie löst die Tools-`WalletBridge` per Reflection auf und prüft beim Anbieterwechsel erneut die Transferfähigkeit. Bei direkter Nutzung der Bridge braucht dein Adapter Tools zum Kompilieren. Lade ihn erst nach der Verfügbarkeitsprüfung.
- Schließe Registrierungen mit `close()` beim Deaktivieren. Verwirf alte Instanzen und Methoden nach einem Reload. Teste auch einen fehlenden oder älteren Anbieter.
- Prüfe vor einer Zahlung die [Wallet-API](/developers/ecosystem-apis). Liefere nur bei bestätigtem Erfolg. Bei unklarem Ausgang prüfe die Buchung und verwende für denselben Auftrag dieselbe Korrelations-ID. Keine Ersatzabbuchung und keine kostenlose Lieferung.
