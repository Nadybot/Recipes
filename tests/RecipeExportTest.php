<?php declare(strict_types=1);

namespace Nadybot\Tests\Recipes;

use function Safe\json_decode;

use Nadybot\Recipes\{ExportException, RecipeExport};
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test};
use PHPUnit\Framework\TestCase;

#[CoversClass(RecipeExport::class)]
class RecipeExportTest extends TestCase {
	private const EXAMPLE = __DIR__ . '/fixtures/repo';

	#[Test]
	public function everyServerWithADirectoryGetsAnExportOfItsOwn(): void {
		$this->assertSame([4, 5, 6, 7], (new RecipeExport(self::EXAMPLE))->dimensions());
		$this->assertSame([4, 5, 6, 7], (new RecipeExport(dirname(__DIR__)))->dimensions(), 'Lost Eden gets the base as it is');
	}

	#[Test]
	public function theRepositoryIsExportedForItsServers(): void {
		$export = new RecipeExport(dirname(__DIR__));
		$this->assertSame([4, 5, 6, 7], $export->dimensions());
		$files = glob(dirname(__DIR__) . '/recipes/*.json') ?: [];
		$this->assertNotEmpty($files);
		$same = null;
		foreach ([4, 5, 6, 7] as $dimension) {
			$recipes = $export->recipeFiles($dimension);
			$this->assertCount(count($files), $recipes);
			foreach ($recipes as $id => [$where, $json]) {
				$this->assertSame("recipes/{$id}.json", $where);
				$this->assertStringEqualsFile(dirname(__DIR__) . "/recipes/{$id}.json", $json, "the export keeps recipe {$id} as it is");
			}
			$json = $export->json($dimension, 'v1');
			$same ??= $json;
			$this->assertSame($same, $json, "dimension {$dimension}");
		}
		$this->assertStringStartsWith('{"format":1,"version":"v1","recipes":{"1":', $same);
	}

	#[Test]
	public function theItemSourcesOfTheBaseAreInTheExport(): void {
		$export = new RecipeExport(dirname(__DIR__));
		$entries = $export->sourceEntries(5);
		$this->assertNotEmpty($entries);
		$raw = (string)file_get_contents(dirname(__DIR__) . '/item_sources.json');
		$expected = json_decode($raw, false, 512, \JSON_THROW_ON_ERROR);
		$this->assertSame(count($expected), count($entries));
		foreach ($entries as $i => $entry) {
			$this->assertEquals($expected[$i], json_decode($entry, false, 512, \JSON_THROW_ON_ERROR), "entry {$i} is in the export as it is in the file");
		}
	}

	#[Test]
	public function aServerWithDeviationsGetsAnExportOfItsOwn(): void {
		$export = new RecipeExport(self::EXAMPLE);
		$this->assertContains(7, $export->dimensions());
		$this->assertSame(
			['10' => 'Group', '12' => 'Tool of the server', '13' => 'Only on the server'],
			$this->names($export, 7),
			'recipe 12 is replaced, 13 added, and 11 does not exist there',
		);
	}

	#[Test]
	public function theItemSourcesOfAServerReplaceAndExtendTheBase(): void {
		$export = new RecipeExport(self::EXAMPLE);
		$entries = [];
		foreach ($export->sourceEntries(7) as $raw) {
			$entries[json_decode($raw, false, 512, \JSON_THROW_ON_ERROR)->item->lowId] = $raw;
		}
		$this->assertSame([1, 2, 5], array_keys($entries), 'the entry of item 2 is replaced in its place, 5 is added');
		$this->assertStringContainsString('Basic Store', $entries[1]);
		$this->assertStringContainsString('Store of the server', $entries[2]);
		$this->assertStringContainsString('The Vendor', $entries[5]);
		$this->assertSame([1, 2], array_values($this->lowIds($export->sourceEntries(5))));
	}

	#[Test]
	public function aServerCannotHideARecipeTheBaseDoesNotHave(): void {
		$dir = RecipeFiles::copyExample();
		try {
			RecipeFiles::put($dir, 'dimensions/7/hidden.json', "[99]\n");
			$this->expectException(ExportException::class);
			$this->expectExceptionMessage('hides recipe 99, which the base does not have');
			(new RecipeExport($dir))->recipeFiles(7);
		} finally {
			RecipeFiles::remove($dir);
		}
	}

