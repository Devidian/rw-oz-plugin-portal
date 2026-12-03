[OZ Tools](/plugins/oz-tools/installation) provides the shared foundation for OZ plugins. Install OZ Tools first, then add the extensions you need.

## Prerequisites

You need Rising World Unity, access to the `Plugins` directory of the game or dedicated server installation, and administrator rights to manage plugins in game. Choose releases compatible with your game and plugin versions. Check each plugin's README for dependencies and other requirements.

## 1. Install OZ Tools manually

1. Download the latest stable ZIP package from [OZ Tools releases on GitHub](https://github.com/Devidian/rw-plugin-oz-tools/releases).
2. Extract its plugin folder into the `Plugins/` directory of your game or server installation. The JAR should be at `Plugins/OZTools/OZTools.jar`. Keep the included subdirectories, including `lib`, inside `OZTools`.
3. Start the game or dedicated server and open your world. Check the startup log if OZ Tools does not load.

## 2. Install additional plugins in game

As an administrator, open plugin settings with `/ozt config`. The plugin menu opened by `/ozt open` also leads to the settings. Choose **Check for updates** to check the catalogue and available releases. Then select an available OZ plugin in the list and choose **Install**. Confirm the dialog. OZ Tools reloads plugins after installation. Check the in-game result and server log if there is a problem.

```text
Install OZ Tools → start the world → /ozt config
→ Check for updates → select a plugin → Install → plugins reload
```

The catalogue contains approved projects. Install required dependencies before dependent plugins and follow their documented compatibility requirements. External plugins have separate source and approval requirements.

## Manual installation alternative

Download the published ZIP of the desired plugin from its releases. Extract its plugin folder into `Plugins/`. If the archive has a JAR and supporting files at its top level, create a dedicated plugin folder and keep the files and subdirectories together. Install required dependencies. Restart the server or reload plugins as directed by the project, then check startup messages.

The [plugin overview](/) links to project pages with releases and READMEs. For containers, see [Docker Game Server](/infrastructure/docker-game-server). For existing installations, see [Plugin Updates](/guides/plugin-updates).
