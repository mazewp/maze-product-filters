<?php
/**
 * A failure the merchant or a request can act on: a stable code, its parameters, and per-path errors for forms.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Model;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
class CoreException extends \RuntimeException
{
    /**
     * @param array<string, scalar> $params
     * @param list<array{code: string, path: string, params: array<string, scalar>}> $errors
     */
    public function __construct(public readonly string $errorCode, public readonly array $params = [], public readonly array $errors = [])
    {
        parent::__construct($errorCode);
    }
}
