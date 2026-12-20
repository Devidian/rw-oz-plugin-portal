The [official Maven template](https://github.com/Devidian/rw-plugin-maven-template) gives you a working Rising World plugin with commands, translations, JSON settings, optional UI and ZIP packaging. You can also use public APIs from your own project.

## From repository to plugin

1. Choose “Use this template” on GitHub, create your repository, clone it and open the folder containing [pom.xml](https://github.com/Devidian/rw-plugin-maven-template/blob/main/pom.xml).
2. Check that both `javac -version` and `mvn -version` report JDK 25. The template sets `--release 25` without pinning a specific minimum Apache Maven version. Compare the bundled Rising World PluginAPI 0.9.4 in `libs/PluginAPI.jar` with your target server.
3. Change the Maven coordinates, project name, Java packages including Gson relocation, entry class, icons, assembly descriptor and CI references. Duplicate classes can shadow one another in the shared class loader.
4. Set a unique name, fully qualified `main`, version matching the POM, author, description and [release URL](/developers/automatic-updates) in `src/resources/plugin.yml`. The included UI examples compile against `com.github.devidian:rw-plugin-oz-tools:0.31.3`. Resolve it from GitHub Packages or install it locally as CI does. It is `provided` and optional at runtime.

## Entry point and configuration

Save this minimal entry point as `src/example/Welcome.java` with `main: example.Welcome`. It logs the name and version on startup using only the PluginAPI.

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

In the full [MavenTemplate](https://github.com/Devidian/rw-plugin-maven-template/blob/main/src/de/omegazirkel/risingworld/MavenTemplate.java), `onEnable()` starts the runtime and registers the entry point as the listener. Delegate events to handlers and release timers and registrations in `onDisable()`. Add options to `PluginSettings`. The template checks the active world's JSON file every two seconds and returns translated text without Tools.

## Test the package

Run `mvn -B clean package` and `scripts/verify-optional-oz.sh`. Before distributing the ZIP in `dist/`, check that it contains the plugin directory with its JAR and assets. Extract that directory under `Plugins/` on a test server. Check startup, commands and reload first without and then with [optional providers](/developers/optional-oz).
