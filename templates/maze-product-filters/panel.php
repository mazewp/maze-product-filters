<?php
/**
 * The filter panel: one GET form that works without JavaScript.
 *
 * Override by copying to yourtheme/maze-product-filters/panel.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

use MazewpMpf\Platforms\WooCommerce\Storefront\Templates;

$mazewp_mpf_display = (array) $view['display'];
$mazewp_mpf_body    = $view['id'] . '-body';
?>
<div class="mpf-panel mpf-panel--<?php echo esc_attr((string) ($mazewp_mpf_display['layout'] ?? 'vertical')); ?>" id="<?php echo esc_attr($view['id']); ?>" data-mpf-region="<?php echo esc_attr('panel:' . $view['preset']); ?>" data-mpf-config="<?php echo esc_attr((string) wp_json_encode($view['config'])); ?>" data-mpf-close="<?php esc_attr_e('Close filters', 'maze-product-filters'); ?>">
	<?php if (!empty($view['preview'])) : ?>
		<p class="mpf-preview-banner" role="status"><?php esc_html_e('Previewing a draft. Only you can see this.', 'maze-product-filters'); ?></p>
	<?php endif; ?>
	<button type="button" class="mpf-open" aria-controls="<?php echo esc_attr($mazewp_mpf_body); ?>" aria-expanded="false" hidden>
		<span><?php esc_html_e('Filters', 'maze-product-filters'); ?></span>
		<?php if ((int) $view['selected'] > 0) : ?>
			<span class="mpf-open__count"><?php echo esc_html('(' . number_format_i18n((int) $view['selected']) . ')'); ?></span>
		<?php endif; ?>
	</button>
	<div class="mpf-panel__body" id="<?php echo esc_attr($mazewp_mpf_body); ?>">
		<form class="mpf-form" method="get" action="<?php echo esc_url($view['action']); ?>" role="search" aria-label="<?php esc_attr_e('Product filters', 'maze-product-filters'); ?>">
			<input type="hidden" name="mpf_f" value="<?php echo esc_attr($view['preset']); ?>" />
			<?php foreach ((array) $view['hidden'] as $mazewp_mpf_name => $mazewp_mpf_value) : ?>
				<input type="hidden" name="<?php echo esc_attr((string) $mazewp_mpf_name); ?>" value="<?php echo esc_attr((string) $mazewp_mpf_value); ?>" />
			<?php endforeach; ?>
			<?php if ($view['total'] !== null && !empty($mazewp_mpf_display['count'])) : ?>
				<p class="mpf-total" data-mpf-total aria-live="polite" aria-atomic="true">
					<?php
					/* translators: %s: number of products. */
					echo esc_html(sprintf(_n('%s product', '%s products', (int) $view['total'], 'maze-product-filters'), number_format_i18n((int) $view['total'])));
					?>
				</p>
			<?php endif; ?>
			<?php if (!empty($mazewp_mpf_display['chips']) && $view['chips'] !== []) : ?>
				<?php Templates::print('chips.php', ['view' => $view]); ?>
			<?php endif; ?>
			<?php if (!empty($view['truncated'])) : ?>
				<p class="mpf-note" role="status"><?php esc_html_e('Many products match. Add a word or a filter.', 'maze-product-filters'); ?></p>
			<?php endif; ?>
			<div class="mpf-facets">
				<?php
				foreach ((array) $view['facets'] as $mazewp_mpf_facet) {
					Templates::print((string) $mazewp_mpf_facet['template'], ['view' => $view, 'facet' => $mazewp_mpf_facet]);
				}
				?>
			</div>
			<div class="mpf-actions">
				<button type="submit" class="mpf-apply wp-element-button button"><?php esc_html_e('Apply filters', 'maze-product-filters'); ?></button>
				<?php if (!empty($view['filtered'])) : ?>
					<a class="mpf-clear" href="<?php echo esc_url($view['clear_url']); ?>" rel="nofollow"><?php esc_html_e('Clear all', 'maze-product-filters'); ?></a>
				<?php endif; ?>
			</div>
		</form>
	</div>
</div>
