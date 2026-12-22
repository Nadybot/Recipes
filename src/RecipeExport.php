<?php declare(strict_types=1);

namespace Nadybot\Recipes;

use function Safe\{json_decode, json_encode};

use JsonException;
use Nadybot\Recipes\Json\{JsonElementSplitter, SplitException};
use Nadybot\Recipes\Format\{InvalidRecipeException, MetaRecipeDefinition, RecipeDefinition, RecipeParser};
use stdClass;

/**
 * One complete export of the recipes and item sources of a server
 *
 * The export holds the base with the deviations of the server
 * (dimensions/<dimension>/), and only what applies there. The raw JSON of
 * every file is kept as it is, so the files can be taken from an export again.
 *
 * @phpstan-type RecipeFile array{string,string} Where a recipe comes from, and its raw JSON
 * @phpstan-type RecipeFiles array<int,RecipeFile> The recipes of an export, by recipe ID
 * @phpstan-type Sources array<int,string> The raw JSON of the item source entries, by low ID
 */
final class RecipeExport {
	/** The format of the export, raised when the bot has to be changed to read it */
	public const int FORMAT = 1;

	/**
	 * The servers that get the base as it is
	 *
	 * Lost Eden has the same recipes as the others for now. When it diverges,
	 * its directory dimensions/7/ replaces this entry: a server that has a
	 * directory gets the base with its deviations instead.
	 */
	public const array BASE_DIMENSIONS = [4, 5, 6, 7];

	private const int JSON_FLAGS = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

	/** How a recipe is linked to in notes */
	private const string RECIPE_LINK = '/<cmd>recipe (\d+)<\/cmd>/';

	private const string RECIPE_FILE = '/^(\d+)\.json$/';

	public function __construct(
		private string $root,
	) {
	}

	/**
	 * The servers an export is built for, ascending: the servers of the base, and
	 * every directory in dimensions/
	 *
	 * @return list<int>
	 * @throws ExportException if dimensions/ holds what is no server
	 */
	public function dimensions(): array {
		$dimensions = self::BASE_DIMENSIONS;
		$dir = "{$this->root}/dimensions";
		if (is_dir($dir)) {
			foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $name) {
				if (!is_dir("{$dir}/{$name}")) {
					// A file, like a README: not a server
					continue;
				}
				$number = filter_var($name, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($number === false) {
					throw new ExportException("dimensions/{$name} is no server: the name has to be its dimension number.");
				}
				$dimensions[] = $number;
			}
		}
		$dimensions = array_values(array_unique($dimensions));
		sort($dimensions);
		return $dimensions;
	}

	/**
	 * The export of a server as one JSON document
	 *
	 * @throws ExportException if a file breaks the rules, or a recipe points to one that is missing
	 */
	public function json(int $dimension, string $version): string {
		$recipes = [];
		foreach ($this->recipeFiles($dimension) as $id => [, $json]) {
			$recipes[] = json_encode((string)$id, self::JSON_FLAGS) . ':' . $json;
		}
		return '{"format":' . self::FORMAT
			. ',"version":' . json_encode($version, self::JSON_FLAGS)
			. ',"recipes":{' . implode(',', $recipes)
			. '},"item_sources":[' . implode(',', $this->sourceEntries($dimension))
			. ']}';
	}

	/**
	 * The recipes of a server, checked, by ID
	 *
	 * @return RecipeFiles
	 * @throws ExportException if a file breaks the rules, or a recipe points to one that is missing
	 */
	public function recipeFiles(int $dimension): array {
		$base = $this->readRecipes("{$this->root}/recipes", 'recipes');
		$files = $base;
		$dir = "{$this->root}/dimensions/{$dimension}";
		if (is_dir($dir)) {
			$label = "dimensions/{$dimension}";
			$hidden = $this->hidden($dir, $label);
			foreach ($this->readRecipes("{$dir}/recipes", "{$label}/recipes") as $id => $file) {
				if (isset($hidden[$id])) {
					throw new ExportException("{$label}/recipes/{$id}.json is a recipe that {$label}/hidden.json says does not exist.");
				}
				$files[$id] = $file;
			}
			foreach (array_keys($hidden) as $id) {
				if (!isset($base[$id])) {
					throw new ExportException("{$label}/hidden.json hides recipe {$id}, which the base does not have.");
				}
				unset($files[$id]);
			}
		}
		ksort($files, \SORT_NUMERIC);
		$this->check($files);
		return $files;
	}

	/**
	 * The item source entries of a server: those of the base, replaced or extended by the server's
	 *
	 * @return list<string> The raw JSON of each entry
	 * @throws ExportException if a file breaks the rules
	 */
	public function sourceEntries(int $dimension): array {
		$entries = $this->readSources("{$this->root}/item_sources.json", 'item_sources.json');
		$file = "{$this->root}/dimensions/{$dimension}/item_sources.json";
		if (is_file($file)) {
			foreach ($this->readSources($file, "dimensions/{$dimension}/item_sources.json") as $lowId => $json) {
				$entries[$lowId] = $json;
			}
		}
		return array_values($entries);
	}

