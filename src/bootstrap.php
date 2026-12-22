<?php declare(strict_types=1);

/**
 * The tests and tools of this repository use the parser of the bot, which is
 * checked out next to it (NADYBOT_DIR names another place)
 */
$bot = getenv('NADYBOT_DIR') ?: dirname(__DIR__) . '/../Nadybot';
$autoload = "{$bot}/vendor/autoload.php";
if (!is_file($autoload)) {
	fwrite(\STDERR, "The bot is not installed at {$bot}: run 'composer install' there.\n");
	exit(1);
}
$loader = require $autoload;
$loader->addPsr4('Nadybot\\Recipes\\', dirname(__DIR__) . '/src');
$loader->addPsr4('Nadybot\\Tests\\Recipes\\', dirname(__DIR__) . '/tests');
