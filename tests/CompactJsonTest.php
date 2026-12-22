<?php declare(strict_types=1);

namespace Nadybot\Tests\Recipes;

use Nadybot\Recipes\Format\CompactJson;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;

#[CoversClass(CompactJson::class)]
class CompactJsonTest extends TestCase {
	#[Test]
	public function aRecipeIsLaidOutCompactly(): void {
		$json = '{"name": "Breastplate", "items": {"robot": {"lowId": 1, "highId": 2, "minQl": 1, "maxQl": 250},'
			. ' "tool": {"lowId": 3, "highId": 3, "ql": 10}}, "steps": [{"result": {"item": "robot", "ql": {"sameAs": "target"}},'
			. ' "ways": [{"source": {"item": "tool", "consumed": false, "minQl": {"factor": 0.25, "of": "target"}},'
			. ' "target": {"item": "robot", "consumed": true}, "skills": [{"skillId": 126, "factor": 2.5, "of": "target"}, {"skillId": 163}]}]}]}';
		$expected = <<<'JSON'
			{
				"name": "Breastplate",
				"items": {
					"robot": { "lowId": 1, "highId": 2, "minQl": 1, "maxQl": 250 },
					"tool": { "lowId": 3, "highId": 3, "ql": 10 }
				},
				"steps": [
					{
						"result": { "item": "robot", "ql": { "sameAs": "target" } },
						"ways": [
							{
								"source": { "item": "tool", "consumed": false, "minQl": { "factor": 0.25, "of": "target" } },
								"target": { "item": "robot", "consumed": true },
								"skills": [
									{ "skillId": 126, "factor": 2.5, "of": "target" },
									{ "skillId": 163 }
								]
							}
						]
					}
				]
			}

			JSON;
		$this->assertSame($expected, CompactJson::format($json));
	}

	#[Test]
	public function aWayWithoutSkillsStillHasOneKeyPerLine(): void {
		$this->assertSame(
			"{\n\t\"steps\": [\n\t\t{\n\t\t\t\"ways\": [\n\t\t\t\t{\n\t\t\t\t\t\"use\": { \"item\": \"a\", \"consumed\": true }\n\t\t\t\t}\n\t\t\t]\n\t\t}\n\t]\n}\n",
			CompactJson::format('{"steps": [{"ways": [{"use": {"item": "a", "consumed": true}}]}]}'),
		);
	}

	#[Test]
	public function anObjectWithAListOfObjectsHasOneKeyPerLine(): void {
		$this->assertSame(
			"[\n\t{\n\t\t\"item\": { \"lowId\": 1, \"highId\": 1 },\n\t\t\"sources\": [\n\t\t\t{ \"type\": \"drop\", \"mob\": \"x\" }\n\t\t]\n\t}\n]\n",
			CompactJson::format('[{"item": {"lowId": 1, "highId": 1}, "sources": [{"type": "drop", "mob": "x"}]}]'),
		);
	}

	#[Test]
	public function emptyAndScalarListsStayOnOneLine(): void {
		$this->assertSame(
			"{\n\t\"skills\": [],\n\t\"meta\": {},\n\t\"ids\": [1, 2],\n\t\"ref\": { \"pfIds\": [3, 4], \"empty\": {} }\n}\n",
			CompactJson::format('{"skills": [], "meta": {}, "ids": [1, 2], "ref": {"pfIds": [3, 4], "empty": {}}}'),
		);
	}

	#[Test]
	public function textAndNumbersKeepTheirValue(): void {
		$this->assertSame(
			"{\n\t\"notes\": \"<cmd>recipe 1</cmd> – \\\"Ä\\\"\",\n\t\"factor\": 4.0,\n\t\"other\": 0.1\n}\n",
			CompactJson::format(json_encode(['notes' => '<cmd>recipe 1</cmd> – "Ä"', 'factor' => 4.0, 'other' => 0.1], \JSON_PRESERVE_ZERO_FRACTION | \JSON_THROW_ON_ERROR)),
		);
	}

	#[Test]
	public function everyFileIsLaidOut(): void {
		$files = RecipeFiles::all();
		$this->assertNotEmpty($files);
		$notLaidOut = [];
		foreach ($files as $file) {
			$json = file_get_contents($file);
			$this->assertIsString($json);
			if (CompactJson::format($json) !== $json) {
				$notLaidOut []= substr($file, strlen(dirname(__DIR__) . "/"));
			}
		}
		$this->assertSame([], $notLaidOut, 'Lay them out with php bin/format.php');
	}
}
