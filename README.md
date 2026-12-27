# Sleeky / Sleekier for YOURLS

This repository now tracks [Sleekier](https://github.com/toineenzo/Sleekier) 3.1.0 plus a News Targeted overlay.

Sleeky 2.6.1 remains available on branch `sleeky-2.x` and tag `sleeky-2.6.1`.

Sleekier is the successor of Sleeky by Flynn Tesoriero. Credit for Sleekier belongs to Toine Rademacher (toineenzo). This fork keeps the MIT license and those copyright notices.

## Layout

- `index.php`: public homepage. Activates through the Sleekier plugin, then the News Targeted overlay.
- `user/plugins/sleekier/`: Sleekier 3.1.0
- `user/plugins/sleekier-nt/`: overlay for cookies, legal pages, upload and password fields, SEO tags, admin email, and admin plugin search
- `user/plugins/nt-change-password/`: Change Password page that hashes with YOURLS phpass and updates only the signed-in user
- `install/frontend/page-layout-start.php` and `page-layout-end.php`: restyled layouts for About, Contact, Terms, Privacy, login, and register pages

## Install

1. Install YOURLS 1.10 or newer. The overlay supplies `yourls_esc_html_with_whitelist()` and `yourls_get_flood_delay()` when the core is still 1.10.4.
2. Copy `index.php` to the YOURLS root.
3. Copy `user/plugins/sleekier`, `user/plugins/sleekier-nt`, and `user/plugins/nt-change-password` into `user/plugins/`.
4. Copy `install/frontend/page-layout-start.php` and `page-layout-end.php` to `frontend/` if the site uses those layouts.
5. In YOURLS admin, deactivate Sleeky Backend if it is active.
6. Activate **Sleekier**, then **Sleekier NT Overlay**.
7. Deactivate any older Change Password plugin that writes plaintext or matches commented sample users, then activate **Change Password**.
8. Open Manage Plugins, Sleekier, and set site name, logo, footer links, custom keywords, and hCaptcha.

Do not run Sleeky Backend and Sleekier at the same time.

## Overlay notes

The overlay does not edit Sleekier core. It wraps the homepage HTML so later Sleekier updates stay mergeable. On YOURLS 1.10.4 it also polyfills the 1.10.5 helpers that Sleekier 3.1.0 calls while rendering the homepage.

News Targeted sites still keep their own `frontend/` cookie banner, logo, and legal page content. The overlay reads those files when they exist.

Optional link passwords are stored through the Upload and Shorten plugin. YOURLS action hooks receive packed arguments, so the overlay registers a compatible password callback and creates a password row for normal short links.

The overlay adds a plugin search box at the top of the admin sidebar. It finds active plugin pages and inactive plugins. Sleekier 3.1.0 still keeps its own search and active/inactive filter on Manage Plugins.

Change Password asks for the current password, new password, and confirmation. It stores a `phpass:` hash and skips commented sample lines in `user/config.php`.

## Secrets

Do not commit `user/config.php`, captcha secrets, or live `frontend/config.php`.

## License

MIT. See `LICENSE.md`.
