<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

/**
 * How the QL of a step's result follows from the combine
 *
 * @param BumpRule|null $bump How the result can bump above the QL of $sameAs, null if it cannot
 */
final class ResultQl {
	/** @param Side $sameAs The result has the QL of this item */
	public function __construct(
		public readonly Side $sameAs,
		public readonly ?BumpRule $bump=null,
	) {
	}
}
