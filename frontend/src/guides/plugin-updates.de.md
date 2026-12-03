Aktualisiere OZ-Plugins passend zu deiner Spielversion und den Abhängigkeiten. Lies vor einem Update die Release-Hinweise und sichere Welt- und Plugin-Daten sowie Konfigurationen.

## Update im Spiel

1. Melde dich als Administrator an und öffne `/ozt config`.
2. Wähle **Auf Updates prüfen** oder prüfe ein ausgewähltes Plugin einzeln. Für die Abfragen braucht der Server Zugang zu GitHub.
3. Wähle das Plugin und **Update**, prüfe die angezeigten Versionen und bestätige. Sind mehrere Updates verfügbar, kann **Alle aktualisieren** sie nacheinander installieren.
4. OZ Tools lädt die Plugins nach einem Einzelupdate neu. Bei einem Sammelupdate erfolgt das Neuladen einmal nach den Updates. Prüfe anschließend die Rückmeldung und das Serverprotokoll.

```text
/ozt config → Auf Updates prüfen → Release-Hinweise lesen
→ Update bestätigen → Plugin-Neuladen prüfen
```

## Windows und manuelles Update

Auf Windows-Servern sind In-Game-Updates bereits installierter Plugins **standardmäßig deaktiviert**, weil laufende Plugins Dateien sperren können. Neue Installationen, Update-Prüfungen und Release-Hinweise bleiben verfügbar. Aktuelle OZ-Tools-Versionen bieten Administratoren mit `allowWindowsUpdate=true` eine bewusste Aktivierung. Gesperrte Dateien können einzelne Updates dennoch verhindern. Diese Einstellung steht in `Plugins/OZTools/settings.<Weltname>.json` und in den Plugin-Admin-Einstellungen. Sie gilt für den Server, auf dem die Plugins laufen.

Für den manuellen Weg stoppe den Spiel- oder Serverprozess vollständig, sichere Plugin-Daten und Konfiguration und lade das neue Release-ZIP herunter. Ersetze die gelieferten Programmdateien gemäß der Projekt-README, erhalte deine Daten und Einstellungen und starte den Prozess erneut. Wird die `lib`-Struktur von OZ Tools geändert, folge den Release-Hinweisen und ersetze bei Bedarf das vollständige mitgelieferte `Plugins/OZTools/lib`-Verzeichnis. Prüfe die Startmeldungen und die installierten Versionen.

Weitere Hinweise stehen im [OZ-Tools-Repository](https://github.com/Devidian/rw-plugin-oz-tools#core-features). Zur Ersteinrichtung siehe [Plugin-Installation](/guides/plugin-installation).
