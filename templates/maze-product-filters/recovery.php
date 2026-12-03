<?php
/**
 * Shown when the filters leave no products: ways back to results.
 *
 * Override by copying to yourtheme/maze-product-filters/recovery.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;
?>
<div class="mpf-recovery" role="status">
	<p class="mpf-recovery__title"><?php esc_html_e('No products match these filters.', 'maze-product-filters'); ?></p>
	<ul class="mpf-recovery__actions">
		<?php if (!empty($view['remove_last_url'])) : ?>
			<li><a href="<?php echo esc_url($view['remove_last_url']); ?>" rel="nofollow"><?php esc_html_e('Remove the last filter', 'maze-product-filters'); ?></a></li>
		<?php endif; ?>
		<?php if (!empty($view['search_url'])) : ?>
			<li><a href="<?php echo esc_url($view['search_url']); ?>" rel="nofollow">
				<?php
				/* translators: %s: the words the shopper searched for. */
				echo esc_html(sprintf(__('Search “%s” without filters', 'maze-product-filters'), $view['search']));
				?>
			</a></li>
		<?php endif; ?>
		<li><a href="<?php echo esc_url($view['clear_url']); ?>" rel="nofollow"><?php esc_html_e('Clear all filters', 'maze-product-filters'); ?></a></li>
	</ul>
</div>
