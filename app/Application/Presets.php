<?php
/**
 * Filter presets as the admin uses them (P2-05..P2-08): list, create, save the draft, publish, enable, disable,
 * duplicate and delete. Every change that alters what shoppers see raises the panel version.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Application;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\Catalogue;
use MazewpMpf\Core\Facets\ControlRegistry;
use MazewpMpf\Core\Facets\FacetTypeRegistry;
use MazewpMpf\Core\Model\CoreException;
use MazewpMpf\Core\Placement\PlacementRuleRegistry;
use MazewpMpf\Core\Presets\DefinitionValidator;
use MazewpMpf\Infrastructure\Persistence\PresetRepository;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class Presets
{
    public function __construct(
        private readonly PresetRepository $repository,
        private readonly FacetTypeRegistry $types,
        private readonly ControlRegistry $controls,
        private readonly PlacementRuleRegistry $placements,
        private readonly Catalogue $catalogue,
        private readonly Settings $settings,
    ) {
    }

    public function validator(): DefinitionValidator
    {
        return new DefinitionValidator($this->types, $this->controls, $this->catalogue->sourceNames());
    }

    /**
     * @param array{status?: string, search?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(array $filters, int $page, int $perPage): array
    {
        $result = $this->repository->list($filters, $perPage, ($page - 1) * $perPage);
        $result['items'] = array_map([$this, 'present'], $result['items']);

        return $result;
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        return $this->repository->countsByStatus();
    }

    /**
     * @return ?array<string, mixed>
     */
    public function get(string $uuid): ?array
    {
        $row = $this->repository->findByUuid($uuid);

        return $row === null ? null : $this->present($row);
    }

    /**
     * @param array<string, mixed>|null $definition
     * @param array<string, mixed>|null $placement
     * @return array<string, mixed>
     */
    public function create(string $name, ?array $definition, ?array $placement, int $userId): array
    {
        $name = trim($name);
        if ($name === '') {
            throw new CoreException('name_required', [], [['code' => 'name_required', 'path' => 'name', 'params' => []]]);
        }
        $draft = $definition === null ? DefinitionValidator::blank() : $this->validator()->clean($definition);
        $placement = $placement === null ? PlacementRuleRegistry::blank() : $this->placements->clean($placement);
        $id = $this->repository->insert($name, $this->uniqueSlug($name), $draft, $placement, 10, $userId);

        return $this->present((array) $this->repository->find($id));
    }

    /**
     * Saves the draft and details. `$digest` is the digest the editor loaded; a different current digest means
     * someone else saved since (409 stale_draft).
     *
     * @param array<string, mixed> $input name, priority, definition, placement
     * @return array<string, mixed>
     */
    public function save(string $uuid, array $input, ?string $digest, int $userId): array
    {
        $row = $this->mustFind($uuid);
        [$taken, $result] = $this->repository->exclusively($row['id'], function () use ($uuid, $input, $digest, $userId): array {
            $row = $this->mustFind($uuid);
            if ($digest !== null && !hash_equals($row['draft_digest'], $digest)) {
                throw new CoreException('stale_draft');
            }
            $fields = ['updated_by' => $userId];
            $errors = [];
            if (array_key_exists('name', $input)) {
                $name = trim((string) $input['name']);
                if ($name === '') {
                    $errors[] = ['code' => 'name_required', 'path' => 'name', 'params' => []];
                }
                $fields['name'] = mb_substr($name, 0, 191);
            }
            if (array_key_exists('priority', $input)) {
                $fields['priority'] = max(-1000, min(1000, (int) $input['priority']));
            }
            if (array_key_exists('definition', $input)) {
                try {
                    $fields['draft'] = $this->validator()->clean((array) $input['definition']);
                } catch (CoreException $e) {
                    $errors = array_merge($errors, $e->errors);
                }
            }
            if (array_key_exists('placement', $input)) {
                try {
                    $fields['placement'] = $this->placements->clean((array) $input['placement']);
                } catch (CoreException $e) {
                    $errors = array_merge($errors, $e->errors);
                }
            }
            if ($errors !== []) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
                throw new CoreException('invalid_definition', ['count' => count($errors)], $errors);
            }
            $this->repository->update($row['id'], $fields);
            if ($row['status'] === 'enabled' && (isset($fields['placement']) || isset($fields['priority']))) {
                // Placement and priority apply at once to an enabled preset; the facets wait for Publish.
                $this->settings->bumpPanelVersion();
            }

            return $this->present($this->mustFind($uuid));
        });
        if (!$taken || !is_array($result)) {
            throw new CoreException('busy');
        }

        /** This action is documented in app/Providers/AppServiceProvider.php */
        do_action('mazewp_mpf_preset_saved', $row['uuid']);

        return $result;
    }

    /**
     * Copies the draft to the live definition and turns the preset on (P2-06).
     *
     * @return array<string, mixed>
     */
    public function publish(string $uuid, ?string $digest, int $userId): array
    {
        $row = $this->mustFind($uuid);
        [$taken, $result] = $this->repository->exclusively($row['id'], function () use ($uuid, $digest, $userId): array {
            $row = $this->mustFind($uuid);
            if ($digest !== null && !hash_equals($row['draft_digest'], $digest)) {
                throw new CoreException('stale_draft');
            }
            $definition = $this->validator()->clean($row['draft']);
            if ($definition['facets'] === []) {
                throw new CoreException('nothing_to_publish');
            }
            $this->repository->update($row['id'], ['definition' => $definition, 'status' => 'enabled', 'updated_by' => $userId, 'schema_version' => DefinitionValidator::SCHEMA]);

            return $this->mustFind($uuid);
        });
        if (!$taken || !is_array($result)) {
            throw new CoreException('busy');
        }
        $this->settings->bumpPanelVersion();

        /**
         * Fires when a preset's draft becomes its live definition.
         *
         * @since 1.0.0
         *
         * @param string $uuid The preset's UUID.
         */
        do_action('mazewp_mpf_preset_published', $result['uuid']);

        return $this->present($result);
    }

    /**
     * @return array<string, mixed>
     */
    public function setEnabled(string $uuid, bool $enabled): array
    {
        $row = $this->mustFind($uuid);
        if ($enabled && $row['definition'] === null) {
            return $this->publish($uuid, null, get_current_user_id());
        }
        $this->repository->update($row['id'], ['status' => $enabled ? 'enabled' : 'disabled']);
        $this->settings->bumpPanelVersion();

        return $this->present((array) $this->repository->find($row['id']));
    }

    /**
     * A copy as a new draft, never live, with " (copy)" after the name.
     *
     * @return array<string, mixed>
     */
    public function duplicate(string $uuid, int $userId): array
    {
        $row = $this->mustFind($uuid);
        /* translators: %s: the name of the preset that was copied. */
        $name = sprintf(__('%s (copy)', 'maze-product-filters'), $row['name']);
        $id = $this->repository->insert($name, $this->uniqueSlug($name), $row['draft'], $row['placement'], $row['priority'], $userId);

        return $this->present((array) $this->repository->find($id));
    }

    /** Only drafts and disabled presets can be deleted (E2-09). */
    public function delete(string $uuid): void
    {
        $row = $this->mustFind($uuid);
        if ($row['status'] === 'enabled') {
            throw new CoreException('delete_enabled');
        }
        $this->repository->delete($row['id']);
        $this->settings->bumpPanelVersion();
    }

    /**
     * Creates the unplaced default preset on first activation (P1-03). Never twice; never a catalogue scan.
     */
    public function ensureDefault(): void
    {
        if ($this->repository->count() > 0) {
            return;
        }
        $definition = [
            'v' => DefinitionValidator::SCHEMA,
            'facets' => [
                ['id' => 'f_search', 'type' => 'search', 'label' => __('Search', 'maze-product-filters'), 'control' => 'search', 'placeholder' => __('Name or SKU', 'maze-product-filters')],
                ['id' => 'f_cat', 'type' => 'taxonomy', 'source' => 'product_cat', 'label' => __('Category', 'maze-product-filters'), 'control' => 'checkbox_tree'],
                ['id' => 'f_price', 'type' => 'price', 'label' => __('Price', 'maze-product-filters'), 'control' => 'slider'],
                ['id' => 'f_stock', 'type' => 'stock', 'label' => __('Availability', 'maze-product-filters'), 'control' => 'checkbox', 'values' => ['instock', 'onbackorder']],
                ['id' => 'f_sale', 'type' => 'sale', 'label' => __('On sale', 'maze-product-filters'), 'control' => 'toggle'],
            ],
        ];
        $clean = (new DefinitionValidator($this->types, $this->controls, null))->clean($definition);
        $this->repository->insert(__('Shop filters', 'maze-product-filters'), $this->uniqueSlug('shop-filters'), $clean, PlacementRuleRegistry::blank(), 10, 0);
    }

    /**
     * The preset as the REST API returns it.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function present(array $row): array
    {
        return [
            'id' => $row['uuid'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'status' => $row['status'],
            'priority' => $row['priority'],
            'draft' => $row['draft'],
            'live' => $row['definition'],
            'placement' => $row['placement'],
            'digest' => $row['draft_digest'],
            'unpublished' => $row['definition'] === null || wp_json_encode($row['definition']) !== wp_json_encode($row['draft']),
            'facets' => count((array) ($row['draft']['facets'] ?? [])),
            'updated_at' => $row['updated_at'],
            'updated_by' => $row['updated_by'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mustFind(string $uuid): array
    {
        $row = $this->repository->findByUuid($uuid);
        if ($row === null) {
            throw new CoreException('preset_not_found');
        }

        return $row;
    }

    private function uniqueSlug(string $name): string
    {
        $base = substr(sanitize_title($name), 0, 80);
        $base = $base === '' ? 'preset' : $base;
        $slug = $base;
        for ($n = 2; $this->repository->slugTaken($slug); $n++) {
            $slug = $base . '-' . $n;
        }

        return $slug;
    }
}
