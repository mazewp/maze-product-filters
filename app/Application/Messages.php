<?php
/**
 * The words for every error code the admin can show (docs/errors.md). Extensions may reword through
 * `mazewp_mpf_admin_message`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Application;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class Messages
{
    /**
     * @param array<string, scalar> $params
     */
    public static function admin(string $code, array $params = []): string
    {
        $message = match ($code) {
            'invalid_definition', 'invalid_placement' => __('Some settings need attention before this can be saved.', 'maze-product-filters'),
            'preset_not_found' => __('This filter preset no longer exists.', 'maze-product-filters'),
            'stale_draft' => __('Someone else saved this preset since you opened it. Reload to see their changes.', 'maze-product-filters'),
            'busy' => __('This preset is being saved by another request. Try again in a moment.', 'maze-product-filters'),
            'delete_enabled' => __('Turn this preset off before deleting it.', 'maze-product-filters'),
            'name_required' => __('Give the preset a name.', 'maze-product-filters'),
            'nothing_to_publish' => __('Add at least one filter before publishing.', 'maze-product-filters'),
            'unknown_key' => sprintf(/* translators: %s: a setting name. */ __('“%s” is not a setting this version knows.', 'maze-product-filters'), (string) ($params['key'] ?? '')),
            'invalid_facets', 'invalid_facet' => __('The filter list is not valid.', 'maze-product-filters'),
            'too_many_facets' => sprintf(/* translators: %d: the maximum number of filters. */ __('A preset can hold up to %d filters.', 'maze-product-filters'), (int) ($params['max'] ?? 30)),
            'unknown_facet_type' => __('This kind of filter is not available on this site.', 'maze-product-filters'),
            'invalid_facet_id', 'duplicate_facet_id' => __('Two filters share the same identifier. Remove one and add it again.', 'maze-product-filters'),
            'duplicate_facet_type' => __('A preset can hold this kind of filter only once.', 'maze-product-filters'),
            'source_required' => __('Choose what this filter uses.', 'maze-product-filters'),
            'unknown_source' => __('This attribute or taxonomy no longer exists.', 'maze-product-filters'),
            'duplicate_source' => __('This attribute or taxonomy is already a filter in this preset.', 'maze-product-filters'),
            'label_required' => __('Give the filter a label shoppers will see.', 'maze-product-filters'),
            'invalid_control' => __('This display is not available for this kind of filter.', 'maze-product-filters'),
            'invalid_display' => __('The display settings are not valid.', 'maze-product-filters'),
            'invalid_counts' => __('Choose how counts are shown.', 'maze-product-filters'),
            'invalid_rules', 'unknown_rule' => __('A placement rule is not valid.', 'maze-product-filters'),
            'too_many_rules' => sprintf(/* translators: %d: the maximum number of rules. */ __('A preset can have up to %d placement rules.', 'maze-product-filters'), (int) ($params['max'] ?? 50)),
            'too_many_terms' => sprintf(/* translators: %d: the maximum number of terms. */ __('A rule can name up to %d terms.', 'maze-product-filters'), (int) ($params['max'] ?? 100)),
            'invalid_auto' => __('Choose where the filters appear automatically.', 'maze-product-filters'),
            'invalid_color' => __('Enter a colour as a hex code, such as #c00 or #cc0000.', 'maze-product-filters'),
            'unknown_attribute' => __('This attribute no longer exists.', 'maze-product-filters'),
            default => __('The request could not be completed.', 'maze-product-filters'),
        };

        /**
         * The words for an error code shown in the admin.
         *
         * @since 1.0.0
         *
         * @param string               $message The message.
         * @param string               $code    The error code.
         * @param array<string, mixed> $params  The code's parameters.
         */
        return (string) apply_filters('mazewp_mpf_admin_message', $message, $code, $params);
    }
}
