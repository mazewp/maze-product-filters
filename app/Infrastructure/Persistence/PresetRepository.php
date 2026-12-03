<?php
/**
 * Reads and writes filter presets. The only place that knows the table (RM 13.4).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Infrastructure\Persistence;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Cache\DatabaseLock;
use Illuminate\MazeProductFilters\Database\ConnectionInterface;

/**
 * @since 1.0.0
 */
class PresetRepository
{
    public const STATUSES = ['draft', 'enabled', 'disabled'];

    /** @var array<string, list<array<string, mixed>>>|null Enabled presets for this request. */
    private ?array $enabledCache = null;

    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    private function table(): string
    {
        return $this->db->getTable('mazewp_mpf_presets');
    }

    /**
     * Runs work while no other request works on the same preset.
     *
     * @template T
     * @param callable(): T $work
     * @return array{0: bool, 1: T|null}
     */
    public function exclusively(int $id, callable $work): array
    {
        return (new DatabaseLock($this->db, 'maze-product-filters'))->attempt('preset:' . $id, $work);
    }

    /**
     * The digest of what the editor changes (name, priority, draft, placement): a save or publish naming an older
     * digest is stale (P2-08).
     *
     * @param array<string, mixed> $draft
     * @param array<string, mixed> $placement
     */
    public static function digest(string $name, int $priority, array $draft, array $placement): string
    {
        return hash('sha256', (string) wp_json_encode([$name, $priority, $draft, $placement]));
    }

    /**
     * @param array<string, mixed> $draft
     * @param array<string, mixed> $placement
     */
    public function insert(string $name, string $slug, array $draft, array $placement, int $priority, int $userId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert($this->table(), [
            'uuid' => wp_generate_uuid4(),
            'slug' => $slug,
            'name' => mb_substr($name, 0, 191),
            'status' => 'draft',
            'priority' => $priority,
            'schema_version' => (int) ($draft['v'] ?? 1),
            'definition_json' => null,
            'draft_json' => (string) wp_json_encode($draft),
            'draft_digest' => self::digest(mb_substr($name, 0, 191), $priority, $draft, $placement),
            'placement_json' => (string) wp_json_encode($placement),
            'updated_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->enabledCache = null;

        return $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $fields Columns; `draft`, `definition` and `placement` may be arrays.
     */
    public function update(int $id, array $fields): void
    {
        if (array_key_exists('draft', $fields)) {
            $draft = (array) $fields['draft'];
            $fields['draft_json'] = (string) wp_json_encode($draft);
            unset($fields['draft']);
        }
        if (array_key_exists('definition', $fields)) {
            $fields['definition_json'] = $fields['definition'] === null ? null : (string) wp_json_encode($fields['definition']);
            unset($fields['definition']);
        }
        if (array_key_exists('placement', $fields)) {
            $fields['placement_json'] = (string) wp_json_encode($fields['placement']);
            unset($fields['placement']);
        }
        $fields['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db->update($this->table(), $fields, ['id' => $id]);
        $this->enabledCache = null;
        $row = $this->find($id);
        if ($row !== null) {
            $this->db->update($this->table(), ['draft_digest' => self::digest($row['name'], $row['priority'], $row['draft'], $row['placement'])], ['id' => $id]);
        }
    }

    /**
     * @return ?array<string, mixed>
     */
    public function find(int $id): ?array
    {
        $row = $this->db->selectRow("SELECT * FROM {$this->table()} WHERE id = %d", [$id]);

        return $row === null ? null : $this->decode($row);
    }

    /**
     * @return ?array<string, mixed>
     */
    public function findByUuid(string $uuid): ?array
    {
        $row = $this->db->selectRow("SELECT * FROM {$this->table()} WHERE uuid = %s", [$uuid]);

        return $row === null ? null : $this->decode($row);
    }

    /**
     * By UUID or slug, as the shortcode and block accept either.
     *
     * @return ?array<string, mixed>
     */
    public function findByKey(string $key): ?array
    {
        $row = $this->db->selectRow("SELECT * FROM {$this->table()} WHERE uuid = %s OR slug = %s LIMIT 1", [$key, $key]);

        return $row === null ? null : $this->decode($row);
    }

    public function slugTaken(string $slug, int $exceptId = 0): bool
    {
        return (int) $this->db->selectVar("SELECT COUNT(*) FROM {$this->table()} WHERE slug = %s AND id <> %d", [$slug, $exceptId]) > 0;
    }

    /**
     * @param array{status?: string, search?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(array $filters, int $limit, int $offset): array
    {
        $where = ['1 = 1'];
        $bindings = [];
        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'status = %s';
            $bindings[] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = 'name LIKE %s';
            $bindings[] = '%' . addcslashes($search, '%_\\') . '%';
        }
        $clause = implode(' AND ', $where);
        $total = (int) $this->db->selectVar("SELECT COUNT(*) FROM {$this->table()} WHERE {$clause}", $bindings);
        $rows = $this->db->select("SELECT * FROM {$this->table()} WHERE {$clause} ORDER BY priority ASC, name ASC, id ASC LIMIT %d OFFSET %d", array_merge($bindings, [$limit, $offset]));

        return ['items' => array_values(array_map(fn ($row): array => $this->decode((array) $row), $rows)), 'total' => $total];
    }

    /**
     * @return array<string, int>
     */
    public function countsByStatus(): array
    {
        $out = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->select("SELECT status, COUNT(*) AS n FROM {$this->table()} GROUP BY status") as $row) {
            $row = (array) $row;
            $out[(string) $row['status']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * Enabled presets with a live definition, ordered by priority then name. Cached for the request.
     *
     * @return list<array<string, mixed>>
     */
    public function enabled(): array
    {
        if ($this->enabledCache === null) {
            $rows = $this->db->select("SELECT * FROM {$this->table()} WHERE status = 'enabled' AND definition_json IS NOT NULL ORDER BY priority ASC, name ASC, id ASC LIMIT 200");
            $this->enabledCache = ['all' => array_values(array_map(fn ($row): array => $this->decode((array) $row), $rows))];
        }

        return $this->enabledCache['all'];
    }

    public function delete(int $id): void
    {
        $this->db->delete($this->table(), ['id' => $id]);
        $this->enabledCache = null;
    }

    public function count(): int
    {
        return (int) $this->db->selectVar("SELECT COUNT(*) FROM {$this->table()}");
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function decode(array $row): array
    {
        $definition = $row['definition_json'] === null || $row['definition_json'] === '' ? null : json_decode((string) $row['definition_json'], true);

        return [
            'id' => (int) $row['id'],
            'uuid' => (string) $row['uuid'],
            'slug' => (string) $row['slug'],
            'name' => (string) $row['name'],
            'status' => (string) $row['status'],
            'priority' => (int) $row['priority'],
            'schema_version' => (int) $row['schema_version'],
            'definition' => is_array($definition) ? $definition : null,
            'draft' => (array) json_decode((string) ($row['draft_json'] ?? ''), true),
            'draft_digest' => (string) $row['draft_digest'],
            'placement' => (array) json_decode((string) ($row['placement_json'] ?? ''), true) + ['rules' => [], 'auto' => 'none'],
            'updated_by' => (int) $row['updated_by'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }
}
