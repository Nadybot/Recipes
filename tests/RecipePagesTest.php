<?php declare(strict_types=1);

namespace Nadybot\Tests\Recipes;

use Nadybot\Recipes\{ExportException, RecipePages};
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;

#[CoversClass(RecipePages::class)]
class RecipePagesTest extends TestCase {
	/** @return array<string,string> */
	private function pages(): array {
		return (new RecipePages(dirname(__DIR__)))->pages(
			'20260101000000-deadbeef',
			["rk4-recipes.json" => str_repeat('x', 512)],
		);
	}

	#[Test]
	public function thePagesAreTheIndexAndTheFormatAndTheSchemas(): void {
		$pages = $this->pages();
		$this->assertSame(
			['index.html', 'RecipeFormat.html', 'recipe.schema.json', 'item_sources.schema.json'],
			array_keys($pages),
		);
		$index = $pages['index.html'];
		$this->assertStringContainsString('<title>Nadybot Recipes</title>', $index);
		$this->assertStringContainsString('<a href="rk4-recipes.json">rk4-recipes.json</a>', $index);
		$this->assertStringContainsString('<a href="RecipeFormat.html">the recipe format</a>', $index);
		$this->assertStringContainsString('20260101000000-deadbeef', $index);
	}

	#[Test]
	public function theFormatDocumentIsRenderedWithItsLinks(): void {
		$html = $this->pages()['RecipeFormat.html'];
		$this->assertStringContainsString('<h1>Recipe format</h1>', $html);
		$this->assertStringContainsString('<table>', $html, 'the tables of the document are rendered');
		$this->assertStringContainsString('<a href="recipe.schema.json">', $html);
		$this->assertStringContainsString('<a href="item_sources.schema.json">', $html);
	}

	#[Test]
	public function aRepositoryWithoutTheFormatDocumentHasNoPages(): void {
		$this->expectException(ExportException::class);
		(new RecipePages(__DIR__ . '/fixtures/repo'))->pages('v1', ['rk4-recipes.json' => '{}']);
	}
}
