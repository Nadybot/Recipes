# Servers whose recipes differ

This directory holds the deviations of the servers: one directory per server, named after
its dimension number, e.g. `7/` for the private server Lost Eden. There is none yet: what
is in `recipes/` and `item_sources.json` applies on every server, so the export of Lost
Eden is the base as it is (see `RecipeExport::BASE_DIMENSIONS`).

What a server directory holds, and how a build uses it, is in
[`docs/RecipeFormat.md`](../docs/RecipeFormat.md), section "Servers whose recipes differ":

- `recipes/<id>.json` replaces the recipe of the base, or adds one that only exists there
- `item_sources.json` replaces the entries of the base (same item) or adds items
- `hidden.json` lists the recipes of the base that do not exist on this server

A server gets its own export (`rk<n>-recipes.json`) as soon as its directory exists.
