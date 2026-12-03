<?php
/**
 * Swatches for one attribute's terms (P7-04).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Http\Controllers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Http\JsonResponse;
use Illuminate\MazeProductFilters\Http\Request;
use MazewpMpf\Core\Model\CoreException;
use MazewpMpf\Platforms\WooCommerce\Swatches;

/**
 * @since 1.0.0
 */
class SwatchController extends ApiController
{
    public function __construct(private readonly Swatches $swatches)
    {
        parent::__construct();
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return $this->ok(['attribute' => $this->attribute($request), 'items' => $this->swatches->forAttribute($this->attribute($request))]);
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function update(Request $request): JsonResponse
    {
        try {
            $this->swatches->save($this->attribute($request), array_values((array) $request->input('items', [])));

            return $this->ok(['attribute' => $this->attribute($request), 'items' => $this->swatches->forAttribute($this->attribute($request))]);
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    private function attribute(Request $request): string
    {
        return sanitize_key((string) $request->route('attribute'));
    }
}
