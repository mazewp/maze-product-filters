<?php
/**
 * A facet as a dropdown: one choice.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-dropdown.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.
 * @var array<string, mixed> $facet The facet.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

$mazewp_mpf_id = $view['id'] . '-' . $facet['id'];
?>
<div class="mpf-facet mpf-facet--<?php echo esc_attr($facet['type']); ?> mpf-control--dropdown" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>">
	<label class="mpf-facet__title" for="<?php echo esc_attr($mazewp_mpf_id); ?>"><?php echo esc_html($facet['label']); ?></label>
	<?php if (!empty($facet['logic_param'])) : ?>
		<input type="hidden" name="<?php echo esc_attr($facet['logic_param']); ?>" value="<?php echo esc_attr($facet['logic']); ?>" />
	<?php endif; ?>
	<select class="mpf-select" id="<?php echo esc_attr($mazewp_mpf_id); ?>" name="<?php echo esc_attr($facet['param']); ?>">
		<option value=""><?php esc_html_e('Any', 'maze-product-filters'); ?></option>
		<?php foreach ((array) $facet['values'] as $mazewp_mpf_value) : ?>
			<option value="<?php echo esc_attr($mazewp_mpf_value['value']); ?>" <?php selected(!empty($mazewp_mpf_value['selected'])); ?> <?php disabled(!empty($mazewp_mpf_value['disabled'])); ?>>
				<?php echo esc_html(str_repeat('— ', (int) $mazewp_mpf_value['depth']) . $mazewp_mpf_value['label'] . (null !== $mazewp_mpf_value['count'] ? ' (' . number_format_i18n((int) $mazewp_mpf_value['count']) . ')' : '')); ?>
			</option>
		<?php endforeach; ?>
	</select>
</div>
