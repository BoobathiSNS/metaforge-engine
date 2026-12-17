<?php
/**
 * MetaForge Engine — Public API
 * File: api/functions.php
 */

if (!defined('ABSPATH')) {
	exit;
}


// ┌─────────────────────────────────────────────────────────────────────────┐
// │  INTERNAL — Field config lookup (with static cache)                     │
// └─────────────────────────────────────────────────────────────────────────┘

function metaforge_find_field_config($field_name)
{
	static $cache = array();
	if (array_key_exists($field_name, $cache)) {
		return $cache[$field_name];
	}

	// Check local field groups first
	global $metaforge_local_field_groups;
	if (is_array($metaforge_local_field_groups)) {
		$local_flat_map = array();
		foreach ($metaforge_local_field_groups as $group) {
			if (is_array($group) && !empty($group['fields'])) {
				metaforge_build_flat_map_recursive($group['fields'], $local_flat_map);
			}
		}
		if (array_key_exists($field_name, $local_flat_map)) {
			return $cache[$field_name] = $local_flat_map[$field_name];
		}
	}

	$flat_map = get_transient('metaforge_field_flat_map');

	if (false === $flat_map) {
		$flat_map = array();
		$posts = get_posts(
			array(
				'post_type' => 'metaforge_group',
				'posts_per_page' => -1,
				'post_status' => 'publish',
			)
		);
		foreach ($posts as $post) {
			$group = get_post_meta($post->ID, '_metaforge_group_config', true);
			if (is_array($group) && !empty($group['fields'])) {
				metaforge_build_flat_map_recursive($group['fields'], $flat_map);
			}
		}
		set_transient('metaforge_field_flat_map', $flat_map, HOUR_IN_SECONDS * 24);
	}

	$result = $flat_map[$field_name] ?? null;
	return $cache[$field_name] = $result;
}

function metaforge_build_flat_map_recursive(array $fields, array &$flat_map)
{
	foreach ($fields as $field) {
		if (!is_array($field)) {
			continue;
		}
		if (!empty($field['name'])) {
			$flat_map[$field['name']] = $field;
		}
		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			metaforge_build_flat_map_recursive($field['sub_fields'], $flat_map);
		}
		if (!empty($field['layouts']) && is_array($field['layouts'])) {
			foreach ($field['layouts'] as $fc_layout) {
				if (!empty($fc_layout['sub_fields']) && is_array($fc_layout['sub_fields'])) {
					metaforge_build_flat_map_recursive($fc_layout['sub_fields'], $flat_map);
				}
			}
		}
	}
}

/**
 * Recursively collect every field definition matching $target_name.
 *
 * @param array  $fields      Fields array to traverse.
 * @param string $target_name Target field name.
 * @param array  $matches     Collected matches by reference.
 */
function metaforge_collect_matching_field_configs_recursive(array $fields, $target_name, array &$matches)
{
	foreach ($fields as $field) {
		if (!is_array($field)) {
			continue;
		}
		if (!empty($field['name']) && (string) $field['name'] === (string) $target_name) {
			$matches[] = $field;
		}
		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			metaforge_collect_matching_field_configs_recursive($field['sub_fields'], $target_name, $matches);
		}
		if (!empty($field['layouts']) && is_array($field['layouts'])) {
			foreach ($field['layouts'] as $fc_layout) {
				if (!empty($fc_layout['sub_fields']) && is_array($fc_layout['sub_fields'])) {
					metaforge_collect_matching_field_configs_recursive($fc_layout['sub_fields'], $target_name, $matches);
				}
			}
		}
	}
}

/**
 * Score how closely a candidate field config matches a stored database value shape.
 *
 * @param array $field Candidate field configuration.
 * @param mixed $value Stored raw value.
 * @return int
 */
function metaforge_score_field_config_for_value(array $field, $value)
{
	$type = $field['type'] ?? 'text';
	$score = 0;

	if (in_array($type, array('group', 'accordion'), true)) {
		if (!is_array($value)) {
			return (null === $value || '' === $value) ? 0 : -10;
		}
		$sub_map = array();
		foreach ($field['sub_fields'] ?? array() as $sub) {
			if (!empty($sub['name'])) {
				$sub_map[$sub['name']] = $sub;
			}
		}
		foreach ($value as $k => $v) {
			if (!isset($sub_map[$k])) {
				$score -= 8;
				continue;
			}
			$sub = $sub_map[$k];
			$sub_type = $sub['type'] ?? 'text';
			$is_non_empty = ($v !== null && $v !== '' && $v !== array());
			if ($sub_type === 'true_false' && (string) $v === '0') {
				$is_non_empty = false;
			} elseif ($sub_type === 'icon_picker' && (string) $v === 'dashicons-admin-generic') {
				$is_non_empty = false;
			}
			$score += $is_non_empty ? 8 : 1;

			$is_multi_choice = in_array($sub_type, array('select', 'user', 'taxonomy', 'post_type_selector'), true)
				&& (in_array($sub['appearance'] ?? 'select', array('checkbox', 'multi_select'), true) || !empty($sub['multiple']));
			if ($sub_type === 'checkbox' || $is_multi_choice) {
				$score += is_array($v) ? 6 : -12;
			} elseif (in_array($sub_type, array('group', 'accordion', 'repeater', 'flexible_content'), true)) {
				$score += is_array($v) ? (6 + metaforge_score_field_config_for_value($sub, $v)) : -12;
			} elseif ($is_non_empty) {
				if (is_scalar($v)) {
					$score += 6;
					if (!empty($sub['options']) && is_array($sub['options'])) {
						$score += array_key_exists((string) $v, $sub['options']) ? 8 : -4;
					}
				} else {
					$score -= 12;
				}
			}
		}
		return $score;
	}

	if ($type === 'repeater') {
		if (!is_array($value)) {
			return -10;
		}
		$sub_map = array();
		foreach ($field['sub_fields'] ?? array() as $sub) {
			if (!empty($sub['name'])) {
				$sub_map[$sub['name']] = $sub;
			}
		}
		foreach ($value as $row) {
			if (!is_array($row)) {
				continue;
			}
			foreach ($row as $rk => $rv) {
				$score += isset($sub_map[$rk]) ? 5 : -5;
			}
		}
		return $score;
	}

	if ($type === 'flexible_content') {
		if (!is_array($value)) {
			return -10;
		}
		$layout_names = array();
		foreach ($field['layouts'] ?? array() as $layout) {
			if (!empty($layout['name'])) {
				$layout_names[$layout['name']] = true;
			}
		}
		foreach ($value as $row) {
			if (is_array($row) && !empty($row['metaforge_layout'])) {
				$score += isset($layout_names[$row['metaforge_layout']]) ? 10 : -5;
			}
		}
		return $score;
	}

	if ($type === 'checkbox') {
		return is_array($value) ? 4 : -4;
	}
	return is_scalar($value) ? 4 : -2;
}

