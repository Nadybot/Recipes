<?php declare(strict_types=1);

/**
 * Lay out recipe files with Nadybot\Recipes\Format\CompactJson
 *
 * php format.php [--check] [file.json ...]
 *
 * Without files, all recipe files of the repository are laid out: the base
 * (recipes/, item_sources.json) and the deviations of every server
 * (dimensions/).
 * With --check, nothing is written: the files that are not laid out are listed
 * and the exit code is 1 if there are any.
 */

use Nadybot\Recipes\Format\CompactJson;
use Nadybot\Tests\Recipes\RecipeFiles;

$root = dirname(__DIR__);
require "{$root}/src/bootstrap.php";

$args = array_slice($argv, 1);
$check = in_array('--check', $args, true);
$files = array_values(array_filter($args, static fn (string $arg): bool => $arg !== '--check'));
if (!count($files)) {
	$files = RecipeFiles::all();
}

$changed = 0;
$failed = 0;
foreach ($files as $file) {
	$json = file_get_contents($file);
	if ($json === false) {
		fwrite(\STDERR, "{$file}: cannot be read\n");
		$failed++;
		continue;
	}
	try {
		$laidOut = CompactJson::format($json);
	} catch (JsonException $e) {
		fwrite(\STDERR, "{$file}: {$e->getMessage()}\n");
		$failed++;
		continue;
	}
	if ($laidOut === $json) {
		continue;
	}
	$changed++;
	if ($check) {
		echo "{$file}\n";
	} elseif (file_put_contents($file, $laidOut) === false) {
		fwrite(\STDERR, "{$file}: cannot be written\n");
		$failed++;
	}
}
if (!$check) {
	echo "{$changed} of " . count($files) . " files laid out\n";
}
exit(($failed || ($check && $changed)) ? 1 : 0);
