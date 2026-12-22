<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

/** How the QL of a step's result follows from the combine */
final class ResultQl {
	/** @param Side $sameAs The result has the QL of this item */
	public function __construct(
		public readonly Side $sameAs,
	) {
	}
}
