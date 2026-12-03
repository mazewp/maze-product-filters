<?php
/**
 * The active filters, each a link that removes it (they work without JavaScript).
 *
 * Override by copying to yourtheme/maze-product-filters/chips.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;
?>
<ul class="mpf-chips" aria-label="<?php esc_attr_e('Active filters', 'maze-product-filters'); ?>">
	<?php foreach ((array) $view['chips'] as $mazewp_mpf_chip) : ?>
		<li>
			<a class="mpf-chip" href="<?php echo esc_url($mazewp_mpf_chip['url']); ?>" rel="nofollow">
				<span class="screen-reader-text"><?php esc_html_e('Remove filter:', 'maze-product-filters'); ?> </span>
				<span class="mpf-chip__label"><?php echo esc_html($mazewp_mpf_chip['label']); ?></span>
				<span class="mpf-chip__x" aria-hidden="true">&times;</span>
			</a>
		</li>
	<?php endforeach; ?>
	<li><a class="mpf-chip mpf-chip--clear" href="<?php echo esc_url($view['clear_url']); ?>" rel="nofollow"><?php esc_html_e('Clear all', 'maze-product-filters'); ?></a></li>
</ul>