	#[Test]
	public function aServerCannotReplaceARecipeItHides(): void {
		$dir = RecipeFiles::copyExample();
		try {
			RecipeFiles::put($dir, 'dimensions/7/hidden.json', "[12]\n");
			$this->expectException(ExportException::class);
			$this->expectExceptionMessage('does not exist');
			(new RecipeExport($dir))->recipeFiles(7);
		} finally {
			RecipeFiles::remove($dir);
		}
	}

	/** @return iterable<string,array{string,string,string}> Changed file, its content, what the error says */
	public static function brokenFiles(): iterable {
		$part = '{"name":"Part","partOf":99,"items":{"a":{"lowId":1,"highId":1,"ql":1},"b":{"lowId":2,"highId":2,"ql":2}},"steps":[{"result":{"item":"b"},"ways":[{"use":{"item":"a","consumed":true}}]}]}';
		yield 'part of a recipe that is missing' => ['recipes/11.json', $part, 'is part of recipe 99, which is not in the export'];
		yield 'link to a recipe that is missing' => ['recipes/11.json', '{"name":"Part","notes":"See <cmd>recipe 98</cmd>.","items":{"a":{"lowId":1,"highId":1,"ql":1},"b":{"lowId":2,"highId":2,"ql":2}},"steps":[{"result":{"item":"b"},"ways":[{"use":{"item":"a","consumed":true}}]}]}', 'links to recipe 98, which is not in the export'];
		yield 'not following the format' => ['recipes/11.json', '{"name":"Part","steps":[]}', 'could not be read'];
		yield 'no JSON' => ['recipes/11.json', '{', 'could not be read'];
		yield 'a file that is no recipe' => ['recipes/notes.json', '{}', 'is no recipe'];
		yield 'a server that is no number' => ['dimensions/x/hidden.json', '[]', 'is no server'];
		yield 'a hidden list that is no list' => ['dimensions/7/hidden.json', '{"id": 11}', 'has to be a list of recipe IDs'];
		yield 'an item in the sources twice' => ['item_sources.json', '[{"item":{"lowId":1,"highId":1},"sources":[{"type":"shop","name":"A"}]},{"item":{"lowId":1,"highId":1},"sources":[{"type":"shop","name":"B"}]}]', 'is already in'];
	}

	#[Test]
	#[DataProvider('brokenFiles')]
	public function aBrokenFileStopsTheExport(string $file, string $contents, string $error): void {
		$dir = RecipeFiles::copyExample();
		try {
			RecipeFiles::put($dir, $file, $contents);
			$export = new RecipeExport($dir);
			try {
				$export->dimensions();
				$export->json(5, 'v');
				$export->json(7, 'v');
			} catch (ExportException $e) {
				$this->assertStringContainsString($error, $e->getMessage());
				return;
			}
			$this->fail("The export of the broken repository worked: {$file}");
		} finally {
			RecipeFiles::remove($dir);
		}
	}

	#[Test]
	public function recipesCannotBePartOfEachOther(): void {
		$dir = RecipeFiles::copyExample();
		try {
			RecipeFiles::put($dir, 'recipes/10.json', '{"name":"Loop","partOf":11}');
			RecipeFiles::put($dir, 'recipes/11.json', '{"name":"Group","partOf":10}');
			$this->expectException(ExportException::class);
			$this->expectExceptionMessage('is part of itself');
			(new RecipeExport($dir))->recipeFiles(5);
		} finally {
			RecipeFiles::remove($dir);
		}
	}

	#[Test]
	public function aMetaRecipeLeftByItsPartsIsAnError(): void {
		$dir = RecipeFiles::copyExample();
		try {
			RecipeFiles::put($dir, 'dimensions/7/hidden.json', "[11, 12]\n");
			unlink("{$dir}/dimensions/7/recipes/12.json");
			unlink("{$dir}/dimensions/7/recipes/13.json");
			$this->expectException(ExportException::class);
			$this->expectExceptionMessage('recipes/10.json is a meta recipe without parts');
			(new RecipeExport($dir))->recipeFiles(7);
		} finally {
			RecipeFiles::remove($dir);
		}
	}

	/** @return array<string,string> The names of the recipes of an export, by ID */
	private function names(RecipeExport $export, int $dimension): array {
		$names = [];
		foreach ($export->recipeFiles($dimension) as $id => [, $json]) {
			$names[(string)$id] = json_decode($json, false, 512, \JSON_THROW_ON_ERROR)->name;
		}
		return $names;
	}

	/** @param list<string> $entries */
	private function lowIds(array $entries): array {
		$ids = [];
		foreach ($entries as $i => $raw) {
			$ids[$i] = json_decode($raw, false, 512, \JSON_THROW_ON_ERROR)->item->lowId;
		}
		return $ids;
	}
}
