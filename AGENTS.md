# Recipes – notes for coding agents

The recipe data of Nadybot, in the format of `docs/RecipeFormat.md`. The bot it belongs to
is checked out next to this repository (`../Nadybot`, or `NADYBOT_DIR`); its parser checks
the files here.

- Recipe files are laid out by a tool, never by hand or another formatter: see the
  `recipe-json` skill (`.agents/skills/recipe-json/`).
- After a change run `php format.php --check`, the tests
  (`../Nadybot/vendor/bin/phpunit -c phpunit.xml`) and `php build.php`.
- A recipe that applies everywhere belongs in `recipes/`; a difference of one server
  belongs in `dimensions/<n>/` of that server, never in the base.
- Code, comments, docs and commit messages in English. Tabs for indentation.
