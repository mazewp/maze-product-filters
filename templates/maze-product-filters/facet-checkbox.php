<?php
/**
 * A facet as checkboxes: plain, as a category tree, as label buttons, colour swatches or rating stars.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-checkbox.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.
 * @var array<string, mixed> $facet The facet.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

$mazewp_mpf_values = (array) $facet['values'];
$mazewp_mpf_after  = (int) $facet['show_more_after'];
$mazewp_mpf_split  = $mazewp_mpf_after > 0 && count($mazewp_mpf_values) > $mazewp_mpf_after + 1 ? $mazewp_mpf_after : count($mazewp_mpf_values);
$mazewp_mpf_type   = !empty($facet['multiple']) ? 'checkbox' : 'radio';
$mazewp_mpf_name   = $facet['param'] . (!empty($facet['multiple']) ? '[]' : '');
$mazewp_mpf_list   = static function (array $values) use ($facet, $mazewp_mpf_type, $mazewp_mpf_name): void {
	foreach ($values as $mazewp_mpf_value) {
		?>
		<li class="mpf-value" style="<?php echo esc_attr('--mpf-depth:' . (int) $mazewp_mpf_value['depth']); ?>">
			<label class="mpf-option<?php echo esc_attr(!empty($mazewp_mpf_value['disabled']) ? ' is-disabled' : ''); ?>">
				<input type="<?php echo esc_attr($mazewp_mpf_type); ?>" name="<?php echo esc_attr($mazewp_mpf_name); ?>" value="<?php echo esc_attr($mazewp_mpf_value['value']); ?>" <?php checked(!empty($mazewp_mpf_value['selected'])); ?> <?php disabled(!empty($mazewp_mpf_value['disabled'])); ?> />
				<?php if ('swatch' === $facet['control'] && !empty($mazewp_mpf_value['swatch']['color'])) : ?>
					<span class="mpf-swatch" aria-hidden="true" style="<?php echo esc_attr('--mpf-swatch:' . $mazewp_mpf_value['swatch']['color'] . ';--mpf-swatch-2:' . ('' !== $mazewp_mpf_value['swatch']['color2'] ? $mazewp_mpf_value['swatch']['color2'] : $mazewp_mpf_value['swatch']['color'])); ?>"></span>
				<?php endif; ?>
				<?php if (!empty($mazewp_mpf_value['stars'])) : ?>
					<span class="mpf-stars" aria-hidden="true" style="<?php echo esc_attr('--mpf-stars:' . (int) $mazewp_mpf_value['stars']); ?>"></span>
				<?php endif; ?>
				<span class="mpf-option__label"><?php echo esc_html('swatch' === $facet['control'] && !empty($mazewp_mpf_value['swatch']['label']) ? $mazewp_mpf_value['swatch']['label'] . ' · ' . $mazewp_mpf_value['label'] : $mazewp_mpf_value['label']); ?></span>
				<?php if (null !== $mazewp_mpf_value['count']) : ?>
					<span class="mpf-option__count"><?php echo esc_html('(' . number_format_i18n((int) $mazewp_mpf_value['count']) . ')'); ?></span>
				<?php endif; ?>
			</label>
		</li>
		<?php
	}
};
?>
<details class="mpf-facet mpf-facet--<?php echo esc_attr($facet['type']); ?> mpf-control--<?php echo esc_attr($facet['control']); ?>" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>" <?php echo esc_attr(empty($facet['collapsed']) ? 'open' : ''); ?>>
	<summary class="mpf-facet__title"><?php echo esc_html($facet['label']); ?></summary>
	<fieldset class="mpf-facet__body">
		<legend class="screen-reader-text"><?php echo esc_html($facet['label']); ?></legend>
		<?php if (!empty($facet['logic_param'])) : ?>
			<input type="hidden" name="<?php echo esc_attr($facet['logic_param']); ?>" value="<?php echo esc_attr($facet['logic']); ?>" />
		<?php endif; ?>
		<ul class="mpf-values" role="list">
			<?php $mazewp_mpf_list(array_slice($mazewp_mpf_values, 0, $mazewp_mpf_split)); ?>
		</ul>
		<?php if ($mazewp_mpf_split < count($mazewp_mpf_values)) : ?>
			<details class="mpf-more">
				<summary>
					<?php
					/* translators: %s: number of further choices. */
					echo esc_html(sprintf(__('Show %s more', 'maze-product-filters'), number_format_i18n(count($mazewp_mpf_values) - $mazewp_mpf_split)));
					?>
				</summary>
				<ul class="mpf-values" role="list">
					<?php $mazewp_mpf_list(array_slice($mazewp_mpf_values, $mazewp_mpf_split)); ?>
				</ul>
			</details>
		<?php endif; ?>
	</fieldset>
</details>