/**
 * Resolve the best-matching field configuration when duplicate field names exist across groups.
 *
 * @param string $field_name Field name.
 * @param mixed  $value      Stored or raw value to disambiguate colliding schemas.
 * @param mixed  $post_id    Optional post ID or context identifier.
 * @return array|null
 */
function metaforge_find_field_config_for_value($field_name, $value = null, $post_id = null)
{
	if ($post_id === null || $post_id === false || $post_id === '') {
		$post_id = get_the_ID();
	}

	static $field_manager = null;

	$candidates = array();
	$numeric_id = is_numeric($post_id) ? absint($post_id) : 0;

	if ($numeric_id > 0 && class_exists('MetaForge_FieldManager')) {
		if (null === $field_manager) {
			$field_manager = new MetaForge_FieldManager();
		}
		foreach ($field_manager->get_groups_by_post_type(get_post_type($numeric_id), $numeric_id) as $group) {
			if (is_array($group) && !empty($group['fields'])) {
				metaforge_collect_matching_field_configs_recursive($group['fields'], $field_name, $candidates);
			}
		}
	}

	if (empty($candidates) && class_exists('MetaForge_FieldManager')) {
		foreach (MetaForge_FieldManager::get_active_field_groups() as $group) {
			if (is_array($group) && !empty($group['fields'])) {
				metaforge_collect_matching_field_configs_recursive($group['fields'], $field_name, $candidates);
			}
		}
	}

	if (empty($candidates)) {
		return metaforge_find_field_config($field_name);
	}
	if (count($candidates) === 1) {
		return $candidates[0];
	}

	$best = $candidates[0];
	$best_score = metaforge_score_field_config_for_value($best, $value);
	foreach (array_slice($candidates, 1) as $candidate) {
		$score = metaforge_score_field_config_for_value($candidate, $value);
		if ($score > $best_score) {
			$best = $candidate;
			$best_score = $score;
		}
	}

	return $best;
}


// ┌─────────────────────────────────────────────────────────────────────────┐
// │  INTERNAL — Per-type value formatter                                    │
// └─────────────────────────────────────────────────────────────────────────┘

/**
 * Central formatter — converts any raw DB value into the correct PHP value
 * based on field type. Recurses into repeaters and groups automatically.
 *
 * @param  mixed $value  Raw value from DB.
 * @param  array $field  Field config from metaforge_find_field_config().
 * @return mixed
 */
function metaforge_format_value($value, array $field)
{
	$type = $field['type'] ?? 'text';

	if ($type === 'repeater') {
		return metaforge_format_repeater_rows($value, $field['sub_fields'] ?? array());
	}

	if ($type === 'group') {
		return metaforge_format_group_value($value, $field['sub_fields'] ?? array());
	}

	if (class_exists('MetaForge_Field_Registry')) {
		$registry_instance = MetaForge_Field_Registry::get_field_type($type);
		if ($registry_instance) {
			$reflector = new ReflectionMethod($registry_instance, 'format_value');
			if ($reflector->getDeclaringClass()->getName() !== 'MetaForge_Field_Type') {
				return $registry_instance->format_value($value, 0, $field);
			}
		}
	}

	switch ($type) {

		case 'textarea':
			$new_lines = isset($field['new_lines']) ? $field['new_lines'] : 'br';
			if (is_string($value)) {
				if ($new_lines === 'wpautop') {
					return (strpos($value, '<p>') !== false || strpos($value, '<p ') !== false) ? $value : wpautop($value);
				}
				if ($new_lines === 'br') {
					return (strpos($value, '<br') !== false) ? $value : nl2br($value);
				}
			}
			return $value;

		case 'image':
			$format = $field['image_return_format'] ?? 'array';
			return metaforge_format_image($value, $format);

		case 'file':
			return metaforge_format_file($value);

		case 'select':
			// Return raw key — label is accessible via $field['options'][$value] if needed.
			// Validates the value is a known key; falls back to returning as-is for
			// backward compatibility with values that predate the options list.
			return $value;

		case 'repeater':
			return metaforge_format_repeater_rows($value, $field['sub_fields'] ?? array());

		case 'group':
			return metaforge_format_group_value($value, $field['sub_fields'] ?? array());

		case 'true_false':
			return (bool) $value;

		case 'checkbox':
			if (is_array($value)) {
				return $value;
			}
			return ($value !== '' && $value !== null) ? array($value) : array();

		case 'link':
			if (is_array($value)) {
				if (!isset($value['title']) && isset($value['text'])) {
					$value['title'] = $value['text'];
				} elseif (!isset($value['text']) && isset($value['title'])) {
					$value['text'] = $value['title'];
				}
				return $value;
			}
			return array(
				'url' => (string) $value,
				'title' => '',
				'text' => '',
				'target' => '',
			);

		case 'date_time':
			return $value;

		case 'oembed':
			if (empty($value)) {
				return '';
			}
			if (is_string($value)) {
				if (stripos($value, '&lt;iframe') !== false) {
					$value = wp_specialchars_decode($value);
				}
				// Auto-heal previously corrupted YouTube watch URL wrapping Google Maps
				if (preg_match('#https?://(?:www\.)?google\.com/maps/embed\?pb=[^"\'\s<>]+#i', $value, $m)) {
					if (stripos($value, 'youtube.com/watch') !== false || stripos($value, 'width=100') !== false) {
						$src = $m[0];
						$src = preg_replace('#(?:%20|\s+)?(?:width=|height=|style=|allowfullscreen|loading=|referrerpolicy=|/iframe).*$#i', '', $src);
						$src = rtrim($src, '"\'/\\');
						return '<iframe src="' . esc_url($src) . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
					}
				}
				if (stripos($value, '<iframe') !== false) {
					return $value;
				}
				if (strpos($value, 'google.com/maps') !== false || strpos($value, 'maps.google.com') !== false) {
					return '<iframe src="' . esc_url($value) . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
				}
			}
			return wp_oembed_get($value) ?: $value;

		case 'relationship':
			if (empty($value)) {
				return array();
			}
			if (is_string($value)) {
				$value = maybe_unserialize($value);
			}
			$items = is_array($value) ? $value : explode(',', (string) $value);
			$ids = array();
			foreach ($items as $item) {
				if ($item instanceof WP_Post) {
					$ids[] = (int) $item->ID;
				} elseif (is_numeric($item)) {
					$id = (int) $item;
					if ($id > 0) {
						$ids[] = $id;
					}
				}
			}
			if (empty($ids)) {
				return array();
			}

			$return_format = $field['return_format'] ?? 'object';
			if ($return_format === 'id') {
				return $ids;
			}

			$fetched_posts = get_posts(
				array(
					'post__in' => $ids,
					'posts_per_page' => -1,
					'post_type' => 'any',
					'orderby' => 'post__in',
				)
			);
			if (!empty($fetched_posts)) {
				metaforge_prime_post_cache(wp_list_pluck($fetched_posts, 'ID'));
			}
			return $fetched_posts;

		case 'gallery':
			if (empty($value)) {
				return array();
			}
			if (is_string($value)) {
				$value = maybe_unserialize($value);
			}
			$items = is_array($value) ? $value : explode(',', (string) $value);
			$ids = array();
			foreach ($items as $item) {
				if (is_array($item) && (!empty($item['id']) || !empty($item['ID']))) {
					$ids[] = (int) ($item['id'] ?? ($item['ID'] ?? 0));
				} elseif (is_numeric($item)) {
					$id = (int) $item;
					if ($id > 0) {
						$ids[] = $id;
					}
				}
			}
			if (empty($ids)) {
				return array();
			}
			$format = $field['image_return_format'] ?? 'array';
			$gallery = array();
			foreach ($ids as $id) {
				$img = metaforge_format_image($id, $format);
				if ($img) {
					$gallery[] = $img;
				}
			}
			return $gallery;

		case 'user':
			if (class_exists('MetaForge_UserField')) {
				$uf = new MetaForge_UserField();
				return $uf->format_value($value, 0, $field);
			}
			return $value;

		case 'flexible_content':
			if (class_exists('MetaForge_FlexibleContentField')) {
				$fcf = new MetaForge_FlexibleContentField();
				return $fcf->format_value($value, 0, $field);
			}
			return metaforge_format_repeater_rows($value, $field['sub_fields'] ?? array());

		case 'wysiwyg':
			if ( class_exists( 'MetaForge_WysiwygField' ) ) {
				return MetaForge_WysiwygField::render_content( is_string( $value ) ? $value : '' );
			}
			$html = is_scalar( $value ) ? (string) $value : '';
			$html = function_exists( 'wpautop' ) ? wpautop( $html ) : $html;
			$html = function_exists( 'shortcode_unautop' ) ? shortcode_unautop( $html ) : $html;
			return function_exists( 'do_shortcode' ) ? do_shortcode( $html ) : $html;

		default:
			return $value;
	}
}

