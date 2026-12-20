OZ Tools can discover GitHub releases. An administrator starts installation in the plugin manager via `/ozt config`. Publishing alone leaves servers unchanged.

## Already installed plugins

Replace OWNER and REPO with your public GitHub repository. Set these fields in `src/resources/plugin.yml`. The template starts with `website: N/A`.

```yaml
name: Welcome
main: example.Welcome
version: 1.2.3
website: https://github.com/OWNER/REPO/releases
```

For installed plugins outside the catalog, the [update service](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/de/omegazirkel/risingworld/tools/PluginUpdateService.java) extracts the owner and repository from `website`. It also accepts `https://api.github.com/repos/OWNER/REPO/releases/latest`. Catalog entries take precedence. The Tools README mentions external opt-in. The inspected 0.41.0 service does not check `allowExternalPluginRepositories`.

1. Publish a stable release available through GitHub's `releases/latest`. A tag alone, a draft or a prerelease is insufficient.
2. Use numeric versions like `1.2.3`. Tools strips a leading `v` or `V` and compares components separated by dots or hyphens numerically. Missing and nonnumeric components count as zero. Avoid relying on SemVer suffix ordering.
3. Upload one distribution ZIP as a release asset, for example `Welcome-1.2.3.zip` containing `Welcome/Welcome.jar` and required assets. Without a configured archive name Tools selects the first asset ending in `.zip`. A bare JAR or GitHub's generated source archive is insufficient. Tools accepts flat packages or a single enclosing folder and requires a JAR.

## First installation from the catalog

Without a [catalog entry](https://github.com/Devidian/rw-plugin-oz-tools/blob/main/src/main/resources/plugin-catalog.json), install the first version manually. For inclusion in `externalPlugins`, agree on name, repository, directory, archive and JAR with the catalog maintainers. If configured as `Welcome.zip`, the asset must keep that exact name. The archive must contain the configured `Welcome/Welcome.jar` and no other JARs. Inside the JAR, the name and version in `resources/plugin.yml` must match the entry and release tag without its prefix.

## GitHub Actions example

The [template workflow](https://github.com/Devidian/rw-plugin-maven-template/blob/main/.github/workflows/ci.yml) builds with JDK 25. Set the POM and descriptor to `1.2.3`, incorporate pending changelog fragments, write `release-notes/1.2.3.md` and run `mvn -B clean package`. Test with `release_dry_run`. On tag `v1.2.3`, CI verifies the versions. This release job step assumes the template build job, its artifacts and write permissions.

```yaml
- name: Create GitHub Release
  uses: softprops/action-gh-release@v3
  with:
    tag_name: ${{ github.ref_name }}
    body_path: release-notes/${{ needs.build.outputs.version }}.md
    files: dist/*.zip
```

On an older test installation, check for updates under “Others”, select the update and verify the version after reloading. Tools extracts to temporary storage first. On Windows, checks and new installations remain available. Updates to installed plugins are disabled by default. `allowWindowsUpdate=true` enables in-place replacement with backup and attempted rollback, but locked files may still prevent it. In that case update with the server stopped.
