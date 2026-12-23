<?php declare(strict_types=1);

/**
 * Build one complete export of the recipes per server
 *
 * php build.php [--out <dir>] [--version <version>] [--dimension <n> ...]
 *
 * Without --dimension, every server of the repository is built (see
 * RecipeExport::dimensions()). Each server gets rk<n>-recipes.json and its
 * rk<n>-recipes.json.version in the output directory (dist/), plus one
 * SHA256SUMS over all of them, in the format of sha256sum(1).
 *
 * For the GitHub Pages of the repository, it also writes index.html (the index
 * of the exports, for https://nadybot.github.io/Recipes/), RecipeFormat.html
 * (docs/RecipeFormat.md, rendered) and the two schema files the format names,
 * none of them in the sums file.
 *
 * The version is the one given, or from the commit a GitHub Actions run and
 * local builds are at: the commit time in UTC (YYYYMMDDHHMMSS), the short
 * hash, and "-dirty" when the repository has changes. A timestamp stands in
 * when there is no commit yet.
 */

use Nadybot\Recipes\{ExportException, RecipeExport, RecipePages};

require dirname(__DIR__) . '/src/bootstrap.php';

/**
 * The version the exports get when none is given
 *
 * @param array<string, string|list<string>|false> $options What getopt() read
 */
function version(string $root, array $options): string {
	$given = $options['version'] ?? null;
	if (is_string($given) && $given !== '') {
		return $given;
	}
	$git = static fn (string $arguments): string => (string)shell_exec('git -C ' . escapeshellarg($root) . " {$arguments} 2>/dev/null");
	$head = trim($git('rev-parse HEAD'));
	if (preg_match('/^[0-9a-f]{40}$/', $head) !== 1) {
		return 'local-' . date('Y.m.d-H.i.s');
	}
	// The commit time, so two exports are easy to put in order, and the short
	// hash, so two commits of the same second do not share a version
	$time = date_create('@' . trim($git('show -s --format=%ct HEAD')))->setTimezone(new DateTimeZone('UTC'))->format('YmdHis');
	$short = substr($head, 0, 7);
	if (trim($git('status --porcelain')) !== '') {
		return "{$time}-{$short}-dirty";
	}
	return "{$time}-{$short}";
}

/**
 * The servers to build: those given, else every server of the repository
 *
 * @param array<string, string|list<string>|false> $options What getopt() read
 *
 * @return list<int>
 */
function selected(RecipeExport $export, array $options): array {
	$given = $options['dimension'] ?? [];
	$dimensions = array_map(intval(...), is_array($given) ? $given : [$given]);
	if (!count($dimensions)) {
		$dimensions = $export->dimensions();
	}
	$dimensions = array_values(array_unique($dimensions));
	sort($dimensions);
	return $dimensions;
}

$options = getopt('', ['out:', 'version:', 'dimension:']);
$out = rtrim(is_string($options['out'] ?? null) ? $options['out'] : dirname(__DIR__) . '/dist', '/');
$version = version(dirname(__DIR__), $options);
$export = new RecipeExport(dirname(__DIR__));

try {
	$exports = [];
	foreach (selected($export, $options) as $dimension) {
		$exports["rk{$dimension}-recipes.json"] = $export->json($dimension, $version);
	}
	$pages = (new RecipePages(dirname(__DIR__)))->pages($version, $exports);
} catch (ExportException $e) {
	fwrite(\STDERR, "The export cannot be built: {$e->getMessage()}\n");
	exit(1);
}

if (!is_dir($out) && !@mkdir($out, 0o755, true)) {
	fwrite(\STDERR, "{$out} cannot be created.\n");
	exit(1);
}
foreach ([...glob("{$out}/rk*-recipes.json") ?: [], ...glob("{$out}/rk*-recipes.json.version") ?: []] as $old) {
	unlink($old);
}

$sums = '';
foreach ($exports as $file => $json) {
	foreach ([$file => $json, "{$file}.version" => "{$version}\n"] as $name => $contents) {
		if (file_put_contents("{$out}/{$name}", $contents) === false) {
			fwrite(\STDERR, "{$out}/{$name} cannot be written.\n");
			exit(1);
		}
		$sums .= hash('sha256', $contents) . "  {$name}\n";
	}
}
if (file_put_contents("{$out}/SHA256SUMS", $sums) === false) {
	fwrite(\STDERR, "{$out}/SHA256SUMS cannot be written.\n");
	exit(1);
}
foreach ($pages as $file => $contents) {
	if (file_put_contents("{$out}/{$file}", $contents) === false) {
		fwrite(\STDERR, "{$out}/{$file} cannot be written.\n");
		exit(1);
	}
}

foreach ($exports as $file => $json) {
	fwrite(\STDOUT, "{$file}: " . number_format(strlen($json)) . " bytes\n");
}
foreach (array_keys($pages) as $file) {
	fwrite(\STDOUT, "{$file}\n");
}
fwrite(\STDOUT, "Version {$version}, written to {$out}\n");
