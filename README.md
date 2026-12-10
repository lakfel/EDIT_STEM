# EDIT STEM | Serious Game Library

A local Drupal prototype for assessing the technical feasibility of a university library of serious games, including EDI topic tags and a provisional behavior-change classification model.

## Prototype status

- Drupal 11.4.14 and Drush 13 are installed with Composer.
- PHP 8.4/Apache and MariaDB run through Docker Compose. A separate Nginx service hosts browser games.
- Drupal provides the `Serious Game` content type, taxonomy vocabularies, Student and Teacher roles, Editorial Content Moderation, and a native Views listing.
- Ten fictional records have multiple tags in each of three classification levels and an EDI focus tag.
- Published game pages embed playable browser content without sign-in. Sample game URLs use `http://localhost:8090/<slug>/`, separate from Drupal at `http://localhost:8080`.
- The `editstem` theme extends Olivero. Eight generated WebP cover mockups are in `web/modules/custom/editstem_library/images/covers/`; Forest of Choices and Energy Workshop retain their CSS fallback covers until those images are available.

## Checked environment

The initial environment check found Windows 11, Docker CLI/Compose, and Docker Desktop 29.8.0. DDEV, PHP, Composer, and Drush were not available as local executables. Drupal Composer dependencies are installed in the project/container. DDEV's Windows installer download was attempted but its connection closed, so the prototype uses Docker Compose directly without paid services.

## Start the prototype

Run these commands in PowerShell from the project folder:

```powershell
docker compose up -d --build
docker compose exec web php -v
docker compose exec web vendor/bin/drush status
```

On a fresh installation, install Drupal and enable the prototype:

```powershell
docker compose exec web vendor/bin/drush site:install standard `
  --db-url='mysql://drupal:drupal@db/drupal' `
  --site-name='EDIT STEM | Serious Game Library' `
  --account-name=admin --account-pass=admin -y
docker compose exec web vendor/bin/drush en editstem_library -y
docker compose exec web vendor/bin/drush theme:enable editstem -y
docker compose exec web vendor/bin/drush config:set system.theme default editstem -y
docker compose exec web vendor/bin/drush config:set system.site page.front /library -y
docker compose exec web vendor/bin/drush updb -y
docker compose exec web vendor/bin/drush cr
```

Open <http://localhost:8080/library>. Local demo credentials are `admin` / `admin`; change them before exposing the site beyond a demo environment. The separate game server is at <http://localhost:8090>. The matrix is at <http://localhost:8080/matrix>.

## Classification model and visualizations

The model keeps EDI topics as a filterable subject focus and classifies each game across three multi-value levels. Each level requires at least one assignment:

1. **Change stage:** Precontemplation, Contemplation, Preparation, Action, Maintenance, Termination.
2. **Change process:** Consciousness Raising, Dramatic Relief, Self-reevaluation, Environmental Reevaluation, Self-liberation, Social Liberation, Counterconditioning, Stimulus Control, Contingency Management, Helping Relationships.
3. **Locus of change:** Individual, Interpersonal, Institutional, Structural. This third level is a provisional extension for analyzing where change is situated, not a Transtheoretical Model construct.

EDI focus terms include Equity and access, Accessibility and inclusion, Representation and identity, Bias and data, Discrimination and power, and Intersectionality. These can filter catalog and matrix results but do not replace the three analytical levels.

The three matrix views are:

- `/matrix?view=single&level=stage`: games by the selected stage, process, or locus tags.
- `/matrix?view=heatmap`: stage × process heatmap; a cell counts distinct games tagged with both terms.
- `/matrix?view=facets`: four stage × process heatmaps, one panel for each locus of change.

All views accept an optional `edi_focus=<term-id>` filter. Heatmap co-occurrence means the game has both tags; it does not claim that a process causes or corresponds exclusively to a stage. Facets expose the third level without trying to pack three dimensions into one 2D encoding.

The Transtheoretical Model stages/process vocabulary is based on Prochaska and Velicer, *The Transtheoretical Model of Health Behavior Change* (1997): <https://sdlab.fas.harvard.edu/sites/g/files/omnuum5291/files/sdlab/files/prochaska_1997_transtheoretical_model_of_health_behaviour_change.pdf>. The visualization design uses the problem/task, data abstraction, encoding/interaction, and validation framing from Tamara Munzner's nested model: <https://vis.csail.mit.edu/classes/6.859/readings/pdfs/Munzner-ANestedModelForVisualizationDesignAndValidation.pdf>.

## Features covered

1. **Public catalog:** individual illustrated covers, title search, EDI focus filter, authors, year, objective.
2. **Game page:** Description, pedagogical objective, all classifications, and an embedded game without account registration.
3. **Drupal content model:** Serious Game content type with author, year, description, objective, cover, game URL, EDI focus, and three required multi-value taxonomy references.
4. **Editorial workflow:** Students create and submit drafts for review; teachers can review, request changes, or publish.
5. **Interactive matrix:** One-level game matrix, two-level co-occurrence heatmap, and three-level small multiples.
6. **Native Drupal Views:** `/library-list` is an editable listing at `/admin/structure/views`.
7. **Godot Web integration:** Put a Godot web export on the independent game host and set its URL on a game record.

## Technical decisions and current limitations

- Drupal nodes, taxonomy, fields, Workflows, Content Moderation, and Views provide the content/editorial foundation. The custom module supplies demo records and the public presentation/matrix.
- The one-level view exposes classifications as binary game-to-term membership. The two-level heatmap counts co-occurrence at the game level. The third level is shown as small multiples by locus, retaining the same stage × process scale for comparison.
- Sample records and games are fictional. Only a basic playable sample is included, rather than ten complete learning games. There is no analytics, formal learning assessment, or accessibility audit.
- EDI focus labels and locus terms are provisional. The classification of the sample games is illustrative and has not been validated by subject experts.
- The TTM model includes Termination in the vocabulary, but the source describes it as rarely reached/used and it may be less useful for some target behaviors. Interpret individual game tags in context.
- Covers are CSS artwork. The native image field exists, but image styles, rights management, and media review need configuration.
- The iframe works locally because the CMS and game server use separate ports. For HTTPS deployment, serve games over TLS and configure CSP, origin headers, and iframe sandboxing.
- A production student upload/review process needs file limits/type restrictions, malware review, privacy and publication policy, role review, and suitable storage.

## Stop and reset

Stop while preserving data with `docker compose down`; start again with `docker compose up -d`. MariaDB and public files use persistent Docker volumes. `docker compose down -v` removes those volumes and their data.

To reset the demo:

```powershell
docker compose down -v
docker compose up -d --build
```
