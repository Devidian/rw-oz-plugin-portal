Wähle die Funktionen, die dein Plugin braucht. Direkte Aufrufe erfordern die passenden API-Klassen beim Build und einen geladenen Anbieter auf dem Server. Für [optionale Integrationen](/developers/optional-oz) kannst du die Methoden zur Laufzeit prüfen. Die Vorlage ist freiwillig.

## [OZ Tools](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/OZTools.java)

Für gemeinsame UI, Sprache, Protokollierung und Spielereinstellungen braucht der Adapter eine kompatible Tools-Version. Lies die Sprache mit `OZTools.getPlayerLanguage(player)` und nutze `OZTools.playerSettings()` für persönliche Optionen. Verwende `OZTools.logger()` für die gemeinsame Protokollierung.

## [Wallet](https://github.com/Devidian/rw-plugin-oz-wallet#public-api)

Mit Tools und `OZ - Wallet` erhältst du über `listCurrencies()` die verfügbaren Währungen. Registriere eine eigene mit `registerCurrency` und deiner Plugin-Kennung. Lies ein Spielerkonto mit `balance(playerDbId, currencyIdentifier)` und ein Systemkonto mit `systemAccountBalances(accountId)`. `deposit` und `withdraw` buchen einzelne Beträge. Für Zahlungen zwischen Spielern verwende `transferIdempotent` mit Zahler, Empfänger, positivem ganzzahligem Betrag, Grund, Währung, Plugin-Kennung und stabiler Korrelations-ID. Prüfe das Ergebnis vor der Lieferung.

## [Shop](https://github.com/Devidian/rw-plugin-oz-shop#public-api)

Registriere nach dem Laden von Tools und `OZ - Shop` ein Laufzeitangebot über `registerOffer` mit ID, Titel, Beschreibung, Preis, Währung, Icon, Plugin-Kennung und `ShopPurchaseCallback`. Für Käufe braucht Shop Wallet. Liefere im synchronen Callback nach Zahlung und melde Fehler zurück, damit Shop eine Rückbuchung versuchen kann. Entferne Angebote beim Beenden mit `unregisterOffers(pluginIdentifier)`.

## [Mail](https://github.com/Devidian/rw-plugin-oz-mail/blob/main/src/de/omegazirkel/risingworld/OZMail.java)

Tools und `OZ - Mail` genügen für Plugin-Post. Prüfe `canReceivePluginMail(recipientDbId)`. Übergebe an `sendPluginMail` Absender-Plugin, Empfänger-ID und -Name, Betreff, Text und Korrelations-ID. `sendPluginMailWithAttachments` ergänzt parallele Arrays für Gegenstandsnamen, Varianten, Mengen, Haltbarkeit, Status, Modifikatoren und Farben. Prüfe das Sendeergebnis, bevor du den Auftrag abschließt.

## [Player Factions](https://github.com/Devidian/rw-plugin-oz-factions/blob/main/src/de/omegazirkel/risingworld/PlayerFactions.java)

Mit Tools und `OZ - Factions` liefern `getPlayerFactionId(playerDbId)` und `getPlayerFactionRole(playerDbId)` die Zugehörigkeit und Rolle. Behandle `null` als fehlenden Nachweis. Für eine Leiterprüfung gibt es `isPlayerFactionLeader(playerDbId)`. Eine Rollenanzeige braucht keinen Kontozugriff.

## [EventBridge](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/tools/bridge/EventBridge.java)

Die Tools-Klasse `EventBridge` übergibt Audit-Ereignisse an einen registrierten Anbieter wie [OZ Events](https://github.com/Devidian/rw-plugin-oz-events). Mit `publish(Supplier<AuditEvent>)` erzeugst du das Ereignis erst bei vorhandenem Anbieter. `true` bestätigt nur die Übergabe an den Callback. Speicherung und Weiterleitung bleiben offen.
