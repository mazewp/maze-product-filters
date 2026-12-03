<?php
/**
 * Shared helpers for this plugin's REST controllers.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Http\Controllers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Http\JsonResponse;
use Illuminate\MazeProductFilters\Routing\Controller;
use MazewpMpf\Application\Messages;
use MazewpMpf\Core\Model\CoreException;

/**
 * @since 1.0.0
 */
abstract class ApiController extends Controller
{
    /**
     * A stable error shape: a message in words, the code, and per-path errors for forms.
     */
    protected function coreError(CoreException $e): JsonResponse
    {
        $status = match ($e->errorCode) {
            'preset_not_found' => 404,
            'stale_draft', 'busy', 'delete_enabled' => 409,
            default => 422,
        };
        $errors = array_map(static fn (array $err): array => $err + ['message' => Messages::admin($err['code'], $err['params'])], $e->errors);

        return $this->error(Messages::admin($e->errorCode, $e->params), $status, ['code' => $e->errorCode, 'params' => $e->params, 'errors' => $errors]);
    }
}
