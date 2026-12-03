Update OZ plugins to versions compatible with your game and dependencies. Read the release notes and back up world data, plugin data and configuration before updating.

## Update in game

1. Sign in as an administrator and open `/ozt config`.
2. Select **Check for updates** or check a selected plugin individually. The server needs access to GitHub for these checks.
3. Select a plugin and **Update**, review the displayed versions and confirm. When multiple updates are available, **Update all** can install them in sequence.
4. OZ Tools reloads plugins after a single update. For a batch, it reloads them once after the updates. Check the in-game result and server log.

```text
/ozt config → Check for updates → read release notes
→ confirm Update → verify the plugin reload
```

## Windows and manual updates

On Windows servers, in-game updates of already installed plugins are **disabled by default** because running plugins can lock files. New installations, update checks and release notes remain available. Current OZ Tools versions let administrators deliberately opt in with `allowWindowsUpdate=true`. Individual updates may still fail when files are locked. The setting is in `Plugins/OZTools/settings.<world-name>.json` and the plugin's admin settings. It applies to the server running the plugins.

For a manual update, stop the game or server process completely, back up plugin data and configuration, and download the new release ZIP. Replace the supplied program files according to the project's README, preserve your data and settings, then restart the process. If the OZ Tools `lib` structure changes, follow the release notes and replace the entire supplied `Plugins/OZTools/lib` directory when directed. Check the startup messages and installed versions.

See the [OZ Tools repository](https://github.com/Devidian/rw-plugin-oz-tools#core-features) for details and [Plugin Installation](/guides/plugin-installation) for initial setup.
