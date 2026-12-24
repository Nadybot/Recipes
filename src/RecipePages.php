<?php declare(strict_types=1);

namespace Nadybot\Recipes;

use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * The files of the GitHub Pages of the repository, next to the exports
 *
 * An index of what the site holds, the format document rendered as HTML,
 * and the schema files the document links to.
 */
final class RecipePages {
	public function __construct(
		private string $root,
	) {
	}

	/**
	 * The pages by file name, to be written next to the exports
	 *
	 * @param array<string,string> $exports The exports by file name and JSON
	 *
	 * @return array<string,string>
	 *
	 * @throws ExportException if a page cannot be made
	 */
	public function pages(string $version, array $exports): array {
		$format = is_file("{$this->root}/docs/RecipeFormat.md")
			? @file_get_contents("{$this->root}/docs/RecipeFormat.md")
			: false;
		if ($format === false || trim($format) === '') {
			throw new ExportException('docs/RecipeFormat.md is missing or empty, the pages cannot be built.');
		}
		$pages = [
			'index.html' => $this->index($version, $exports),
			'RecipeFormat.html' => $this->page('The recipe format', $this->markdown($format)),
		];
		foreach (['recipe.schema.json', 'item_sources.schema.json'] as $schema) {
			$schemaJson = is_file("{$this->root}/{$schema}") ? @file_get_contents("{$this->root}/{$schema}") : false;
			if ($schemaJson === false) {
				throw new ExportException("{$schema} is missing, the pages cannot be built.");
			}
			$pages[$schema] = $schemaJson;
		}
		return $pages;
	}

	/**
	 * @param array<string,string> $exports The exports by file name and JSON
	 */
	private function index(string $version, array $exports): string {
		$rows = [];
		foreach ($exports as $file => $json) {
			$dimension = (preg_match('/^rk(\d+)-recipes\.json$/', $file, $matches) === 1) ? $matches[1] : '';
			$size = number_format(strlen($json) / 1_000_000, 1) . ' MB';
			$rows []= "<tr><td>D{$dimension}</td>"
				. "<td><a href=\"{$file}\">{$file}</a></td><td>{$size}</td>"
				. "<td><code>{$file}.version</code></td></tr>\n";
		}
		$table = "<table>\n<tr><th>Server</th><th>Export</th><th>Size</th><th>Its version file</th></tr>\n"
			. implode('', $rows) . "</table>";
		$body = "<h2>The exports</h2>\n<p>One complete export of the recipes per server, "
			. "in <a href=\"RecipeFormat.html\">the recipe format</a>, at version "
			. '<code>' . htmlspecialchars($version) . '</code>:</p>' . $table
			. "\n<p>The bots read their server's export by its file name, and "
			. "<a href=\"SHA256SUMS\">SHA256SUMS</a> checks an export and its version file.</p>";
		return $this->page('Nadybot Recipes', $body);
	}

	/**
	 * The format document rendered for the pages
	 *
	 * The document links its schema files one level up, from docs/ to the
	 * repository root. The pages sit next to the schemas, not one level up,
	 * so their links lose the ../ before rendering.
	 */
	private function markdown(string $markdown): string {
		$markdown = str_replace(
			['../recipe.schema.json', '../item_sources.schema.json'],
			['recipe.schema.json', 'item_sources.schema.json'],
			$markdown,
		);
		return (string)(new GithubFlavoredMarkdownConverter())->convertToHtml($markdown);
	}

	private function page(string $title, string $body): string {
		return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title}</title>
<style>
body { font-family: sans-serif; line-height: 1.5; margin: 0 auto; max-width: 60rem; padding: 0 1rem 2rem; color: #1f2430; background: #fff; }
h1, h2 { margin-top: 2rem; }
code, pre { font-family: monospace; font-size: 0.9rem; background: #f3f4f6; }
pre { overflow-x: auto; padding: 0.75rem; }
code { padding: 0.1rem 0.3rem; }
pre > code { padding: 0; background: none; }
table { border-collapse: collapse; margin: 1rem 0; }
th, td { border: 1px solid #d7d9de; padding: 0.3rem 0.6rem; text-align: left; }
@media (prefers-color-scheme: dark) {
body { color: #e6e8ee; background: #17181c; }
code, pre { background: #24262c; }
th, td { border-color: #3c3f47; }
}
</style>
</head>
<body>
{$body}
</body>
</html>

HTML;
	}
}
