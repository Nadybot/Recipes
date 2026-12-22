<?php declare(strict_types=1);

namespace Nadybot\Tests\Recipes;

use JsonSchema\Validator;
use PHPUnit\Framework\Attributes\{CoversNothing, DataProvider, Test};
use PHPUnit\Framework\TestCase;

/** Every file of the repository follows the schema for editors */
#[CoversNothing]
class RecipeSchemaTest extends TestCase {
	private const ROOT = __DIR__ . '/..';

	/** @return iterable<string,array{string,string}> */
	public static function files(): iterable {
		foreach (RecipeFiles::all() as $file) {
			$schema = basename($file) === 'item_sources.json' ? 'item_sources.schema.json' : 'recipe.schema.json';
			yield substr($file, strlen(dirname(__DIR__) . '/')) => [$file, $schema];
		}
	}

	#[Test]
	#[DataProvider('files')]
	public function theFileFollowsTheSchema(string $file, string $schema): void {
		$data = json_decode((string)file_get_contents($file), false, 512, \JSON_THROW_ON_ERROR);
		$validator = new Validator();
		$validator->validate($data, (object)['$ref' => 'file://' . realpath(self::ROOT . "/{$schema}")]);
		$this->assertTrue($validator->isValid(), json_encode($validator->getErrors(), \JSON_THROW_ON_ERROR));
	}
}
