# Recipes – notes for coding agents

The recipe data of Nadybot, in the format of `docs/RecipeFormat.md`. This repository is
standalone: its own parser (`src/Format/`) is what the format means, and `build.php` checks
every file with it before an export is made. The bot is only a consumer of the exports and
keeps its own copy of the parser, so a change of the format belongs here first.

- Recipe files are laid out by a tool, never by hand or another formatter: see the
  `recipe-json` skill (`.agents/skills/recipe-json/`).
- After a change run `php bin/format.php --check`, the tests (`vendor/bin/phpunit -c phpunit.xml`)
  and `php bin/build.php`; `composer install` once before.
- A recipe that applies everywhere belongs in `recipes/`; a difference of one server
  belongs in `dimensions/<n>/` of that server, never in the base.
- Code, comments, docs and commit messages in English. Tabs for indentation.
- No commits, all commits are done by a real person
- If you modify a method that can be tested with unit tests, but doesn't have any: write unit tests
- Keep tool output small (grep/head/tail, Read with offset/limit): Bash results are what
  fills an agent's context.
