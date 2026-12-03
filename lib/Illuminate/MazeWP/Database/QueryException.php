<?php

declare(strict_types=1);

namespace Illuminate\MazeProductFilters\Database;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\WordPress\Exceptions\MazeException;

// Laravel 13.x: Illuminate\Database\QueryException
/**
 * The database refused a statement: a write, a commit, a savepoint or a statement that timed out
 * waiting for a lock. Thrown where answering `false` would let the caller carry on as if the
 * change had been saved.
 *
 * @since 0.2.0
 */
class QueryException extends MazeException
{
}
