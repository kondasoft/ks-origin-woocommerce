# KS Origin

KS Origin is a WordPress block theme for WooCommerce. Edit the theme in `theme/`.

## Local development

The local test site lives in `wp/` and is ignored by Git. Its
`wp/wp-content/themes/ks-origin` symlink points to `theme/`. WooCommerce is
installed in this test site, which uses the `ks_origin` database on the local
MySQL server at `127.0.0.1:3307`.

From the KS Origin project folder, run:

```sh
npm run dev
```

You can also run `./start.sh` directly. The script uses the project's
`wp-router.php` and calls the shared `../../local-platforms/start.sh` only when
MySQL needs to start. Press `Ctrl+C` to stop the KS Origin PHP server.

The terminal shows startup messages and errors. Startup messages, errors, and
4xx/5xx responses for the current session are written to `.dev-server.log` in
the project folder.

Open [the store](http://localhost:8083) or [WordPress admin](http://localhost:8083/wp-admin/).
When on Wi-Fi, `start.sh` also prints a `Network` URL (e.g. `http://<lan-ip>:8083`) for testing on a phone on the same network.
Use the WordPress test login from `../../local-platforms/credentials.env`.

## Packaging the theme

Package the contents of `theme/` under a top-level `ks-origin/` folder in the
ZIP so WordPress finds `ks-origin/style.css`.