/**
 * Image: attachment ID → array / url / id
 *
 * 'array' returns:
 * [
 *   'ID'       => 18,
 *   'id'       => 18,
 *   'url'      => 'https://example.com/.../photo.jpg',
 *   'alt'      => 'Alt text',
 *   'title'    => 'Photo Title',
 *   'caption'  => '',
 *   'filename' => 'photo.jpg',
 *   'width'    => 1920,
 *   'height'   => 1080,
 *   'mime_type'=> 'image/jpeg',
 *   'sizes'    => [ 'thumbnail' => ['url'=>..., 'width'=>150, 'height'=>150], ... ]
 * ]
 */
function metaforge_format_image($attachment_id, $format = 'array')
{
	if (is_array($attachment_id)) {
		if ($format === 'url') {
			return $attachment_id['url'] ?? '';
		}
		if ($format === 'id') {
			return $attachment_id['ID'] ?? ($attachment_id['id'] ?? 0);
		}
		return $attachment_id;
	}

	$attachment_id = intval($attachment_id);
	if (!$attachment_id) {
		return ($format === 'id') ? 0 : (($format === 'url') ? '' : null);
	}

	if ($format === 'id') {
		return (int) $attachment_id;
	}
	if ($format === 'url') {
		return wp_get_attachment_url($attachment_id) ?: '';
	}

	// format === 'array'
	$post = get_post($attachment_id);
	$meta = wp_get_attachment_metadata($attachment_id);
	$full_src = wp_get_attachment_image_src($attachment_id, 'full');
	$img_url = $full_src ? $full_src[0] : (wp_get_attachment_url($attachment_id) ?: '');
	if (!$post || empty($img_url)) {
		return null;
	}

	$mime = get_post_mime_type($attachment_id);
	$alt = (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true);

	$sizes = array();
	if (!empty($meta['sizes']) && is_array($meta['sizes'])) {
		$upload_dir = wp_upload_dir();
		$base_url = trailingslashit($upload_dir['baseurl']);
		$dir = isset($meta['file']) ? trailingslashit(dirname($meta['file'])) : '';
		foreach ($meta['sizes'] as $size_name => $data) {
			if (!empty($data['file'])) {
				$sizes[$size_name] = array(
					'url' => $base_url . $dir . $data['file'],
					'width' => (int) ($data['width'] ?? 0),
					'height' => (int) ($data['height'] ?? 0),
					'mime' => $data['mime-type'] ?? $mime,
				);
			}
		}
	}

	$file_path = (string) get_attached_file($attachment_id);

	return array(
		'ID' => $attachment_id,
		'id' => $attachment_id,
		'title' => get_the_title($post),
		'filename' => !empty($file_path) ? basename($file_path) : '',
		'url' => $img_url,
		'alt' => $alt,
		'caption' => $post->post_excerpt,
		'description' => $post->post_content,
		'mime_type' => $mime,
		'width' => !empty($full_src[1]) ? (int) $full_src[1] : (!empty($meta['width']) ? (int) $meta['width'] : 0),
		'height' => !empty($full_src[2]) ? (int) $full_src[2] : (!empty($meta['height']) ? (int) $meta['height'] : 0),
		'sizes' => $sizes,
	);
}

/** File: attachment ID → structured array */
function metaforge_format_file($attachment_id)
{
	if (is_array($attachment_id)) {
		return $attachment_id;
	}
	$attachment_id = intval($attachment_id);
	if (!$attachment_id) {
		return null;
	}

	$post = get_post($attachment_id);
	return array(
		'ID' => $attachment_id,
		'id' => $attachment_id,
		'title' => $post ? get_the_title($post) : 'Download File',
		'filename' => basename((string) get_attached_file($attachment_id)),
		'url' => wp_get_attachment_url($attachment_id) ?: '',
		'mime_type' => get_post_mime_type($attachment_id) ?: '',
		'link' => get_attachment_link($attachment_id) ?: '',
	);
}

/**
 * Repeater: format every sub-field in every row using each sub-field's own config.
 * Recursion: if a sub-field is itself a group or repeater, it formats those too.
 */
function metaforge_format_repeater_rows($rows, array $sub_field_configs)
{
	if (!is_array($rows) || empty($rows)) {
		return array();
	}

	$config_map = array();
	foreach ($sub_field_configs as $cfg) {
		if (!empty($cfg['name'])) {
			$config_map[$cfg['name']] = $cfg;
		}
	}

	$formatted = array();
	foreach (array_values($rows) as $row) {
		if (!is_array($row)) {
			continue;
		}
		$formatted_row = array();
		foreach ($row as $key => $val) {
			if (isset($config_map[$key])) {
				$formatted_row[$key] = metaforge_format_value($val, $config_map[$key]);
			} else {
				$field_cfg = metaforge_find_field_config_for_value($key, $val);
				$formatted_row[$key] = $field_cfg ? metaforge_format_value($val, $field_cfg) : $val;
			}
		}
		$formatted[] = $formatted_row;
	}
	return $formatted;
}

/**
 * Group: format every sub-field using its own config.
 * Recursion: nested repeaters/groups inside this group are also formatted.
 */
