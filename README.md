# Say Hello: Sidealong

## Purpose

Sidealong is the plugin Say Hello installs on the WordPress websites it looks after. It gives each user the choice to show or hide automatic update controls in the admin, keeps update notices out of the way, and adds a few small improvements to the admin screens. It updates itself from its GitHub repository.

## Features

### Update controls

- **Opt-in per user**: Each user can choose on their profile whether to see automatic update controls. The setting is saved with nonce verification.
- **Capability check**: Controls are only shown to users who have opted in and have `update_core`, `update_plugins` or `update_themes`.
- **Plugin auto-updates**: Hides the "Enable automatic updates" toggle for plugins from users who haven't opted in.
- **Theme auto-updates**: Hides the "Enable automatic updates" toggle for themes from users who haven't opted in.
- **Core updates display**: Hides the core auto-update status on the Updates screen (`update-core.php`) from users who haven't opted in.
- **Core update settings**: Blocks the `core-major-auto-updates-settings` action for users who haven't opted in.
- **AJAX toggle blocking**: Rejects AJAX requests to toggle automatic updates (`wp_ajax_toggle_auto_updates`) from users who haven't opted in.

### Update notifications

- **Update nag removal**: Hides the WordPress update nag in the admin, on single sites and multisite networks.
- **Admin bar**: Removes the "Updates", WordPress logo and "Edit site" (Site Editor) items from the admin bar for all users.

### Comments

