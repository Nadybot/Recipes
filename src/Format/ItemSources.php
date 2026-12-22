<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

/** Where to get one item, independent of the recipes that use it */
final class ItemSources {
	/** @param non-empty-list<ItemSource> $sources */
	public function __construct(
		public readonly int $lowId,
		public readonly int $highId,
		public readonly array $sources,
	) {
	}
}