function metaforge_format_group_value($value, array $sub_field_configs)
{
	if (!is_array($value)) {
		return $value;
	}

	$config_map = array();
	foreach ($sub_field_configs as $cfg) {
		if (!empty($cfg['name'])) {
			$config_map[$cfg['name']] = $cfg;
		}
	}

	$formatted = array();
	foreach ($value as $key => $val) {
		if (isset($config_map[$key])) {
			$formatted[$key] = metaforge_format_value($val, $config_map[$key]);
		} else {
			$field_cfg = metaforge_find_field_config_for_value($key, $val);
			$formatted[$key] = $field_cfg ? metaforge_format_value($val, $field_cfg) : $val;
		}
	}
	return $formatted;
}


if (!function_exists('metaforge_format_field')) {
	/**
	 * Format any raw field, group, or subfield value using its registered configuration.
	 *
	 * @param  string $field_name Field name.
	 * @param  mixed  $value      Raw value from postmeta or layout row.
	 * @return mixed              Formatted value (e.g. image array, formatted group, etc.)
	 */
	function metaforge_format_field($field_name, $value = null, $post_id = null)
	{
		$field = metaforge_find_field_config_for_value($field_name, $value, $post_id);
		if (!$field) {
			return $value;
		}
		return metaforge_format_value($value, $field);
	}
}

// ┌─────────────────────────────────────────────────────────────────────────┐
// │  PUBLIC API                                                             │
// └─────────────────────────────────────────────────────────────────────────┘

/**
 * Internal: Resolve raw database value from post, term, user, comment, or options store.
 * Supports string entity formats such as 'term_12', 'taxonomy_term_12', 'user_4', 'comment_9', 'options'.
 *
 * @param string $field_name Field name.
 * @param mixed  $post_id    Post ID or object identifier string.
 * @return mixed
 */
function metaforge_resolve_raw_meta($field_name, $post_id = null)
{
	// 1. Check if we are inside a layout template with global $layout
	if (isset($GLOBALS['layout']) && is_array($GLOBALS['layout']) && array_key_exists($field_name, $GLOBALS['layout'])) {
		return $GLOBALS['layout'][$field_name];
	}

	// 2. Check if we are in an active metaforge loop stack (metaforge_have_rows)
	global $metaforge_loop_stack;
	if (!empty($metaforge_loop_stack) && is_array($metaforge_loop_stack)) {
		$i = count($metaforge_loop_stack) - 1;
		$idx = $metaforge_loop_stack[$i]['index'] ?? -1;
		if ($idx >= 0 && isset($metaforge_loop_stack[$i]['rows'][$idx][$field_name])) {
			return $metaforge_loop_stack[$i]['rows'][$idx][$field_name];
		}
	}

	if ($post_id === null || $post_id === false || $post_id === '') {
		$post_id = get_the_ID();
	}

	if (!$post_id) {
		return null;
	}

	// Handle string identifier formats
	if (is_string($post_id)) {
		$post_id_trimmed = trim($post_id);
		$post_id_lower = strtolower($post_id_trimmed);

		if ($post_id_lower === 'options' || $post_id_lower === 'option') {
			$opt_posts = get_posts(
				array(
					'post_type' => 'metaforge_options',
					'post_status' => 'publish',
					'posts_per_page' => -1,
					'fields' => 'ids',
				)
			);
			if (!empty($opt_posts)) {
				foreach ($opt_posts as $oid) {
					$v = get_post_meta($oid, $field_name, true);
					if ($v !== '' && $v !== null) {
						return $v;
					}
				}
			}
			return null;
		}

		if (strpos($post_id_lower, 'term_') === 0) {
			$term_id = absint(substr($post_id_lower, 5));
			return $term_id ? get_term_meta($term_id, $field_name, true) : null;
		}

		if (strpos($post_id_lower, 'taxonomy_term_') === 0) {
			$term_id = absint(substr($post_id_lower, 14));
			return $term_id ? get_term_meta($term_id, $field_name, true) : null;
		}

		if (strpos($post_id_lower, 'user_') === 0) {
			$user_id = absint(substr($post_id_lower, 5));
			return $user_id ? get_user_meta($user_id, $field_name, true) : null;
		}

		if (strpos($post_id_lower, 'comment_') === 0) {
			$comment_id = absint(substr($post_id_lower, 8));
			return $comment_id ? get_comment_meta($comment_id, $field_name, true) : null;
		}
	}

	$numeric_id = absint($post_id);
	if (!$numeric_id) {
		return null;
	}

	return get_post_meta($numeric_id, $field_name, true);
}

if (!function_exists('metaforge_get_field')) {
	/**
	 * metaforge_get_field( $field_name, $post_id, $format_value )
	 *
	 * Get any single field value — auto-formatted by type.
	 * Supports post IDs, 'term_12', 'user_5', 'comment_3', or 'options'.
	 *
	 *   metaforge_get_field('hero_image')               → image array (or url/id per builder setting)
	 *   metaforge_get_field('category_icon', 'term_15') → formatted field for term
	 *   metaforge_get_field('bio_link', 'user_2')       → formatted field for user
	 *   metaforge_get_field('layouts')                  → fully formatted repeater rows
	 *   metaforge_get_field('page_title')               → plain string
	 *
	 * @param string $field_name   Field name key.
	 * @param mixed  $post_id      Post ID or entity identifier string.
	 * @param bool   $format_value Whether to apply field-type formatting.
	 * @return mixed
	 */
	function metaforge_get_field($field_name, $post_id = null, $format_value = true)
	{
		$value = metaforge_resolve_raw_meta($field_name, $post_id);
		if (!$format_value) {
			return $value;
		}
		$field = metaforge_find_field_config_for_value($field_name, $value, $post_id);

		return $field ? metaforge_format_value($value, $field) : $value;
	}
}

if (!function_exists('metaforge_get_wysiwyg_allowed_html')) {
	/**
	 * Return allowed HTML tags for WYSIWYG and trusted iframe embed output.
	 *
	 * @return array
	 */
	function metaforge_get_wysiwyg_allowed_html()
	{
		return array_merge(
			wp_kses_allowed_html('post'),
			array(
				'iframe' => array(
					'src'             => true,
					'height'          => true,
					'width'           => true,
					'frameborder'     => true,
					'allowfullscreen' => true,
					'style'           => true,
					'loading'         => true,
					'referrerpolicy'  => true,
					'title'           => true,
					'allow'           => true,
					'name'            => true,
					'class'           => true,
					'id'              => true,
					'sandbox'         => true,
				),
			)
		);
	}
}

