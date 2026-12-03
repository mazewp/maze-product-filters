<?php
/**
 * The search box: name, description, SKU and barcode.
 *
 * Override by copying to yourtheme/maze-product-filters/facet-search.php. Keep the data attributes and input names: the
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
<div class="mpf-facet mpf-facet--search mpf-control--search" data-mpf-facet="<?php echo esc_attr($facet['id']); ?>">
	<label class="mpf-facet__title" for="<?php echo esc_attr($mazewp_mpf_id); ?>"><?php echo esc_html($facet['label']); ?></label>
	<input class="mpf-search" type="search" id="<?php echo esc_attr($mazewp_mpf_id); ?>" name="<?php echo esc_attr($facet['param']); ?>" value="<?php echo esc_attr($facet['value']); ?>" maxlength="100" placeholder="<?php echo esc_attr($facet['placeholder']); ?>" autocomplete="off" />
</div>
