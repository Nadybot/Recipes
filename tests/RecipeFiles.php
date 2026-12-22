<?php declare(strict_types=1);

namespace Nadybot\Tests\Recipes;

/** The recipe files of the repository: the base and every server's deviations */
final class RecipeFiles {
	/** @return list<string> */
	public static function all(): array {
		$root = dirname(__DIR__);
		return [
			...glob("{$root}/recipes/*.json") ?: [],
			...glob("{$root}/dimensions/*/recipes/*.json") ?: [],
			"{$root}/item_sources.json",
			...glob("{$root}/dimensions/*/item_sources.json") ?: [],
		];
	}

	/**
	 * Copy the example repository to a directory of its own, to change it there
	 *
	 * @return string The directory the copy is in
	 */
	public static function copyExample(): string {
		$dir = sys_get_temp_dir() . '/recipes-' . bin2hex(random_bytes(6));
		self::copy(__DIR__ . '/fixtures/repo', $dir);
		return $dir;
	}

	/** Write $contents to $path below $dir, creating the directories */
	public static function put(string $dir, string $path, string $contents): void {
		@mkdir(dirname("{$dir}/{$path}"), 0o755, true);
		file_put_contents("{$dir}/{$path}", $contents);
	}

	/** Remove a directory with everything in it */
	public static function remove(string $dir): void {
		foreach (scandir($dir) ?: [] as $name) {
			if ($name === '.' || $name === '..') {
				continue;
			}
			$path = "{$dir}/{$name}";
			is_dir($path) ? self::remove($path) : unlink($path);
		}
		rmdir($dir);
	}

	private static function copy(string $from, string $to): void {
		@mkdir($to, 0o755, true);
		foreach (scandir($from) ?: [] as $name) {
			if ($name === '.' || $name === '..') {
				continue;
			}
			$source = "{$from}/{$name}";
			$target = "{$to}/{$name}";
			is_dir($source) ? self::copy($source, $target) : copy($source, $target);
		}
	}
}