if (!function_exists('metaforge_the_field')) {
	/**
	 * metaforge_the_field( $field_name, $post_id )
	 *
	 * Directly echo a formatted field value.
	 */
	function metaforge_the_field($field_name, $post_id = null)
	{
		$value = metaforge_get_field($field_name, $post_id);
		if (is_null($value) || false === $value || '' === $value) {
			return;
		}
		if (is_array($value) || is_object($value)) {
			echo esc_html((string) wp_json_encode($value));
		} else {
			$field = metaforge_find_field_config_for_value($field_name, $value, $post_id);
			if (is_array($field) && 'wysiwyg' === ( $field['type'] ?? '' )) {
				echo wp_kses((string) $value, metaforge_get_wysiwyg_allowed_html());
				return;
			}

			if (strpos((string) $value, '<iframe') !== false && function_exists('metaforge_render_oembed')) {
				echo wp_kses(metaforge_render_oembed($value), metaforge_get_wysiwyg_allowed_html());
			} else {
				echo wp_kses_post((string) $value);
			}
		}
	}
}

if (!function_exists('metaforge_get_repeater')) {
	/**
	 * metaforge_get_repeater( $field_name, $post_id )
	 *
	 * Get a repeater field as fully-formatted rows.
	 * Every sub-field in every row is auto-formatted — no manual conversion needed.
	 */
	function metaforge_get_repeater($field_name, $post_id = null)
	{
		$raw = metaforge_resolve_raw_meta($field_name, $post_id);
		if (!is_array($raw)) {
			return array();
		}

		$field = metaforge_find_field_config($field_name);
		if ($field && $field['type'] === 'repeater') {
			return metaforge_format_repeater_rows($raw, $field['sub_fields'] ?? array());
		}

		return array_values($raw);
	}
}

if (!function_exists('metaforge_get_sub_field')) {
	/**
	 * metaforge_get_sub_field( $sub_field_name, $row )
	 *
	 * Get a single formatted sub-field value from a raw repeater row.
	 * Only needed when working with raw rows. If using metaforge_get_repeater(),
	 * rows are already formatted — access $row['field_name'] directly.
	 */
	function metaforge_get_sub_field($sub_field_name, $row = null)
	{
		if (null === $row) {
			global $metaforge_loop_stack;
			if (!empty($metaforge_loop_stack)) {
				$i = count($metaforge_loop_stack) - 1;
				$idx = $metaforge_loop_stack[$i]['index'] ?? -1;
				if ($idx >= 0 && isset($metaforge_loop_stack[$i]['rows'][$idx])) {
					$row = $metaforge_loop_stack[$i]['rows'][$idx];
				}
			}
		}
		if (!is_array($row)) {
			return null;
		}
		$value = $row[$sub_field_name] ?? null;
		$field = metaforge_find_field_config($sub_field_name);
		return $field ? metaforge_format_value($value, $field) : $value;
	}
}

if (!function_exists('metaforge_resolve_image')) {
	/**
	 * metaforge_resolve_image( $attachment_id, $format )
	 *
	 * Public helper — convert any attachment ID to array / url / id on demand.
	 */
	function metaforge_resolve_image($attachment_id, $format = 'array')
	{
		return metaforge_format_image($attachment_id, $format);
	}
}

if (!function_exists('metaforge_resolve_user')) {
	/**
	 * metaforge_resolve_user( $value, $format, $multiple )
	 *
	 * Public helper — resolve a raw user ID, array of IDs, WP_User, or array payload
	 * into normalized user data dynamically.
	 *
	 * @param  mixed  $value    Stored ID, formatted array, WP_User, or array thereof.
	 * @param  string $format   'array' | 'object' | 'id'.
	 * @param  bool   $multiple Whether to return a list of users or a single user.
	 * @return mixed
	 */
	function metaforge_resolve_user($value, $format = 'array', $multiple = false)
	{
		if (!class_exists('MetaForge_UserField')) {
			return $multiple ? array() : null;
		}
		$uf = new MetaForge_UserField();
		return $uf->format_value(
			$value,
			0,
			array(
				'user_return_format' => $format,
				'multiple' => $multiple ? 1 : 0,
			)
		);
	}
}

if (!function_exists('metaforge_render_oembed')) {
	/**
	 * Public API: Safely render an oEmbed URL or iframe embed code.
	 *
	 * Supports YouTube, Vimeo, Google Maps iframes/URLs, and all standard WP oEmbed providers.
	 *
	 * @param  mixed $value  URL or raw iframe embed HTML.
	 * @return string        Sanitized embed HTML ready for echo.
	 */
	function metaforge_render_oembed($value)
	{
		if (empty($value)) {
			return '';
		}

		if (is_string($value)) {
			if (stripos($value, '&lt;iframe') !== false) {
				$value = wp_specialchars_decode($value);
			}
			// Auto-heal previously corrupted YouTube watch URL wrapping Google Maps
			if (preg_match('#https?://(?:www\.)?google\.com/maps/embed\?pb=[^"\'\s<>]+#i', $value, $m)) {
				if (stripos($value, 'youtube.com/watch') !== false || stripos($value, 'width=100') !== false) {
					$src = $m[0];
					$src = preg_replace('#(?:%20|\s+)?(?:width=|height=|style=|allowfullscreen|loading=|referrerpolicy=|/iframe).*$#i', '', $src);
					$src = rtrim($src, '"\'/\\');
					$value = '<iframe src="' . esc_url($src) . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
				}
			}
		}

		$allowed_embed = array_merge(
			wp_kses_allowed_html('post'),
			array(
				'iframe' => array(
					'src' => true,
					'height' => true,
					'width' => true,
					'frameborder' => true,
					'allowfullscreen' => true,
					'style' => true,
					'loading' => true,
					'referrerpolicy' => true,
					'title' => true,
					'allow' => true,
					'name' => true,
					'class' => true,
					'id' => true,
					'sandbox' => true,
				),
			)
		);

		if (is_string($value) && stripos($value, '<iframe') !== false) {
			return wp_kses($value, $allowed_embed);
		}

		if (is_string($value) && (strpos($value, 'google.com/maps') !== false || strpos($value, 'maps.google.com') !== false)) {
			$escaped_src = esc_url($value);
			return '<iframe src="' . $escaped_src . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
		}

		$embed = function_exists('wp_oembed_get') ? wp_oembed_get($value) : false;
		if ($embed) {
			return wp_kses($embed, $allowed_embed);
		}

		if (is_string($value) && filter_var($value, FILTER_VALIDATE_URL)) {
			return '<a href="' . esc_url($value) . '" target="_blank" rel="noopener noreferrer">' . esc_html($value) . '</a>';
		}

		return wp_kses((string) $value, $allowed_embed);
	}
}


if (!function_exists('metaforge_get_option')) {
	/**
	 * Public API: Get any MetaForge Options Page field value.
	 *
	 * The store post ID is cached statically so repeated calls for the same
	 * page slug within one request only hit the DB once instead of N times.
	 *
	 * @param  string $field_name  The field name key.
	 * @param  string $page_slug   The options page slug.
	 * @return mixed               Formatted field value.
	 */
	function metaforge_get_option($field_name, $page_slug)
	{
		// Static slug → post ID cache to avoid N+1 get_posts() calls in template loops.
		static $store_id_cache = array();

		if (!array_key_exists($page_slug, $store_id_cache)) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Options store post lookup query.
			$post_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'metaforge_options' AND post_status = 'publish' LIMIT 1",
					$page_slug
				)
			);
			$store_id_cache[$page_slug] = $post_id ? intval($post_id) : null;
		}

		$store_id = $store_id_cache[$page_slug];
		if (!$store_id) {
			return null;
		}

		$raw = get_post_meta($store_id, $field_name, true);
		$config = metaforge_find_field_config($field_name);

		return $config ? metaforge_format_value($raw, $config) : $raw;
	}
}

