# LMSA WordPress theme and plugins

Code for flalmsa.org, the Lake Monroe Sailing Association site.

- `lmsa/`: the **LMSA** theme. See `lmsa/README.md`.
- `lmsa-notices/`: the **LMSA Notices** plugin, which runs the site-wide notice bar.
- `lmsa-events/`: the **LMSA Events** plugin: upcoming events from the club's Google Calendar (with labels, links and hidden holidays) and the latest racing results, kept up to date on cached pages. See below.
- `mu-plugins/lmsa-security.php`: **LMSA Security**, a must-use plugin that adds basic browser protections and hides usernames from visitors. It works whatever the theme. See below.

All three require WordPress 6.5+ and PHP 8.1+. GitHub checks every push on PHP 8.1, 8.2 and 8.3. Each release has `lmsa-theme.zip`, `lmsa-notices-plugin.zip` and `lmsa-events-plugin.zip` attached.

## Installing on a site (first time)

1. Open the latest release on GitHub (**Releases** in the repository sidebar) and download `lmsa-theme.zip`, `lmsa-notices-plugin.zip` and `lmsa-events-plugin.zip`.
2. In wp-admin, go to **Plugins › Add New › Upload Plugin**, choose `lmsa-notices-plugin.zip`, then click **Install Now** and **Activate**. Do the same with `lmsa-events-plugin.zip`.
3. Go to **Appearance › Themes › Add New › Upload Theme**, choose `lmsa-theme.zip`, then click **Install Now** and **Activate**.
4. Set the main menu under **Appearance › Menus** ("Main menu" location), then fill in **Appearance › Customize › LMSA Site Content** (the events settings are there too, under **Home page: upcoming events**).
5. **Private repository only:** WordPress needs a token to see updates. On GitHub, create a fine-grained personal access token (**Settings › Developer settings › Fine-grained tokens**). Limit it to this repository, with **Contents: Read-only** permission. Then add it to the site's `wp-config.php`, above the "That's all, stop editing" line:

   ```php
   define( 'LMSA_GITHUB_TOKEN', 'github_pat_...' );
   ```

   A public repository needs no token.

## LMSA Events plugin

Reads the club's public calendar feed every hour, applies the label and link rules, finds the newest links on the racing results page, and keeps `wp-content/uploads/lmsa/home.json` up to date for pages served from a cache. When the hourly run finds that the events or results shown have changed, it also clears GoDaddy's cache (the same as **Flush Cache** in wp-admin; on other hosts this does nothing). Settings: **Appearance › Customize** (with the LMSA theme, under **LMSA Site Content › Home page: upcoming events**; otherwise **LMSA events**).

- **With the LMSA theme:** the theme shows the events and results on its home page, in its own design. Without the plugin, the theme's home page shows a link to the calendar instead, and the Dashboard says the plugin is missing.
- **With any other theme** (for example the default theme WordPress falls back on): the plugin adds a simple list of upcoming events and the latest results to the top of the home page.
- **Anywhere:** the **LMSA upcoming events** and **LMSA latest results** blocks, or the `[lmsa_events limit="5"]` and `[lmsa_results limit="4"]` shortcodes. On the LMSA theme's home page they're left out, since the theme already shows both.

The plugin's settings are stored where the LMSA theme kept them up to 1.0.x (the `lmsa_options` option), and the events file and hourly job keep their names, so nothing needs moving.

**Moving from theme 1.0.x:** install and activate the plugin first, then update the theme. While the old theme is active, the plugin waits (a notice says so) and the theme keeps doing the job; after the theme update the plugin takes over.

## LMSA Security (must-use plugin)

Upload `mu-plugins/lmsa-security.php` by SFTP to the site's `wp-content/mu-plugins/` folder (create the folder if it isn't there). WordPress loads it on every request: there's nothing to activate, and it can't be switched off from the dashboard. It's listed under **Plugins › Must-Use**. It has no automatic updates: to update it, upload the new copy over the old one. To remove it, delete the file. After uploading or changing it, flush the site cache.

What it does:

- **Headers** on every page: `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` and `X-Frame-Options: SAMEORIGIN` (other sites can't show the pages in a frame).
- **Usernames hidden from visitors:** the REST API's user list only answers people who can write posts (the editor needs it); author pages (`/author/…/`, `/?author=1`) are "Page not found"; the sitemap's author list and the author fields in link previews are removed.

Not covered by code: WordPress shows each author's display name in the RSS feed and on posts, so a display name shouldn't be the same as the username (**Users › Profile › Display name publicly as**).

## Updating

New releases show up in **Dashboard › Updates** (and on the Plugins and Themes screens) like any other update. Click **Update**. WordPress checks about twice a day; **Check again** on the Updates screen checks right away.

This works through the `Update URI` header in `lmsa/style.css`, `lmsa-notices/lmsa-notices.php` and `lmsa-events/lmsa-events.php`: WordPress asks this repository's latest release for updates instead of wordpress.org. The code is in `class-lmsa-github-updater.php`. The theme and each plugin carry an identical copy, so each works without the others.

You can also install a release by hand: upload the newer zip the same way as above, and WordPress offers **Replace current with uploaded**.

## Publishing a new version

Commit your changes on `main`, write the release notes in `release-notes/v1.1.0.md` (Markdown: what changed, for the people who update the site), then run:

```bash
scripts/release.sh 1.1.0
```

The notes are required; you can also keep them elsewhere and pass the file: `scripts/release.sh 1.1.0 ~/notes.md`. They appear on the GitHub release and in WordPress under **View details** next to the update.

The script sets that version in the theme and both plugins, commits it with the notes, tags `v1.1.0` and pushes. GitHub Actions runs the checks and then publishes the release with the three zips; sites see the update within a few hours. The theme and plugins always share one version number.
