<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

/** A QL relative to the QL of the other item of the combine: factor × QL of $of */
final class QlRule {
	public function __construct(
		public readonly float $factor,
		public readonly Side $of,
	) {
	}
}