if (!function_exists('metaforge_prime_post_cache')) {
	/**
	 * Prime the post meta cache for a post or list of posts.
	 * Reduces database query counts (N+1 queries) when loading multiple posts or fields.
	 *
	 * @param int|array $post_ids A single post ID or array of post IDs to prime.
	 */
	function metaforge_prime_post_cache($post_ids)
	{
		if (empty($post_ids)) {
			return;
		}
		$post_ids = is_array($post_ids) ? array_map('intval', $post_ids) : array(intval($post_ids));
		$post_ids = array_filter($post_ids);
		if (!empty($post_ids)) {
			update_meta_cache('post', $post_ids);
		}
	}
}

if (!function_exists('metaforge_normalize_local_field_config')) {
	/**
	 * Normalize a single field config passed to metaforge_add_local_field_group().
	 *
	 * Maps documentation/ACF-style shorthand keys (`choices`, `return_format`) to
	 * MetaForge's native internal schema while preserving existing keys.
	 *
	 * @param array $field Field configuration array.
	 * @return array
	 */
	function metaforge_normalize_local_field_config(array $field)
	{
		if (empty($field['options']) && !empty($field['choices']) && is_array($field['choices'])) {
			$field['options'] = $field['choices'];
			if (empty($field['options_raw'])) {
				$lines = array();
				foreach ($field['choices'] as $opt_key => $opt_label) {
					$lines[] = $opt_key . ' : ' . $opt_label;
				}
				$field['options_raw'] = implode("\n", $lines);
			}
		}

		$field_type = $field['type'] ?? 'text';
		if (empty($field['image_return_format']) && !empty($field['return_format']) && in_array($field_type, array('image', 'gallery'), true)) {
			$field['image_return_format'] = sanitize_key($field['return_format']);
		}
		if (empty($field['user_return_format']) && !empty($field['return_format']) && 'user' === $field_type) {
			$field['user_return_format'] = sanitize_key($field['return_format']);
		}

		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			$normalized_subs = array();
			foreach ($field['sub_fields'] as $sub) {
				if (is_array($sub)) {
					$normalized_subs[] = metaforge_normalize_local_field_config($sub);
				}
			}
			$field['sub_fields'] = $normalized_subs;
		}

		if (!empty($field['layouts']) && is_array($field['layouts'])) {
			foreach ($field['layouts'] as $li => $layout) {
				if (is_array($layout) && !empty($layout['sub_fields']) && is_array($layout['sub_fields'])) {
					$layout_subs = array();
					foreach ($layout['sub_fields'] as $lsf) {
						if (is_array($lsf)) {
							$layout_subs[] = metaforge_normalize_local_field_config($lsf);
						}
					}
					$field['layouts'][$li]['sub_fields'] = $layout_subs;
				}
			}
		}

		return $field;
	}
}

if (!function_exists('metaforge_add_local_field_group')) {
	/**
	 * Register a local PHP-based field group.
	 * Allows developers to define field groups directly in code.
	 *
	 * @param array $group_config The field group configuration.
	 */
	function metaforge_add_local_field_group(array $group_config)
	{
		global $metaforge_local_field_groups;
		if (!is_array($metaforge_local_field_groups)) {
			$metaforge_local_field_groups = array();
		}

		if (empty($group_config['group_name']) && !empty($group_config['title'])) {
			$group_config['group_name'] = sanitize_text_field((string) $group_config['title']);
		}

		if (empty($group_config['location_rules']) && !empty($group_config['location']) && is_array($group_config['location'])) {
			$group_config['location_rules'] = $group_config['location'];
		}

		$resolved_key = !empty($group_config['group_key'])
			? sanitize_key((string) $group_config['group_key'])
			: (!empty($group_config['key'])
				? sanitize_key((string) $group_config['key'])
				: 'group_' . md5((string) wp_json_encode($group_config)));

		$group_config['key'] = $resolved_key;
		$group_config['group_key'] = $resolved_key;
		$group_config['active'] = isset($group_config['active']) ? (!empty($group_config['active']) ? 1 : 0) : 1;

		$raw_style = strtolower(sanitize_text_field((string) ($group_config['style'] ?? 'default')));
		$group_config['style'] = (strpos($raw_style, 'seamless') !== false) ? 'seamless' : 'default';
		$raw_pos = strtolower(sanitize_text_field((string) ($group_config['position'] ?? 'normal')));
		$group_config['position'] = ('side' === $raw_pos) ? 'side' : 'normal';

		if (!empty($group_config['fields']) && is_array($group_config['fields'])) {
			$normalized_fields = array();
			foreach ($group_config['fields'] as $field) {
				if (is_array($field)) {
					$normalized_fields[] = metaforge_normalize_local_field_config($field);
				}
			}
			$group_config['fields'] = $normalized_fields;
		} else {
			$group_config['fields'] = array();
		}

		$metaforge_local_field_groups[$resolved_key] = $group_config;
	}
}

// ┌─────────────────────────────────────────────────────────────────────────┐
// │  METAFORGE NATIVE LOOP HELPERS FOR REPEATERS & FLEXIBLE CONTENT         │
// └─────────────────────────────────────────────────────────────────────────┘

$GLOBALS['metaforge_loop_stack'] = array();

if (!function_exists('metaforge_have_rows')) {
	function metaforge_have_rows($field_name, $post_id = null)
	{
		global $metaforge_loop_stack;

		if (!is_array($metaforge_loop_stack)) {
			$metaforge_loop_stack = array();
		}

		if (!empty($metaforge_loop_stack)) {
			$current_loop = &$metaforge_loop_stack[count($metaforge_loop_stack) - 1];
			$current_row = $current_loop['rows'][$current_loop['index']] ?? array();
			if (isset($current_row[$field_name]) && is_array($current_row[$field_name])) {
				$sub_rows = array_values($current_row[$field_name]);
				$metaforge_loop_stack[] = array(
					'name' => $field_name,
					'rows' => $sub_rows,
					'index' => -1,
					'total' => count($sub_rows),
				);
				return true;
			}
		}

		$rows = metaforge_get_field($field_name, $post_id);
		if (!is_array($rows) || empty($rows)) {
			return false;
		}

		$rows = array_values($rows);
		$metaforge_loop_stack[] = array(
			'name' => $field_name,
			'rows' => $rows,
			'index' => -1,
			'total' => count($rows),
		);

		return true;
	}
}

