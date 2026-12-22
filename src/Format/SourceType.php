<?php declare(strict_types=1);

namespace Nadybot\Recipes\Format;

/** How one gets an item */
enum SourceType: string {
	case Shop = 'shop';
	case Vendor = 'vendor';
	case Drop = 'drop';
	case Quest = 'quest';
	case Dungeon = 'dungeon';
	case Location = 'location';
	case Other = 'other';
}
