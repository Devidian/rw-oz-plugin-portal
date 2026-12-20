Das [offizielle Maven-Template](https://github.com/Devidian/rw-plugin-maven-template) liefert ein lauffähiges Rising-World-Plugin mit Befehlen, Übersetzungen, JSON-Einstellungen, optionaler Oberfläche und ZIP-Build. Du kannst die öffentlichen APIs auch in einem eigenen Projekt verwenden.

## Vom Repository zum Plugin

1. Erstelle mit „Use this template“ ein eigenes GitHub-Repository, klone es und öffne den Ordner mit der [pom.xml](https://github.com/Devidian/rw-plugin-maven-template/blob/main/pom.xml).
2. Prüfe mit `javac -version` und `mvn -version`, dass Compiler und Apache Maven JDK 25 verwenden. Die Vorlage setzt `--release 25`, nennt aber keine feste Maven-Mindestversion. Sie bringt die Rising World PluginAPI 0.9.4 in `libs/PluginAPI.jar` mit. Vergleiche sie mit dem Zielserver.
3. Ändere Maven-Koordinaten, Projektname, Java-Pakete einschließlich Gson-Relocation, Einstiegsklasse, Icons, Assembly-Datei und CI-Verweise. Gleichnamige Klassen können sich im gemeinsamen Klassenlader verdecken.
4. Setze in `src/resources/plugin.yml` den eindeutigen Namen, `main` mit vollständigem Paket, Version wie im POM, Autor, Beschreibung und [Release-URL](/developers/automatic-updates). Für die mitgelieferten UI-Beispiele braucht der Build `com.github.devidian:rw-plugin-oz-tools:0.31.3` aus GitHub Packages oder lokal wie in der CI installiert. Die Abhängigkeit ist `provided` und optional zur Laufzeit.

## Einstieg und Konfiguration

Dieser kleine Einstieg in `src/example/Welcome.java` mit `main: example.Welcome` schreibt beim Laden Name und Version ins Log. Er benötigt nur die PluginAPI.

```java
package example;

import net.risingworld.api.Plugin;

public final class Welcome extends Plugin {
    @Override public void onEnable() {
        System.out.println(getName() + " " + getDescription("version"));
    }

    @Override public void onDisable() {}
}
```

Im vollständigen [MavenTemplate](https://github.com/Devidian/rw-plugin-maven-template/blob/main/src/de/omegazirkel/risingworld/MavenTemplate.java) startet `onEnable()` die Laufzeit und registriert den Einstieg als Listener. Delegiere Ereignisse an Handler und beende Timer und Registrierungen in `onDisable()`. Ergänze Optionen in `PluginSettings`. Die Vorlage prüft die aktive JSON-Datei der Welt alle zwei Sekunden und liefert ohne Tools übersetzte Textantworten.

## Paket testen

Starte `mvn -B clean package` und `scripts/verify-optional-oz.sh`. Prüfe vor dem Verteilen, dass die ZIP in `dist/` den Plugin-Ordner samt JAR und Assets enthält. Entpacke diesen Ordner unter `Plugins/` auf einem Testserver. Prüfe Laden, Befehl und Neuladen zuerst ohne und dann mit [optionalen Anbietern](/developers/optional-oz).