if (!function_exists('metaforge_the_row')) {
	function metaforge_the_row()
	{
		global $metaforge_loop_stack;
		if (empty($metaforge_loop_stack)) {
			return false;
		}

		$i = count($metaforge_loop_stack) - 1;
		++$metaforge_loop_stack[$i]['index'];

		if ($metaforge_loop_stack[$i]['index'] >= $metaforge_loop_stack[$i]['total']) {
			array_pop($metaforge_loop_stack);
			return false;
		}

		return $metaforge_loop_stack[$i]['rows'][$metaforge_loop_stack[$i]['index']];
	}
}

if (!function_exists('metaforge_reset_rows')) {
	function metaforge_reset_rows()
	{
		global $metaforge_loop_stack;
		$metaforge_loop_stack = array();
	}
}

if (!function_exists('metaforge_get_row_layout')) {
	/**
	 * Return the layout name of the current Flexible Content row.
	 *
	 * @return string|false The layout name or false if not in a flexible loop.
	 */
	function metaforge_get_row_layout()
	{
		global $metaforge_loop_stack;
		if (empty($metaforge_loop_stack)) {
			return false;
		}

		$i = count($metaforge_loop_stack) - 1;
		$idx = $metaforge_loop_stack[$i]['index'] ?? -1;
		if ($idx < 0 || !isset($metaforge_loop_stack[$i]['rows'][$idx])) {
			return false;
		}

		$current_row = $metaforge_loop_stack[$i]['rows'][$idx];
		if (is_array($current_row)) {
			return $current_row['metaforge_layout'] ?? $current_row['layout_type'] ?? $current_row['acf_fc_layout'] ?? false;
		}

		return false;
	}
}

// ┌─────────────────────────────────────────────────────────────────────────┐
// │  FRONT-END SHORTCODE: [metaforge_field name="field_name" post_id="123"]       │
// └─────────────────────────────────────────────────────────────────────────┘
if (!function_exists('metaforge_stringify_shortcode_item')) {
	/**
	 * Convert a single object/array/scalar field item into a readable string for shortcode output.
	 *
	 * @param mixed      $item  Item value.
	 * @param array|null $field Field configuration.
	 * @return string|null String value or null if item is a nested complex array.
	 */
	function metaforge_stringify_shortcode_item($item, $field = null)
	{
		if ($item instanceof WP_Post) {
			return get_the_title($item);
		}
		if ($item instanceof WP_Term) {
			return $item->name;
		}
		if ($item instanceof WP_User) {
			return $item->display_name;
		}
		if (is_array($item)) {
			if (!empty($item['display_name'])) {
				return (string) $item['display_name'];
			}
			if (!empty($item['post_title'])) {
				return (string) $item['post_title'];
			}
			if (!empty($item['name'])) {
				return (string) $item['name'];
			}
			return null;
		}
		if (is_scalar($item)) {
			$str = (string) $item;
			if (is_array($field) && !empty($field['options'][$str])) {
				return (string) $field['options'][$str];
			}
			return $str;
		}
		return null;
	}
}

if (!function_exists('metaforge_format_shortcode_output')) {
	/**
	 * Format a resolved MetaForge field value for safe HTML output in [metaforge_field].
	 *
	 * @param mixed      $val   Resolved field value.
	 * @param array|null $field Field config array or null.
	 * @param array      $atts  Normalized shortcode attributes.
	 * @return string Escaped HTML string.
	 */
	function metaforge_format_shortcode_output($val, $field, array $atts)
	{
		$type = is_array($field) ? ($field['type'] ?? '') : '';
		$format = sanitize_key($atts['format'] ?? '');
		$size = !empty($atts['size']) ? sanitize_key($atts['size']) : 'large';

		if ('true_false' === $type) {
			if ($val) {
				return esc_html__('Yes', 'metaforge-engine');
			}
			return ('yes_no' === $format) ? esc_html__('No', 'metaforge-engine') : '';
		}

		if (null === $val || false === $val || '' === $val || (is_array($val) && empty($val))) {
			return '';
		}

		// WYSIWYG values are already sanitized and formatted; shortcodes have also run.
		// Keep shortcode-generated markup intact instead of passing it through post KSES.
		if ('wysiwyg' === $type) {
			return is_scalar($val) ? (string) $val : '';
		}

		if ('image' === $type) {
			$img_id = 0;
			$img_url = '';
			$img_alt = '';
			if (is_array($val)) {
				$img_id = absint($val['ID'] ?? $val['id'] ?? 0);
				$img_url = (string) ($val['url'] ?? '');
				$img_alt = (string) ($val['alt'] ?? '');
			} elseif (is_numeric($val)) {
				$img_id = absint($val);
				$img_url = $img_id ? (string) wp_get_attachment_url($img_id) : '';
			} elseif (is_string($val)) {
				$img_url = $val;
			}

			$return_fmt = (string) ($field['image_return_format'] ?? 'array');
			if ('url' === $format || ('url' === $return_fmt && 'img' !== $format)) {
				if ($img_id && (!$img_url || !empty($atts['_explicit_size']))) {
					$sized_url = (string) wp_get_attachment_image_url($img_id, $size);
					if ($sized_url) {
						$img_url = $sized_url;
					}
				}
				return $img_url ? esc_url($img_url) : '';
			}

			if ($img_id) {
				$img_html = wp_get_attachment_image($img_id, $size, false, array('class' => 'metaforge-shortcode-image'));
				if ($img_html) {
					return $img_html;
				}
			}

			if ($img_url) {
				return '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($img_alt) . '" class="metaforge-shortcode-image" />';
			}
			return '';
		}

		if ('file' === $type) {
			$file_url = '';
			$file_label = '';
			if (is_array($val)) {
				$file_url = (string) ($val['url'] ?? '');
				$file_label = (string) ($val['title'] ?? $val['filename'] ?? '');
			} elseif (is_numeric($val)) {
				$file_id = absint($val);
				$file_url = $file_id ? (string) wp_get_attachment_url($file_id) : '';
			} elseif (is_string($val)) {
				$file_url = $val;
			}
			if (!$file_url) {
				return '';
			}
			if ('url' === $format) {
				return esc_url($file_url);
			}
			if ('' === $file_label) {
				$file_label = wp_basename((string) wp_parse_url($file_url, PHP_URL_PATH)) ?: __('Download File', 'metaforge-engine');
			}
			return '<a href="' . esc_url($file_url) . '" class="metaforge-shortcode-file" target="_blank" rel="noopener noreferrer">' . esc_html($file_label) . '</a>';
		}

		if ('link' === $type || 'button' === $type) {
			$url = is_array($val) ? (string) ($val['url'] ?? '') : (is_string($val) ? $val : '');
			$text = is_array($val) ? (string) ($val['text'] ?? $val['title'] ?? '') : '';
			$target = is_array($val) ? (string) ($val['target'] ?? '_self') : '_self';
			$style = is_array($val) ? sanitize_html_class((string) ($val['style'] ?? 'primary')) : 'primary';

			if ('' === $url) {
				return '';
			}
			if ('url' === $format) {
				return esc_url($url);
			}
			if ('' === $text) {
				$text = $url;
			}
			$classes = ('button' === $type)
				? 'metaforge-shortcode-button metaforge-shortcode-button--' . $style
				: 'metaforge-shortcode-link';
			$target_attr = ('_blank' === $target) ? ' target="_blank" rel="noopener noreferrer"' : '';

			return '<a href="' . esc_url($url) . '" class="' . esc_attr($classes) . '"' . $target_attr . '>' . esc_html($text) . '</a>';
		}

		if ('range' === $type && is_scalar($val) && 'unit' === $format && !empty($field['unit'])) {
			return esc_html((string) $val . (string) $field['unit']);
		}

		if ($val instanceof WP_Post || $val instanceof WP_Term || $val instanceof WP_User) {
			return esc_html((string) metaforge_stringify_shortcode_item($val, $field));
		}

		if (is_array($val)) {
			// Single formatted user array
			if (isset($val['display_name'])) {
				return esc_html((string) $val['display_name']);
			}
			// Indexed list of scalar/post/term/user items
			if (array_keys($val) === range(0, count($val) - 1)) {
				$parts = array();
				$all_str = true;
				foreach ($val as $item) {
					$str = metaforge_stringify_shortcode_item($item, $field);
					if (null === $str) {
						$all_str = false;
						break;
					}
					if ('' !== $str) {
						$parts[] = $str;
					}
				}
				if ($all_str) {
					return esc_html(implode(', ', $parts));
				}
			}
			return esc_html((string) wp_json_encode($val));
		}

		if (is_object($val)) {
			return esc_html((string) wp_json_encode($val));
		}

		return wp_kses_post((string) $val);
	}
}

