OZ Tools kann GitHub-Releases erkennen. Die Installation löst ein Administrator im Plugin-Manager über `/ozt config` aus. Ein Release allein ändert keinen Server.

## Bereits installiertes Plugin

Ersetze OWNER und REPO durch dein öffentliches GitHub-Repository. Ergänze diese Felder in `src/resources/plugin.yml`. Die Vorlage hat zunächst `website: N/A`.

```yaml
name: Welcome
main: example.Welcome
version: 1.2.3
website: https://github.com/OWNER/REPO/releases
```

Der [Update-Dienst](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/tools/PluginUpdateService.java) liest bei installierten Plugins außerhalb des Katalogs den Eigentümer und Repository-Namen aus `website`. Auch `https://api.github.com/repos/OWNER/REPO/releases/latest` funktioniert. Bei Katalogeinträgen hat das hinterlegte Repository Vorrang. Die Tools-README erwähnt eine externe Freigabe. Der untersuchte Dienst in 0.41.0 prüft `allowExternalPluginRepositories` nicht.

1. Veröffentliche ein stabiles Release, das GitHub unter `releases/latest` liefert. Ein Tag allein, ein Entwurf oder ein Vorabrelease reicht nicht.
2. Verwende numerische Versionen wie `1.2.3`. Tools entfernt ein führendes `v` oder `V` und vergleicht durch Punkt oder Bindestrich getrennte Teile numerisch. Fehlende und nicht numerische Teile zählen als null. Verlasse dich bei Suffixen nicht auf SemVer-Sortierung.
3. Lade genau eine Distributions-ZIP als Release-Asset hoch, etwa `Welcome-1.2.3.zip` mit `Welcome/Welcome.jar` und den benötigten Assets. Ohne vorgegebenen Archivnamen wählt Tools das erste Asset mit der Endung `.zip`. Ein einzelnes JAR oder das automatisch erzeugte Quellarchiv genügt nicht. Tools akzeptiert flache Pakete oder einen gemeinsamen Hauptordner und verlangt eine JAR-Datei.

## Erstinstallation aus dem Katalog

Ohne [Katalogeintrag](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/main/resources/plugin-catalog.json) installierst du die erste Version manuell. Für eine Aufnahme unter `externalPlugins` stimme Name, Repository, Verzeichnis, Archiv und JAR mit den Katalogbetreibern ab. Für ein konfiguriertes `Welcome.zip` muss der Assetname exakt gleich bleiben. Das Archiv muss `Welcome/Welcome.jar` entsprechend dem Eintrag enthalten, ohne weitere JARs. In der JAR müssen Name und Version in `resources/plugin.yml` zum Eintrag und zum Release-Tag ohne Präfix passen.

## Beispiel für GitHub Actions

Der [Vorlagenworkflow](https://github.com/Devidian/rw-plugin-maven-template/blob/main/.github/workflows/ci.yml) baut mit JDK 25. Setze POM und Deskriptor auf `1.2.3`, übernimm offene Changelog-Fragmente, erstelle `release-notes/1.2.3.md` und prüfe `mvn -B clean package`. Teste den Workflow mit `release_dry_run`. Beim Tag `v1.2.3` prüft die CI die Versionen. Dieser Schritt im Release-Job setzt den Build-Job, dessen Artefakte und Schreibrechte voraus.

```yaml
- name: Create GitHub Release
  uses: softprops/action-gh-release@v3
  with:
    tag_name: ${{ github.ref_name }}
    body_path: release-notes/${{ needs.build.outputs.version }}.md
    files: dist/*.zip
```

Prüfe mit einer älteren Testinstallation unter „Andere“ die Updates, wähle das Update und kontrolliere nach dem Neuladen die Version. Tools entpackt zunächst temporär. Unter Windows bleiben Prüfungen und Erstinstallationen möglich. Updates installierter Plugins sind standardmäßig gesperrt. `allowWindowsUpdate=true` erlaubt den Austausch mit Sicherung und Rückfallversuch, aber gesperrte Dateien können ihn verhindern. Aktualisiere dann bei gestopptem Server.
