# Recipe format

A recipe says what happens in each step of a tradeskill process, and nothing about how it
looks: the bot renders it for each output (game, Discord, web UI) when it shows it. Recipes
are JSON files, one per recipe. Where to get an item is kept apart from the recipes, in the
item sources file (see the end of this document), so every recipe that uses an item shares it.

- Schema for editors: [`recipe.schema.json`](../recipe.schema.json); add
  `"$schema": "<relative path>/recipe.schema.json"` to a file to get completion and checks.
- The parser is `Format\RecipeParser` (`src/Format/`); it checks more than the schema can
  (see "Checks"), and its messages name the place of the error, e.g.
  `steps[1].ways[0].source: consumed is missing`. `php bin/build.php` runs it on every file.
- A consumer of the data, like the bot, checks the items of a recipe against its item
  database when it imports it; it only warns, the recipe is still there.
- Unknown fields are errors here, so a typo (`"consumd"`) cannot go unnoticed in the data.
  A consumer of the export ignores fields it does not know and goes on: fields with a
  meaning a consumer can leave out, like "Bumping", are added without the export's
  `format` changing, and a consumer that does not know them shows the recipes without
  what they say, never wrongly. `format` is raised only when the format changes so that
  a consumer would read it wrong.

## Overview

```json
{
	"name": "Perfected Diamondine Kick Pistol",
	"author": "Illork",
	"items": {
		"pistol":      {"lowId": 165168, "highId": 165168, "ql": 200},
		"iapu":        {"lowId": 257959, "highId": 257959, "ql": 250},
		"screwdriver": {"lowId": 150922, "highId": 150922, "ql": 10},
		"lowrecoil":   {"lowId": 257109, "highId": 257109, "ql": 300},
		"perfected":   {"lowId": 301901, "highId": 301901, "ql": 300}
	},
	"steps": [
		{
			"result": {"item": "lowrecoil"},
			"ways": [{
				"source": {"item": "iapu", "consumed": true},
				"target": {"item": "pistol", "consumed": true}
			}]
		},
		{
			"result": {"item": "perfected"},
			"ways": [{
				"source": {"item": "screwdriver", "consumed": false},
				"target": {"item": "lowrecoil", "consumed": true},
				"skills": [
					{"skillId": 158, "value": 2250},
					{"skillId": 125, "value": 2175},
					{"skillId": 126, "value": 2100}
				]
			}]
		}
	]
}
```