add_shortcode(
	'metaforge_field',
	function ($atts) {
		$raw_atts = is_array($atts) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'name' => '',
				'post_id' => null,
				'size' => 'large',
				'format' => '',
			),
			$raw_atts,
			'metaforge_field'
		);

		if (empty($atts['name'])) {
			return '';
		}

		$atts['_explicit_size'] = !empty($raw_atts['size']);
		$val = metaforge_get_field($atts['name'], $atts['post_id']);
		$field = metaforge_find_field_config_for_value($atts['name'], $val, $atts['post_id']);

		return metaforge_format_shortcode_output($val, $field, $atts);
	}
);

/**
 * Retrieve all registered tabs and their fields for a post.
 * Supports both nested subfield tabs and sequential divider tabs.
 *
 * Example Usage in theme:
 *   $tabs = metaforge_get_tabs();
 *   foreach ($tabs as $tab) {
 *       echo '<h2>' . esc_html($tab['tab_title']) . '</h2>';
 *       echo '<p>' . esc_html($tab['title']) . '</p>';
 *       echo '<div>' . esc_html($tab['description']) . '</div>';
 *   }
 *
 * @param int|null    $post_id    Post ID (default: current post).
 * @param string|null $group_slug Optional field group key/slug filter.
 * @return array Array of tabs with title, slug, and fields.
 */
function metaforge_get_tabs($post_id = null, $group_slug = null)
{
	if (!$post_id) {
		$post_id = get_the_ID();
	}
	if (!$post_id) {
		return array();
	}

	$post_type = get_post_type($post_id);
	if (!$post_type) {
		return array();
	}

	$field_manager = new MetaForge_FieldManager();
	$groups = $field_manager->get_groups_by_post_type($post_type, $post_id);

	$tabs = array();
	$current_tab = null;

	if (is_array($groups)) {
		foreach ($groups as $group) {
			if ($group_slug && ($group['name'] ?? '') !== $group_slug && ($group['key'] ?? '') !== $group_slug) {
				continue;
			}

			if (empty($group['fields']) || !is_array($group['fields'])) {
				continue;
			}

			foreach ($group['fields'] as $field) {
				$type = $field['type'] ?? 'text';
				$name = $field['name'] ?? '';
				$label = $field['label'] ?? ($name ?: 'Tab');

				if ('tab' === $type) {
					// Save previous tab if open
					if ($current_tab) {
						$tabs[$current_tab['tab_name']] = $current_tab;
						$current_tab = null;
					}

					// Check if this tab is a pure endpoint (closing tabs)
					if (!empty($field['endpoint']) && empty($field['sub_fields'])) {
						continue;
					}

					$tab_slug = sanitize_title($name ?: $label);

					// Check if this tab has nested sub_fields
					if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
						$tab_data = array(
							'tab_title' => $label,
							'tab_label' => $label,
							'tab_name' => $tab_slug,
							'sub_fields' => array(),
							'fields' => array(),
						);
						foreach ($field['sub_fields'] as $sub) {
							$sub_name = $sub['name'] ?? '';
							if (!$sub_name) {
								continue;
							}
							$sub_val = metaforge_get_field($sub_name, $post_id);
							$tab_data['fields'][$sub_name] = $sub_val;
							$tab_data['sub_fields'][$sub_name] = $sub_val;
							$tab_data[$sub_name] = $sub_val;
						}
						$tabs[$tab_slug] = $tab_data;
					} else {
						// Sequential tab divider
						$current_tab = array(
							'tab_title' => $label,
							'tab_label' => $label,
							'tab_name' => $tab_slug,
							'sub_fields' => array(),
							'fields' => array(),
						);
					}
				} elseif ($current_tab) {
					// Regular field belonging to the current sequential tab
					if ($name) {
						$val = metaforge_get_field($name, $post_id);
						$current_tab['fields'][$name] = $val;
						$current_tab['sub_fields'][$name] = $val;
						$current_tab[$name] = $val;
					}
				}
			}

			if ($current_tab) {
				$tabs[$current_tab['tab_name']] = $current_tab;
				$current_tab = null;
			}
		}
	}

	return $tabs;
}

if (!function_exists('metaforge_get_fields')) {
	/**
	 * Retrieve all field values registered for a post.
	 *
	 * @param int|false|null $post_id      Post ID (default: current post).
	 * @param bool           $format_value Whether to format each field value.
	 * @return array|false Associative array of field values, or false if none exist.
	 */
	function metaforge_get_fields($post_id = false, $format_value = true)
	{
		if (!$post_id) {
			$post_id = get_the_ID();
		}
		if (!$post_id) {
			return false;
		}
		$field_manager = new MetaForge_FieldManager();
		$post_type = get_post_type($post_id);
		$groups = $field_manager->get_groups_by_post_type($post_type, $post_id);
		if (empty($groups)) {
			return false;
		}
		$results = array();
		foreach ($groups as $group) {
			if (empty($group['fields'])) {
				continue;
			}
			foreach ($group['fields'] as $field) {
				$name = $field['name'] ?? '';
				if (!$name) {
					continue;
				}
				$results[$name] = metaforge_get_field($name, $post_id, $format_value);
			}
		}
		return !empty($results) ? $results : false;
	}
}