	/** @return RecipeFiles */
	private function readRecipes(string $dir, string $label): array {
		if (!is_dir($dir)) {
			throw new ExportException("{$label}/ is missing.");
		}
		$files = [];
		foreach (glob("{$dir}/*.json") ?: [] as $path) {
			$name = basename($path);
			if (preg_match(self::RECIPE_FILE, $name, $args) !== 1) {
				throw new ExportException("{$label}/{$name} is no recipe: the name has to be the recipe's ID.");
			}
			$files[(int)$args[1]] = ["{$label}/{$name}", $this->read($path)];
		}
		return $files;
	}

	/** @return Sources */
	private function readSources(string $file, string $label): array {
		$json = $this->read($file);
		try {
			(new RecipeParser())->parseItemSources($json);
		} catch (InvalidRecipeException $e) {
			throw new ExportException("{$label}: {$e->getMessage()}", 0, $e);
		}
		$entries = [];
		$splitter = new JsonElementSplitter();
		try {
			foreach ($splitter->feed('{"item_sources":' . $json . '}') as [, , $raw]) {
				$lowId = json_decode($raw, false, 512, \JSON_THROW_ON_ERROR)->item->lowId ?? null;
				if (!is_int($lowId)) {
					throw new ExportException("{$label}: an entry has no item.");
				}
				if (isset($entries[$lowId])) {
					throw new ExportException("{$label}: the item {$lowId} is in the file twice.");
				}
				$entries[$lowId] = $raw;
			}
			$splitter->finish();
		} catch (SplitException|JsonException $e) {
			throw new ExportException("{$label} is not valid JSON.", 0, $e);
		}
		return $entries;
	}

	/** @return array<int,true> */
	private function hidden(string $dir, string $label): array {
		$file = "{$dir}/hidden.json";
		if (!is_file($file)) {
			return [];
		}
		try {
			$ids = json_decode($this->read($file), false, 512, \JSON_THROW_ON_ERROR);
		} catch (JsonException $e) {
			throw new ExportException("{$label}/hidden.json is not valid JSON.", 0, $e);
		}
		if (!is_array($ids) || !array_is_list($ids)) {
			throw new ExportException("{$label}/hidden.json has to be a list of recipe IDs.");
		}
		$hidden = [];
		foreach ($ids as $id) {
			if (!is_int($id) || $id < 1) {
				throw new ExportException("{$label}/hidden.json has to be a list of recipe IDs.");
			}
			$hidden[$id] = true;
		}
		return $hidden;
	}

	/**
	 * Check every recipe against the format, and that what it points to is in the export
	 *
	 * @param RecipeFiles $files
	 *
	 * @throws ExportException
	 */
	private function check(array $files): void {
		$ids = array_fill_keys(array_keys($files), true);
		$recipes = [];
		$parser = new RecipeParser();
		foreach ($files as $id => [$where, $json]) {
			try {
				$recipes[$id] = $parser->parse($json);
				$links = [];
				$this->recipeLinks(json_decode($json, false, 512, \JSON_THROW_ON_ERROR), $links);
			} catch (InvalidRecipeException|JsonException $e) {
				throw new ExportException("{$where} could not be read: {$e->getMessage()}", 0, $e);
			}
			foreach ($links as $link) {
				if (!isset($ids[$link])) {
					throw new ExportException("{$where} links to recipe {$link}, which is not in the export.");
				}
			}
		}
		$hasParts = [];
		foreach ($recipes as $id => $recipe) {
			$partOf = $recipe->partOf;
			if (!isset($partOf)) {
				continue;
			}
			if (!isset($ids[$partOf])) {
				throw new ExportException("{$files[$id][0]} is part of recipe {$partOf}, which is not in the export.");
			}
			if ($recipes[$partOf] instanceof RecipeDefinition) {
				throw new ExportException("{$files[$id][0]} is part of recipe {$partOf}, which is no meta recipe.");
			}
			$hasParts[$partOf] = true;
		}
		foreach ($recipes as $id => $recipe) {
			$seen = [$id => true];
			for ($up = $recipe->partOf; isset($up); $up = $recipes[$up]->partOf) {
				if (isset($seen[$up])) {
					throw new ExportException("{$files[$id][0]} is part of itself.");
				}
				$seen[$up] = true;
			}
		}
		foreach ($recipes as $id => $recipe) {
			if ($recipe instanceof MetaRecipeDefinition && !isset($hasParts[$id]) && !count($recipe->items)) {
				throw new ExportException("{$files[$id][0]} is a meta recipe without parts and without items.");
			}
		}
	}

	/** @param list<int> $links The IDs of the recipes linked to, appended */
	private function recipeLinks(mixed $node, array &$links): void {
		if ($node instanceof stdClass) {
			foreach (get_object_vars($node) as $key => $value) {
				if ($key === 'notes' && is_string($value)) {
					preg_match_all(self::RECIPE_LINK, $value, $matches);
					if (count($matches[1]) > 0) {
						array_push($links, ...array_map(intval(...), $matches[1]));
					}
				} else {
					$this->recipeLinks($value, $links);
				}
			}
		} elseif (is_array($node)) {
			foreach ($node as $value) {
				$this->recipeLinks($value, $links);
			}
		}
	}

	private function read(string $path): string {
		$contents = file_get_contents($path);
		if ($contents === false) {
			throw new ExportException("{$path} cannot be read.");
		}
		return $contents;
	}
}
