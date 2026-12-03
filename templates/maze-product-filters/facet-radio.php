<?php
/**
 * A facet as radio buttons: one choice, with “Any” first.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-radio.php. Keep the data attributes and input names: the
 * script and the URL depend on them.
 *
 * @var array<string, mixed> $view  The panel.
 * @var array<string, mixed> $facet The facet.

 * @package MazewpMpf
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

$mazewp_mpf_any = true;
foreach ((array) $facet['values'] as $mazewp_mpf_value) {
	$mazewp_mpf_any = $mazewp_mpf_any && empty($mazewp_mpf_value['selected']);
}
?>
<details class="mpf-facet mpf-facet--<?php echo esc_attr($facet['type']); ?> mpf-control--radio" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>" <?php echo esc_attr(empty($facet['collapsed']) ? 'open' : ''); ?>>
	<summary class="mpf-facet__title"><?php echo esc_html($facet['label']); ?></summary>
	<fieldset class="mpf-facet__body">
		<legend class="screen-reader-text"><?php echo esc_html($facet['label']); ?></legend>
		<?php if (!empty($facet['logic_param'])) : ?>
			<input type="hidden" name="<?php echo esc_attr($facet['logic_param']); ?>" value="<?php echo esc_attr($facet['logic']); ?>" />
		<?php endif; ?>
		<ul class="mpf-values" role="list">
			<li class="mpf-value"><label class="mpf-option"><input type="radio" name="<?php echo esc_attr($facet['param']); ?>" value="" <?php checked($mazewp_mpf_any); ?> /> <span class="mpf-option__label"><?php esc_html_e('Any', 'maze-product-filters'); ?></span></label></li>
			<?php foreach ((array) $facet['values'] as $mazewp_mpf_value) : ?>
				<li class="mpf-value" style="<?php echo esc_attr('--mpf-depth:' . (int) $mazewp_mpf_value['depth']); ?>">
					<label class="mpf-option<?php echo esc_attr(!empty($mazewp_mpf_value['disabled']) ? ' is-disabled' : ''); ?>">
						<input type="radio" name="<?php echo esc_attr($facet['param']); ?>" value="<?php echo esc_attr($mazewp_mpf_value['value']); ?>" <?php checked(!empty($mazewp_mpf_value['selected'])); ?> <?php disabled(!empty($mazewp_mpf_value['disabled'])); ?> />
						<span class="mpf-option__label"><?php echo esc_html($mazewp_mpf_value['label']); ?></span>
						<?php if (null !== $mazewp_mpf_value['count']) : ?>
							<span class="mpf-option__count"><?php echo esc_html('(' . number_format_i18n((int) $mazewp_mpf_value['count']) . ')'); ?></span>
						<?php endif; ?>
					</label>
				</li>
			<?php endforeach; ?>
		</ul>
	</fieldset>
</details>
