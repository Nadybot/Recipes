<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

use Nadybot\Recipes\Types\Skill;

/**
 * How a step's result can bump above the QL its ingredients give
 *
 * The bump depends on $skill: from $threshold above, $every points of the skill
 * are $addQl QL, and a bump never climbs above the cap of its base QL's range:
 *
 *     bump = min(floor((skill - threshold) / every) × addQl, cap(base QL))
 *
 * A detail unknown is left out: without $threshold the bump starts at what the
 * combine itself needs of $skill, without $every and $addQl its rate is unknown,
 * without $maxBump it is uncapped. With none of them, all that is known is that
 * the result can bump with $skill.
 */
final class BumpRule {
	/**
	 * @param int|QlRule|null    $threshold The skill value the bump starts above, or factor × the QL of an item of the combine
	 * @param list<MaxBumpRange> $maxBump   The highest bump per QL range of the base QL, sorted and not overlapping
	 */
	public function __construct(
		public readonly Skill $skill,
		public readonly int|QlRule|null $threshold=null,
		public readonly ?int $every=null,
		public readonly ?int $addQl=null,
		public readonly ?array $maxBump=null,
	) {
	}
}
