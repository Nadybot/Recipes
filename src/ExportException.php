<?php declare(strict_types=1);

namespace Nadybot\Recipes;

/** The repository cannot be exported: a file breaks the rules, or a recipe points to one missing from the export */
class ExportException extends \RuntimeException {
}
