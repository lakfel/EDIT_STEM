# Prompt for setting up the project on another computer

Copy the prompt below into your coding assistant after cloning this repository on a different computer.

---

You are helping me run this local university serious-games library prototype from this repository on a new Windows 11 computer.

## Project context

- This is a Drupal 11 project installed with Composer, Drush, PHP 8.4, Apache, and MariaDB in Docker Compose.
- Docker Compose also runs a separate Nginx service for browser-playable sample games.
- The Drupal site should be available at `http://localhost:8080`; the separate game host should be at `http://localhost:8090`.
- The public catalog is `/library`; the classification matrix is `/matrix`; Drupal's Views example is `/library-list`.
- The custom module is `web/modules/custom/editstem_library`; the custom theme is `web/themes/custom/editstem`.
- Composer dependencies, Drupal core, database contents, Drupal uploaded files, and Docker volumes are not stored in Git. `composer.json` and `composer.lock` are committed so dependencies can be rebuilt.
- The standalone images in `web/modules/custom/editstem_library/images/covers/` are project assets and should remain in the repository. The included demo games under `games/` are also required.

## Instructions

1. Inspect the repository instructions, `compose.yaml`, `Dockerfile`, `composer.json`, `.gitignore`, and Drupal module/theme files before changing anything. Do not replace project configuration just to make setup easier.
2. Check that Docker Desktop is installed and running, Docker Compose works, and ports 8080 and 8090 are free. Report any missing dependency or port conflict clearly.
3. Start the containers with `docker compose up -d --build`, then inspect `docker compose ps` and the web container logs. Wait for MariaDB to become healthy and Composer installation in the web container to finish.
4. Check whether Drupal is already installed before running an installer. If it is a fresh database only, install Drupal using the commands in the root `README.md`. The local demo install uses the sample credentials documented there; these credentials are for local testing only.
5. For a fresh site, enable `editstem_library`, enable the `editstem` theme, set it as the default theme, set `/library` as the front page, run `drush updb -y`, and rebuild caches with `drush cr`. Do not reinstall an existing database.
6. Verify all of the following in the browser and with Drush where practical:
   - `http://localhost:8080/library` loads and shows ten fictional game records.
   - The catalog search and EDI focus filter work.
   - The game cards link to playable pages and the public page does not require login.
   - The sample browser game loads from the independent origin on port 8090.
   - `/matrix`, `/matrix?view=heatmap`, and `/matrix?view=facets` render the three classification visualizations.
   - `/library-list` renders the native Drupal Views listing.
   - Cover image requests return successfully; Forest of Choices and Energy Workshop may use CSS fallback art if their mockups have not been added.
   - Student and Teacher roles, Editorial moderation, and the review/publish path are present. Do not create or publish real user data during verification.
7. If something fails, identify the exact command, error, and likely cause; make the smallest repair; repeat the affected checks. Keep changes in the working tree for review.
8. Never run `docker compose down -v`, delete Docker volumes, reset the database, or overwrite site files as a troubleshooting shortcut. Ask before any action that would erase persistent local data.
9. Do not print, commit, or transmit secrets. Keep `.env`, Drupal `settings.php`, database dumps, backups, private user uploads, and private keys out of Git. Ask me to provide any genuinely required local secret through a secure method. Do not ask me to paste secrets into chat.
10. At the end, summarize what started, what passed, what failed, any files changed, and the exact URLs/commands I should use next.

---

## Notes for the human setting it up

Open PowerShell in the cloned project folder and follow the root `README.md`. The Compose file contains simple demo-only database credentials so the local prototype can run without a separate secrets setup. Do not reuse those values for a public or production deployment. Docker database and uploaded-file volumes stay on that computer and are not transferred by GitHub.
