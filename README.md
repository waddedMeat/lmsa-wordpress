# LMSA WordPress theme and plugin

Code for flalmsa.org, the Lake Monroe Sailing Association site.

- `lmsa/`: the **LMSA** theme. See `lmsa/README.md`.
- `lmsa-notices/`: the **LMSA Notices** plugin, which runs the site-wide notice bar.

Both require WordPress 6.5+ and PHP 8.1+. GitHub checks every push on PHP 8.1, 8.2 and 8.3. Each release has `lmsa-theme.zip` and `lmsa-notices-plugin.zip` attached.

## Installing on a site (first time)

1. Open the latest release on GitHub (**Releases** in the repository sidebar) and download `lmsa-theme.zip` and `lmsa-notices-plugin.zip`.
2. In wp-admin, go to **Plugins › Add New › Upload Plugin**, choose `lmsa-notices-plugin.zip`, then click **Install Now** and **Activate**.
3. Go to **Appearance › Themes › Add New › Upload Theme**, choose `lmsa-theme.zip`, then click **Install Now** and **Activate**.
4. Set the main menu under **Appearance › Menus** ("Main menu" location), then fill in **Appearance › Customize › LMSA Site Content**.
5. **Private repository only:** WordPress needs a token to see updates. On GitHub, create a fine-grained personal access token (**Settings › Developer settings › Fine-grained tokens**). Limit it to this repository, with **Contents: Read-only** permission. Then add it to the site's `wp-config.php`, above the "That's all, stop editing" line:

   ```php
   define( 'LMSA_GITHUB_TOKEN', 'github_pat_...' );
   ```

   A public repository needs no token.

## Updating

New releases show up in **Dashboard › Updates** (and on the Plugins and Themes screens) like any other update. Click **Update**. WordPress checks about twice a day; **Check again** on the Updates screen checks right away.

This works through the `Update URI` header in `lmsa/style.css` and `lmsa-notices/lmsa-notices.php`: WordPress asks this repository's latest release for updates instead of wordpress.org. The code is in `class-lmsa-github-updater.php`. The theme and the plugin each carry an identical copy, so either works without the other.

You can also install a release by hand: upload the newer zip the same way as above, and WordPress offers **Replace current with uploaded**.

## Publishing a new version

Commit your changes on `main`, write the release notes in `release-notes/v1.1.0.md` (Markdown: what changed, for the people who update the site), then run:

```bash
scripts/release.sh 1.1.0
```

The notes are required; you can also keep them elsewhere and pass the file: `scripts/release.sh 1.1.0 ~/notes.md`. They appear on the GitHub release and in WordPress under **View details** next to the update.

The script sets that version in the theme and the plugin, commits it with the notes, tags `v1.1.0` and pushes. GitHub Actions runs the checks and then publishes the release with both zips; sites see the update within a few hours. The theme and plugin always share one version number.
