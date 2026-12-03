Der Rising World Manager bietet eine öffentliche Serverübersicht und zeigt Status, Statistiken und verfügbare Karten. Spieler können Server entdecken, Administratoren erhalten nach Anmeldung Zugang zu freigegebenen Funktionen.

[Offiziellen Rising World Manager öffnen](https://rw-manager.omega-zirkel.de)

| Beispiel | Wo du es findest |
| --- | --- |
| Einen Spielserver entdecken | Öffentliche Serverliste mit den verfügbaren Statusdaten |
| Eine Welt erkunden | Karte auf der Serverdetailseite, wenn der Betreiber Kacheln veröffentlicht |
| Einen eigenen Server verwalten | Nach Steam-Anmeldung und bestätigter Serverberechtigung |

## Server finden und verbinden

Der Manager liest die öffentliche Masterliste und aktualisiert verfügbare Statusdaten. Ein Server kann über drei Wege teilnehmen. Eine Teilnahme über den authentifizierten OZ-Tools-WebSocket bietet die Plugin-Integration. Alternativ kann die Serverbeschreibung `[rw-servers]` enthalten, oder ein verifizierter Steam-Kontakt kann den Server nach Anmeldung im Dashboard freigeben. Die Seite „Join as a server“ im Manager erläutert die Wege.

Für den Connector installiere [OZ Tools](/plugins/oz-tools). Aktiviere in der weltbezogenen `Plugins/OZTools/settings.<world>.json` oder den Admin-Einstellungen `web.useWebsockets`. `web.wsTargetUrl` bezeichnet den Manager-WebSocket. Die mit Tools ausgelieferte Voreinstellung `wss://rw-servers.omega-zirkel.de/ws` verweist auf den offiziellen Dienst. Setze im `server.properties` des Spielservers `Server_WebserverExposePlugins=true` und starte den Spielserver nach dieser Änderung neu. Der Spielserver benötigt eine funktionierende ausgehende Verbindung und muss für die automatische Zuordnung über seinen öffentlich erreichbaren Eintrag in der Masterliste identifiziert werden. Nach dem Aktivieren die Verbindungs- und Provisionierungslogs prüfen.

## Karten und Anmeldung

Eine interaktive Weltkarte ist verfügbar, wenn ein Server Kartendaten veröffentlicht und ein Renderer Kacheln bereitstellt. [Kartenrenderer einrichten](/infrastructure/map-rendering). Nach einer verifizierten Steam-Anmeldung stehen dem angemeldeten Spieler beziehungsweise dem bestätigten Serveradministrator die jeweils berechtigten Funktionen zur Verfügung.

Spieler entscheiden im Spiel getrennt über Zwecke wie Manager-Daten und Kartenposition. Unter `/ozt privacy` können sie ihre Auswahl überprüfen oder widerrufen. Ohne optionale Zustimmung bleibt Spielen möglich. Private oder ungeprüfte Spieleridentitäten werden in öffentlichen Ansichten geschützt. Details erläutert die [Datenschutzerklärung des Managers](https://rw-manager.omega-zirkel.de/privacy).

## Eigenen Manager betreiben

Eine unabhängige Instanz benötigt ein eigenes Frontend, Backend und eine Datenbank. Die [Self-Hosting-Anleitung](/infrastructure/rising-world-manager/self-hosted) beschreibt Einrichtung, Spielserveranbindung und optionale Karten.

[Frontend auf GitHub](https://github.com/Devidian/devidian-rw-manager) · [Backend auf GitHub](https://github.com/Devidian/rw-manager-backend) · [OZ Tools](/plugins/oz-tools) · [OZ Admin Utils](/plugins/oz-admin-utils)
