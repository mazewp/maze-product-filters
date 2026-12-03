<?php
/**
 * A yes/no facet, such as “On sale”.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-toggle.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.
 * @var array<string, mixed> $facet The facet.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;
?>
<div class="mpf-facet mpf-facet--<?php echo esc_attr($facet['type']); ?> mpf-control--toggle" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>">
	<label class="mpf-option mpf-switch<?php echo esc_attr(!empty($facet['disabled']) ? ' is-disabled' : ''); ?>">
		<input type="checkbox" role="switch" name="<?php echo esc_attr($facet['param']); ?>" value="1" <?php checked(!empty($facet['selected'])); ?> <?php disabled(!empty($facet['disabled'])); ?> />
		<span class="mpf-option__label"><?php echo esc_html($facet['label']); ?></span>
		<?php if (null !== $facet['count']) : ?>
			<span class="mpf-option__count"><?php echo esc_html('(' . number_format_i18n((int) $facet['count']) . ')'); ?></span>
		<?php endif; ?>
	</label>
</div>