There is no list of ingredients: what one needs is derived from the steps (see "What is
needed").

## Recipe

| Field | | |
|---|---|---|
| `name` | required | The name of the recipe, usually the final product |
| `items` | required | All items of the recipe by alias, see "Items" |
| `steps` | required | The steps in order, at least one, see "Steps" |
| `author` | optional | Who wrote the recipe; left out if unknown |
| `notes` | optional | AoXML, see "Notes" |
| `partOf` | optional | The ID of the meta recipe this recipe belongs to, see "Meta recipes" |
| `$schema` | optional | For editors, ignored by the bot |

## Meta recipes

A process that ends in one of several products is one recipe per product. A meta recipe
groups them: it has a name, but no steps, and every recipe that belongs to it names it in
`partOf`. A meta recipe can itself be part of another one, e.g. "Crepuscule
Armor" groups "Infantry Crepuscule Armor", which groups the six Infantry pieces.

```json
{"name": "Crepuscule Armor", "notes": "Very nice armor if you can get your hands on the ingredients."}
```

```json
{"name": "Infantry Crepuscule Armor", "partOf": 36}
```

| Field | | |
|---|---|---|
| `name` | required | The name of the group |
| `author` | optional | Who wrote the recipes |
| `notes` | optional | AoXML; what all parts share belongs here, not into every part |
| `partOf` | optional | The ID of the meta recipe this one belongs to |
| `items` | optional | The items the group is about, by alias like in a recipe, see "Items" |
| `$schema` | optional | For editors |

A file without `steps` is a meta recipe. The meta recipe does not list its parts: they are
found through their `partOf` and are shown sorted by name.

Its `items` are what one searches for: when another command already shows a process (e.g.
`ofabweapons` for the Ofab weapons), the meta recipe points to it in its notes and lists the
items, so a search or a dragged item finds it. The items are only there to be found and
are not shown. A meta recipe with `items` needs no parts; its items are not checked
against steps, there are none.

```json
{
	"name": "Improving Ofab Weapons",
	"notes": "See <cmd>ofabweapons</cmd> for the weapons and the bio-material each needs.",
	"items": {
		"bio-18":     {"lowId": 265321, "highId": 265322, "minQl": 1, "maxQl": 300},
		"shark-mk-1": {"lowId": 265068, "highId": 265068, "ql": 300}
	}
}
```

## Items

`items` maps an alias to an item. Steps only name aliases, so a recipe stays readable and
every item is defined once. An alias consists of letters, digits, `_` and `-`.

An item is its low ID, its high ID and a QL, or a QL range instead of the QL:

```json
"iapu":     {"lowId": 257959, "highId": 257959, "ql": 250},
"fragment": {"lowId": 136624, "highId": 136625, "minQl": 1, "maxQl": 200}
```

| Field | | |
|---|---|---|
| `lowId`, `highId` | required | The item's IDs; the same number twice if the item has only one |
| `ql` | either this | The one QL that is meant |
| `minQl`, `maxQl` | or both of these | The range of QLs that work |

There is no default: an item without `ql` and without `minQl`/`maxQl` is an error.
Every item has to be used by at least one step.

Many items are several items of the item database, one per QL range, grouped as a family:
the Inamorata Pistol, for instance, is 212213/212214 in QL 100-199, 212215/212216 in
QL 200-299 and 212217 in QL 300. An item names one of them, and its QL range may span the
whole family:

```json
"pistol": {"lowId": 212213, "highId": 212214, "minQl": 100, "maxQl": 300}
```

Among the ingredients and as the final result, the bot then shows the item with a link to
the lowest and highest QL of each part, `Inamorata Pistol (QL 100+) [100] [199] [200]
[299] [300]`; inside a step it links only the lowest QL, `Inamorata Pistol (QL 100+)`.
For one QL it links the part that QL falls into, with that part's name. The range has to
be covered by the family without a gap.

### Objects and NPCs

Some combines use an item on something that is not in the inventory: a planted Control
Tower, an altar, an NPC or a mob. These have no item IDs. They are entries of `items`
too, told apart by their key:

```json
"tower":    {"object": "Control Tower", "minQl": 100},
"defender": {"npc": "Defender of the Three", "minLevel": 50, "location": "Temple of the Three Winds"},
"monitor":  {"object": "Chimera Monitor", "location": {"pfId": 4005, "x": 1328, "y": 583}}
```

| Kind | Key | Optional |
|---|---|---|
| Object | `object`: its name | `minQl`, `maxQl`, `location`, `notes` |
| NPC or mob | `npc`: its name | `minLevel`, `maxLevel`, `location`, `notes` |

- `location` is where it is: free text (e.g. a dungeon, which has no playfield ID), or
  `{"pfId": …}` with the playfield ID of the game (the values of
  `Nadybot\Core\Types\Playfield`) and optionally both `x` and `y`. Something one places
  oneself, like a tower, has no location.
- `notes` are AoXML, e.g. how to get there or when it spawns. Items have no `notes`: where
  to get an item is in the item sources file, and what matters in a recipe goes into the
  notes of its step or way.
- Fields of another kind are errors: `minLevel` on an object, `minQl` on an NPC, `lowId`
  on either, `name` anywhere.
- An object has a QL, so QL rules may refer to it (`minQl: {"factor": …, "of": …}`,
  `result.ql.sameAs`, a skill's `factor`); an NPC has none, so they may not. Objects and
  NPCs cannot be the result of a step.
- They are no ingredients one brings along: the bot lists those every way needs under
  "You also need", the others with the alternatives of their step. They are not in the
  item index, but a word search finds them by their names (table `recipe_terms`).
- `consumed` stays required: an NPC may keep what it is given.

## Steps

A step combines a source with a target and gives a result. Often there is more than one way
to get to the same result, e.g. with another tool or another ingredient, each with its own
skills: these are the step's `ways`. All ways of a step give the same result.

```json
{
	"result": {"item": "stabilized", "ql": {"sameAs": "target"}},
	"ways": [
		{
			"source": {"item": "fragment", "consumed": true},
			"target": {"item": "activated", "consumed": true}
		},
		{
			"source": {"item": "chip", "consumed": true},
			"target": {"item": "activated", "consumed": true}
		}
	]
}
```

| Field | | |
|---|---|---|
| `result` | this, or `results` | `{"item": alias}`, optionally with `"ql": {"sameAs": "source"\|"target"\|"use"}`: the result has the QL of that item, and that `ql` can also say a "Bumping"; or `{"text": AoXML}` for a result that is no one defined item, see "Text results" |
| `results` | or this | A list of at least two results, if one run of the step gives several items |
| `ways` | required | The alternatives, at least one |
| `notes` | optional | AoXML |
| `times` | optional | How often the combine is done, one after another (2 or more); one new repeated item each time, the other item and the result stay one item |
| `repeats` | optional, only with `times` | `source` (the default) or `target`: the item that is used `times` times |

```json
{"result": {"item": "excellent"}, "times": 9, "ways": [{
	"source": {"item": "tanned", "consumed": true},
	"target": {"item": "simple", "consumed": true}
}]}
```

Source and target are always as the game has them; when the repeated item is the target,
`repeats` says so instead of swapping them:

```json
{"result": {"item": "maximum"}, "times": 9, "repeats": "target", "ways": [{
	"source": {"item": "armor", "consumed": true},
	"target": {"item": "nanobots", "consumed": true}
}]}
```

A step can only use base items and the results of earlier steps; each result comes from
exactly one step.

A step that gives several items lists them in `results`; each has its own `ql`. One run of
the step gives one of each, so it is done as often as the most used of them requires:

```json
{
	"results": [{"item": "soul"}, {"item": "grey-cloak"}],
	"ways": [{"use": {"item": "explosion", "consumed": true}}]
}
```

### Text results

Some steps give no defined item: right-clicking a Sanctified and Cleaned Human Head gives a
random Brain, Eye or Ear implant. Such a result is a text instead of an item, AoXML like
`notes`; it can have a `ql` like an item result:

```json
{
	"result": {"text": "a random Brain, Eye or Ear implant", "ql": {"sameAs": "use"}},
	"ways": [{"use": {"item": "sanctified-head", "consumed": true}}]
}
```

A text result is the single `result` of its step, never one of `results`, and no later step
can use it. The bot shows it as "Use (right-click) Sanctified and Cleaned Human Head = a
random Brain, Eye or Ear implant". When the recipe is shown for a QL, that is the QL of the
text result, and its `sameAs` passes it on like an item result's; the QLs the item it is the
same as exists in limit the QLs one can ask for.

### Bumping

Some combines give a result whose QL can be higher than the QL its ingredients give: the
result's QL bumps. How far depends on a skill, and the game caps it: an implant clusters'
bump is one QL per 100 (`faded`), 200 (`bright`) or 300 (`shiny`) Nanoprogramming above
what the combine itself needs, and an implant of QL 50-99 bumps by at most one, of QL
100-149 by at most two, and so on. The format says which skill bumps, when the bump
starts, how fast it climbs, and how high it gets per QL of the result:

```json
"result": { "item": "implant", "ql": { "sameAs": "source", "bump": {
	"skillId": 147,
	"threshold": {"factor": 1.0, "of": "source"},
	"every": 100,
	"addQl": 1,
	"maxBump": [
		{ "minQl": 1, "maxQl": 49, "value": 0 },
		{ "minQl": 50, "maxQl": 99, "value": 1 },
		{ "minQl": 100, "maxQl": 149, "value": 2 },
		{ "minQl": 150, "maxQl": 199, "value": 3 },
		{ "minQl": 201, "maxQl": 249, "value": 4 },
		{ "minQl": 250, "maxQl": 299, "value": 5 }
	]
} } }
```

| Field | | |
|---|---|---|
| `skillId` | required | The skill the bump depends on, a skill ID that `Skill` knows as in "Skills" |
| `threshold` | optional | A whole number, or `factor` and `of` as in "Skills": the bump starts above this value of `skillId`; left out, it starts at what the combine itself needs of the skill |
| `every`, `addQl` | optional, together | Every `every` points of the skill above the threshold are `addQl` QL, rounded down; left out, how fast the bump climbs is unknown |
| `maxBump` | optional | The cap: QL ranges `{minQl, maxQl, value}` over the base QL — the QL of the item behind `sameAs`, before the bump — of which a bump stays at or below `value`; a QL outside the ranges has no cap given |

The bump of the example is, with the skill value `skill`, the value it starts above
`start` and the base QL `base`:

```text
bump = min(floor(max(0, skill - start) / every) × addQl, cap of maxBump at base)
```

The game gives the reachable QLs of a combine itself (its tradeskill window shows the
lowest and highest the current skills make and a slider between them), so a recipe's bump
says what is reachable, not what one gets. Bumping never takes the result out of the QL
range its item of "Items" covers: the item's IDs stay, its lowId and highId change only
with the QL ranges the family covers.

A bump says the same for every way of its step, and its `threshold` may take the QL of a
side the ways have: an item used on its own of `use`, a combine of `source` or `target`.

### Ways

| Field | | |
|---|---|---|
| `source` | required, or `use` | The item that is used, see "Uses" |
| `target` | required, or `use` | The item it is used on |
| `use` | instead of `source` and `target` | An item that is used on its own (right-click) |
| `skills` | optional | The skills needed, see "Skills" |
| `notes` | optional | AoXML |

An alternative ingredient ("a Notum Fragment or a Notum Chip") is a way of its own.

Some steps use one item on its own: one right-clicks it, and it unpacks or turns into
another item. Such a way has `use` instead of `source` and `target`:

```json
{
	"result": {"item": "deck"},
	"ways": [{"use": {"item": "sealed", "consumed": true}}]
}
```

`use` is a use like `source`, but its `minQl` and `maxQl` can only be absolute, as there is
no other item. In such a step `result.ql.sameAs` and a skill's `of` are `"use"`. Only items
can be used on their own, not objects or NPCs, and the step cannot be repeated with `times`.
A step whose ways both combine and use items cannot take the QL of one of them. The bot
shows it as "Use (right-click) Sealed Profession Nanodeck = Shade Nanodeck".

### Uses

`source` and `target` name the item and say whether the combine uses it up:

```json
"source": {"item": "screwdriver", "consumed": false}
```

| Field | | |
|---|---|---|
| `item` | required | An alias from `items` |
| `consumed` | required | `true` if the item is gone after the combine, `false` if it is kept (a tool) |
| `ql` | optional | `"any"`: any QL of the item works, so its lowest is enough; not with `minQl` or `maxQl` |
| `minQl` | optional | The lowest QL that works |
| `maxQl` | optional | The highest QL that works |

`consumed` has no default, so it cannot be forgotten.

`minQl` and `maxQl` are either an absolute QL, or a factor of the QL of the other item of the
combine:

```json
"source": {"item": "serum", "consumed": true, "minQl": {"factor": 0.6, "of": "target"}}
```

The serum has to be at least 0.6 × the QL of the target. A rule of the source refers to the
target and the other way round.

A use of an item with a QL range needs a QL: a `minQl` or `maxQl`, `"ql": "any"`, or one
that follows from the chain (see the bot's `RECIPE_MODULE/docs/RecipeData.md`); without one, the QL counts as unknown. Items
whose low and high ID are the same exist in one QL only and need none.

`"ql": "any"` says that the QL of the item does not matter for the combine, e.g. a Bio
Analyzing Computer of any QL makes a Mechanical Analyzer of QL 40:

```json
"target": {"item": "computer", "consumed": true, "ql": "any"}
```

Only the item's QL range in `items` limits it. An absolute `minQl` is no such statement: it
is the lowest QL that works, while a higher result may need a higher QL. A side whose QL a
result takes (`sameAs`) cannot be `"any"`, as its QL matters for the result.

### Skills

Each skill is given by its skill ID of the game (the values of `Nadybot\Core\Types\Skill`,
e.g. 125 Mechanical Engineering, 126 Electrical Engineering, 158 Weapon Smithing,
161 Computer Literacy), with a fixed value or as a factor of the QL of the source or target:

```json
"skills": [
	{"skillId": 125, "factor": 4.5, "of": "target"},
	{"skillId": 161, "value": 1250}
]
```

| Field | | |
|---|---|---|
| `skillId` | required | A skill ID that `Skill` knows |
| `value` | either this | The skill value needed |
| `factor`, `of` | or both of these | The value is `factor` × the QL of `of` (`source` or `target`, `use` for an item used on its own) |

A skill with neither `value` nor `factor` is needed, but it is unknown how much:
`{"skillId": 160}`.

No `skills` field means the skills are unknown; `"skills": []` means no skill is needed.

## Notes

`notes` on the recipe, a step or a way are AoXML (see the AOMarkup library's
`docs/AoXML.md`), so they can link items and commands:

```json
"notes": "Check the QL with a <item id=\"87814\" ql=\"100\">Hacker Tool</item>, see <cmd>recipe 51</cmd>."
```

Notes have to parse without a single warning.

## What is needed

The bot derives the ingredients (`Format\NeededItems`):

- An item is needed if a step uses it as source or target and no step has it as its result.
- An item that every way of a step uses is required; an item that only some ways use is an
  alternative of that step.
- A step is done once, or as often as later steps use up its result: a result that two
  steps consume is made twice, a result that a step with `times: 9` repeats is made nine
  times, and the amounts multiply down the chain.
- The amount of a needed item is the number of times a step that consumes it is done
  (with `times` for the repeated item); an item that no use consumes (a tool) is needed once,
  however many steps use it.

## Checks

On top of the schema, the parser checks:

- every alias that a step names is in `items`, and every item is used,
- an item, object or NPC has only the fields of its kind, a `pfId` is known to
  `Playfield`, and `x` and `y` come together,
- results are items or texts, and no QL rule or `sameAs` refers to an NPC,
- a text result is the single result of its step,
- a result comes from one step only and is not used by that step or an earlier one,
- `minQl` ≤ `maxQl` where both are absolute,
- no `sameAs` refers to a side of `"ql": "any"`, and an NPC has no `ql`,
- a QL rule of a use refers to the other item of the combine,
- the skill IDs are known,
- a bump's `threshold` refers to a side that has a QL, its `every` and `addQl` come
  together and are a whole number of 1 or more, and its `maxBump` ranges are sorted and
  do not overlap,
- the notes are valid AoXML,
- `times` is a whole number of 2 or more, `repeats` only goes with `times`, `partOf` a recipe ID.

When an export is built, and again when the bot imports it, it is checked that every
`partOf` names a meta recipe, that meta recipes have parts or items and that no recipe is
part of itself; a problem stops the build.

The bot checks against the item database that the low ID exists, the high ID belongs to
it, and the QLs are within the item's QL range, or within its family's (see "Items"); it
skips objects and NPCs. It only warns: an item it does not know is stored and shown as "Item
not in game!".

## Servers whose recipes differ

The files in `recipes/` and `item_sources.json` are the base: what applies on the servers
that have no deviations of their own. A server (a dimension of the bot) whose recipes differ
has a directory of its own, named after its dimension number:

```text
dimensions/<n>/recipes/<id>.json   replaces the recipe <id> of the base, or adds one that
                                   only exists there (its ID has to be new)
dimensions/<n>/item_sources.json  the entries that replace those of the base (same low ID)
                                  or add items (same layout as item_sources.json)
dimensions/<n>/hidden.json         a JSON list of the IDs of the base's recipes that do not
                                   exist there: `[112, 1133]`
```

- The deviations are read like the base: the same format, the same layout, the same checks.
- What applies on all servers belongs in the base. A deviation is a whole recipe, not a
  patch: copy the recipe, change it, lay it out.
- `hidden.json` can only hide recipes the base has, and a hidden recipe cannot be replaced.
- A build fails when a recipe is part of one that is not in the export, when a note links to
  one (`<cmd>recipe N</cmd>`) that is not in the export, or when hiding the parts leaves a
  meta recipe without parts.

## The export

`php bin/build.php` makes one complete export per server in `dist/`:
`rk<n>-recipes.json`, its `rk<n>-recipes.json.version` and a `SHA256SUMS`. The servers of
`RecipeExport::BASE_DIMENSIONS` (`src/RecipeExport.php`, currently 4, 5, 6 and 7) get the
base as it is; a server with a directory in `dimensions/` gets the base with its deviations
instead, so a server leaves the base list by getting its own directory. A consumer imports the export of its server (for the bot, see
its `RECIPE_MODULE/docs/RecipeData.md`). The export is one JSON document:

```json
{
	"format": 1,
	"version": "2026.12.22.1",
	"recipes": {"779": { …the recipe file… }, …},
	"item_sources": [ …the entries of item_sources.json… ]
}
```

- `format` is the version of the recipe format the export is written in. A consumer refuses
  an export with a format it does not know, and keeps its data then, so a format that is too
  new for an old consumer leaves its recipes in place until it is updated. `format` changes
  only when the format itself does: fields it does not know a consumer ignores (see
  "Unknown fields", at the beginning), so an added optional field keeps `format` as it is.
- `version` names the data: the time of the commit it was built from in UTC
  (`YYYYMMDDHHMMSS`), the short hash of that commit, and `-dirty` for a local build with
  changes, e.g. `20261222143721-f32b071`. It is easy to put two of them in order, but a
  consumer does not have to: it compares versions, and any difference means a new import.
- `recipes` are the recipes by ID; the ID is the file's number. `item_sources` are the
  entries of `item_sources.json`.

An export is complete, so a consumer needs no deletion list: a recipe that is not in it does
not exist on that server.

The GitHub Pages of the repository rebuild on every push to `main`, at
<https://nadybot.github.io/Recipes/>: the exports, `index.html` of them, this document
rendered as `RecipeFormat.html`, and the two schema files for editors. The exports are what
the bots' default `recipe_data_url` points to, `…/rk{dimension}-recipes.json`.

## Item sources

Where to get an item is kept in one file for all recipes, by item:
`item_sources.json` in the module. Whether an item can be made is not entered: it follows
from the recipes that have it as a result.

Schema: [`item_sources.schema.json`](../item_sources.schema.json).

```json
[
	{
		"item": {"lowId": 244691, "highId": 244691},
		"sources": [
			{"type": "quest", "name": "Guarding the Source"},
			{"type": "drop", "mob": "The Beast", "location": "Pandemonium"}
		]
	},
	{
		"item": {"lowId": 150922, "highId": 150922},
		"sources": [
			{"type": "shop", "name": "Basic Tradeskill Store", "minQl": 1, "maxQl": 200}
		]
	}
]
```

Each source has a `type`, optionally `minQl` and `maxQl` (the QLs one gets there), and
fields by type:

| `type` | required | optional | shown as |
|---|---|---|---|
| `shop` | `name` (the shop) | `location`, `notes` | sold in *name* |
| `vendor` | `npc` (who sells it) | `location`, `notes` | sold by *npc* |
| `drop` | `mob` | `location`, `notes` | drops from *mob* |
| `quest` | `name` (the quest) | `location`, `notes` | *name* quest |
| `dungeon` | `name` (the dungeon) | `location`, `notes` | found in *name* |
| `location` | `name` (the place), `location` | `notes` | found at *name* |
| `other` | `text` (AoXML) | | the text |

The shops of Rubi-Ka are named after their terminal: "RK Store" when the terminal is not
known, "RK Store - Tradeskill", "RK Store - Tech", "RK Store - Accessories" or with the
section of the terminal ("RK Store - Tradeskill/Engineering") when it is.

A `location` is a place in the open where one picks the item up, like a field of rocks:
`name` is what the link says, usually the short name of the zone ("DAV"), and `location`
is where the place is, with coordinates for a waypoint. It has no `minQl` or `maxQl`.

`location` is the same as for objects and NPCs: free text, or `{"pfId": …}` with optional
`x` and `y`. `notes` are AoXML and are shown in parentheses after the source. An item is in
the file once.

The bot loads the file when it connects and after an item import into the shared table
`recipe_item_sources` (one row per item, the entry as JSON). A file that does not follow
the format is logged as an error and the table is kept; items that are not in the item
database, and QLs the item does not have, are logged as a warning.

A recipe shows the sources after each ingredient: "1× Star of Equanimity: Guarding the
Source quest, or drops from The Beast in Pandemonium". After them come the other recipes
that make the item, i.e. have it as what they make (not as an intermediate), each as a link
"recipe" to it in brackets: "1× Mass Relocating Robot (Shape Soft Armor) [recipe]". The
alternative ingredients of a step are one entry, each alternative on a line of its own that
starts with a strong "or"; their sources go in parentheses, so their "or" is not mistaken
for the one between the alternatives.