Settings → Discussion gets a "Suppress comments" checkbox, noted there as added by Say Hello client solutions. When it is ticked, commenting is suppressed throughout the website (adapted from [shp-suppress-comments](https://github.com/SayHelloGmbH/shp-suppress-comments)). It is independent of WordPress's own "Allow people to submit comments on new posts" setting. Unticking it restores everything; no comments are deleted.

- **Closed everywhere**: Comments and pings are closed on all posts, including older posts that still allowed them, and existing comments are hidden.
- **Post types**: Removes comment and trackback support from every post type, so the Discussion panel, comment meta boxes and Comments column disappear.
- **Submissions blocked**: Comments sent through the comment form are stopped, and comments added with `wp_new_comment()` are rejected and not saved.
- **APIs and feeds**: Removes the REST API comment endpoints and the XML-RPC comment methods, and blocks comment feeds and their links.
- **Admin**: Removes the Comments menu, the Comments item in the admin bar, the dashboard's Recent Comments widget and its comment counts, and the Recent Comments widget. The Discussion settings screen stays, so the option can be switched off again.

The Comments item is also removed from the admin bar whenever "Allow people to submit comments on new posts" is switched off, even if comments aren't suppressed.

### Editor

- **Responsive editing disabled**: Disables responsive editing in the block editor.

### Redirects

- **Random content redirects disabled**: Disables WordPress redirects to random content.

### Media Library

- **Alt text column**: Adds an "Alt text" column after the File column in the media library list view. Images without alt text show a dash; other file types leave the cell empty.
- In-browser image conversion is disabled until it's been fully tested.

### Translations

The plugin is translated into German for Germany (`de_DE`, `de_DE_formal`) and Switzerland (`de_CH`, `de_CH_informal`), and into French (`fr_FR`). The files are in `languages/`: `shp-sidealong.pot` is the template, and each locale has a `.po` source with the `.mo` and `.l10n.php` files WordPress loads.

To update them after changing strings, regenerate the template with `wp i18n make-pot . languages/shp-sidealong.pot --domain=shp-sidealong --exclude=.github,.vscode`, update the `.po` files, then run `wp i18n make-mo languages` and `wp i18n make-php languages`.

## Installation

1. Put the plugin folder in `wp-content/plugins/shp-sidealong/`, either from a ZIP of a version tag or as a clone of the repository.
2. Activate the plugin. On a multisite network, activate it network-wide.

## Usage

- Visit a user profile (your own or another user you can edit).
- Tick or untick "Show automatic update controls" and save.
- Users who opt in see automatic update controls if they also have an update capability.
- Users who don't opt in see no automatic update toggles or status.

## Updates

The plugin is updated through WordPress's own plugin updates, from the GitHub repository in its `Update URI` header: <https://github.com/SayHelloGmbH/shp-sidealong>.

- **Versions**: Every version tag in the repository, such as `1.7.0`, is a release. The highest one is offered as the update once it is higher than the installed version. Tags that aren't plain version numbers are ignored; a leading `v` is allowed.
- **Package**: The update is GitHub's source archive of that tag. The plugin renames the unpacked folder so the update replaces the installed plugin instead of being installed next to it. Development files (`.editorconfig`, `.vscode`, `phpcs.xml`) are left out of the archive by `.gitattributes`.
- **Checks**: The result is cached for 6 hours, or 1 hour after a failed check. "Check again" on Dashboard → Updates skips the cache. Checks only run in the admin, in cron and in WP-CLI.
- **Icon**: The update screens show the plugin's own icon from `assets/`.
- **Plugin row**: On the Plugins screen, the plugin links to its GitHub repository instead of a "View details" popup.

### GitHub token (optional)

The repository is public, so no token is needed. GitHub limits requests without a token to 60 an hour per IP address; the cache keeps each site far below that, but on shared hosting other sites on the same server count towards the same limit. If update checks fail because of it, add a token to `wp-config.php`:

```php
define('SHP_SIDEALONG_GITHUB_TOKEN', 'github_pat_…');
```

- A fine-grained personal access token with no extra permissions is enough for a public repository. It raises the limit to 5,000 requests an hour.
- The token is only sent to this repository's GitHub API URLs (`https://api.github.com/repos/SayHelloGmbH/shp-sidealong/…`).
- If the repository is ever made private again, the token needs read-only "Contents" permission for it, and every site needs one.

### Releasing a new version

The repository uses git flow, with `main` for releases and `develop` for ongoing work.

1. `git flow release start X.Y.Z` (or `git flow hotfix start X.Y.Z` for a fix to a release).
2. Change the `Version:` header in `shp-sidealong.php` to `X.Y.Z` and commit it.
3. `git flow release finish X.Y.Z` (or `git flow hotfix finish X.Y.Z`).
4. `git push origin main develop --tags`.

Sites see the new version at their next update check.

## Configuration

### Default constants

The plugin sets two WordPress constants if they aren't already defined:

- `WP_AUTO_UPDATE_CORE` (defaults to `false`) — Disables automatic core updates unless enabled elsewhere.
- `DISALLOW_FILE_EDIT` (defaults to `true`) — Disables the plugin and theme file editors in the admin.

### Permission checks

The plugin checks permissions directly rather than through the WP Abilities API. Looking an ability up via `wp_get_ability()` before `rest_api_init` (e.g. on `admin_init`) stops the MCP adapter bundled with Elementor from registering its own abilities, which causes "ability not found" notices.

### Translations

Strings use the `shp-sidealong` text domain. Translation files go in `shp-sidealong/languages/` (e.g. `shp-sidealong-de_DE.mo`).

## Security

- A nonce protects saving the profile setting.
- Capabilities are checked before any update control is shown or used.
- Direct requests and AJAX requests to change automatic updates are blocked for users who haven't opted in.
- Update packages are only downloaded from this repository on GitHub, and a GitHub token, if set, is never sent anywhere else.

## Development

- `phpcs --standard=phpcs.xml shp-sidealong.php src` checks the coding standard (PSR-2 with tabs).
- `phpstan analyse -l max shp-sidealong.php src` runs static analysis.

## Files

- `shp-sidealong.php` — main plugin file.
- `src/Updater.php` — updates the plugin from GitHub.
- `assets/icon.svg`, `assets/icon-128x128.png`, `assets/icon-256x256.png` — the plugin icon shown on the update screens. The handshake is the "handshake" icon from [Lucide](https://lucide.dev) (ISC licence).
- `.github/workflows/release.yml` — attaches `shp-sidealong.zip` to a GitHub Release for each version tag.
- `.gitattributes` — leaves development files out of the update packages.

## Requirements

- PHP 8.0 or later.
