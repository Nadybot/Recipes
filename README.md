# Recipes for Nadybot

The tradeskill recipes of [Nadybot](https://github.com/Nadybot/Nadybot) (`!recipe`), and
where the items of the recipes come from. This repository is standalone: its own parser
checks the files and builds the exports, no checkout of the bot is needed. The bot does not
ship the recipes: it imports one complete export per server from GitHub Pages, like it
imports the item data.

- What a recipe file can contain: [docs/RecipeFormat.md](docs/RecipeFormat.md)
- How the files are laid out: [`.agents/skills/recipe-json/SKILL.md`](.agents/skills/recipe-json/SKILL.md)

The repository is licensed [AGPL-3.0-or-later](LICENSE).

## Layout

```text
recipes/<id>.json                 the base: what applies on the servers without deviations
item_sources.json                 where to get the items, for all recipes
dimensions/<n>/                   the deviations of the server with the dimension number n
docs/RecipeFormat.md              the format of the files, the deviations, the export
bin/build.php                     builds the exports into dist/
bin/format.php                    lays out the files
src/                              the format: parser, layout, the JSON splitter
tests/                            the tests of the files and of the build
```

## Working on the recipes

```sh
composer install                # once, for the tools and the tests
php bin/format.php              # lay out every recipe file
php bin/format.php --check      # list the files that are not laid out
vendor/bin/phpunit -c phpunit.xml
php bin/build.php               # build the exports of every server into dist/
```

## Publishing

A push to `main` runs the tests, builds the exports and publishes them on GitHub Pages,
at `https://nadybot.github.io/Recipes/rk<dimension>-recipes.json`. The bots look for a new
version once a day, and `!recipeupdate` imports it right away.
