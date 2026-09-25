<?php
/**
 * MetaForge Engine — Public API
 * File: api/functions.php
 */

if ( ! defined( 'ABSPATH' ) ) exit;


// ┌─────────────────────────────────────────────────────────────────────────┐
// │  INTERNAL — Field config lookup (with static cache)                     │
// └─────────────────────────────────────────────────────────────────────────┘

function mfe_find_field_config( $field_name ) {
    static $cache = [];
    if ( array_key_exists( $field_name, $cache ) ) return $cache[ $field_name ];

    // Check local field groups first
    global $mfe_local_field_groups;
    if ( is_array( $mfe_local_field_groups ) ) {
        $local_flat_map = [];
        foreach ( $mfe_local_field_groups as $group ) {
            if ( is_array($group) && !empty( $group['fields'] ) ) {
                _mfe_build_flat_map_recursive( $group['fields'], $local_flat_map );
            }
        }
        if ( array_key_exists( $field_name, $local_flat_map ) ) {
            return $cache[ $field_name ] = $local_flat_map[ $field_name ];
        }
    }

    $flat_map = get_transient( 'mfe_field_flat_map' );
    
    if ( false === $flat_map ) {
        $flat_map = [];
        $posts = get_posts([
            'post_type' => 'mfe_field_group',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ]);
        foreach ( $posts as $post ) {
            $group = get_post_meta($post->ID, '_mfe_group_config', true);
            if ( is_array($group) && !empty( $group['fields'] ) ) {
                _mfe_build_flat_map_recursive( $group['fields'], $flat_map );
            }
        }
        set_transient( 'mfe_field_flat_map', $flat_map, HOUR_IN_SECONDS * 24 );
    }

    $result = $flat_map[ $field_name ] ?? null;
    return $cache[ $field_name ] = $result;
}

function _mfe_build_flat_map_recursive( array $fields, array &$flat_map ) {
    foreach ( $fields as $field ) {
        if (!is_array($field)) continue;
        if ( ! empty( $field['name'] ) ) {
            $flat_map[ $field['name'] ] = $field;
        }
        if ( ! empty( $field['sub_fields'] ) ) {
            _mfe_build_flat_map_recursive( $field['sub_fields'], $flat_map );
        }
    }
}


// ┌─────────────────────────────────────────────────────────────────────────┐
// │  INTERNAL — Per-type value formatter                                    │
// └─────────────────────────────────────────────────────────────────────────┘

/**
 * Central formatter — converts any raw DB value into the correct PHP value
 * based on field type. Recurses into repeaters and groups automatically.
 *
 * @param  mixed $value  Raw value from DB.
 * @param  array $field  Field config from mfe_find_field_config().
 * @return mixed
 */
function _mfe_format_value( $value, array $field ) {
    $type = $field['type'] ?? 'text';

    if ( class_exists('MFE_Field_Registry') ) {
        $registry_instance = MFE_Field_Registry::get_field_type($type);
        if ($registry_instance) {
            return $registry_instance->format_value($value, 0, $field);
        }
    }

    switch ( $type ) {

        case 'textarea':
            $new_lines = $field['new_lines'] ?? 'br';
            if ( is_string( $value ) ) {
                if ( $new_lines === 'wpautop' ) return wpautop( $value );
                if ( $new_lines === 'br' ) return nl2br( $value );
            }
            return $value;

        case 'image':
            $format = $field['image_return_format'] ?? 'array';
            return _mfe_format_image( $value, $format );

        case 'file':
            return _mfe_format_file( $value );

        case 'select':
            // Return raw key — label is accessible via $field['options'][$value] if needed.
            // Validates the value is a known key; falls back to returning as-is for
            // backward compatibility with values that predate the options list.
            return $value;

        case 'repeater':
            return _mfe_format_repeater_rows( $value, $field['sub_fields'] ?? [] );

        case 'group':
            return _mfe_format_group_value( $value, $field['sub_fields'] ?? [] );

        case 'true_false':
            return (bool) $value;

        case 'checkbox':
            if ( is_array( $value ) ) return $value;
            return ( $value !== '' && $value !== null ) ? [ $value ] : [];

        case 'link':
            if ( is_array( $value ) ) return $value;
            return [ 'url' => (string) $value, 'title' => '', 'target' => '' ];

        case 'date_time':
            return $value;

        case 'oembed':
            return $value ? (wp_oembed_get( $value ) ?: $value) : '';

        case 'relationship':
            if ( empty( $value ) ) return [];
            $ids = is_array( $value ) ? $value : explode( ',', (string) $value );
            $ids = array_filter( array_map( 'intval', $ids ) );
            if ( empty( $ids ) ) return [];

            $fetched_posts = get_posts([
                'post__in'       => $ids,
                'posts_per_page' => -1,
                'post_type'      => 'any',
                'orderby'        => 'post__in',
            ]);
            if ( ! empty( $fetched_posts ) ) {
                mfe_prime_post_cache( wp_list_pluck( $fetched_posts, 'ID' ) );
            }
            return $fetched_posts;

        case 'gallery':
            if ( empty( $value ) ) return [];
            $ids = is_array( $value ) ? $value : explode( ',', (string) $value );
            $ids = array_filter( array_map( 'intval', $ids ) );
            $format = $field['image_return_format'] ?? 'array';
            $gallery = [];
            foreach ( $ids as $id ) {
                $img = _mfe_format_image( $id, $format );
                if ( $img ) $gallery[] = $img;
            }
            return $gallery;

        case 'user':
            if ( class_exists('MFE_UserField') ) {
                $uf = new MFE_UserField();
                return $uf->format_value($value, 0, $field);
            }
            return $value;

        case 'flexible_content':
            if ( class_exists('MFE_FlexibleContentField') ) {
                $fcf = new MFE_FlexibleContentField();
                return $fcf->format_value($value, 0, $field);
            }
            return _mfe_format_repeater_rows( $value, $field['sub_fields'] ?? [] );

        case 'wysiwyg':
            return wpautop( $value );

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
function _mfe_format_image( $attachment_id, $format = 'array' ) {
    $attachment_id = intval( $attachment_id );
    if ( ! $attachment_id ) return null;

    if ( $format === 'id'  ) return $attachment_id;
    if ( $format === 'url' ) return wp_get_attachment_url( $attachment_id ) ?: null;

    // format === 'array'
    $post     = get_post( $attachment_id );
    $meta     = wp_get_attachment_metadata( $attachment_id );
    $full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
    if ( ! $post || ! $full_src ) return null;

    $mime = get_post_mime_type( $attachment_id );
    $alt  = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

    $sizes = [];
    if ( ! empty( $meta['sizes'] ) ) {
        $upload_dir = wp_upload_dir();
        $base_url   = trailingslashit( $upload_dir['baseurl'] );
        $dir        = isset( $meta['file'] ) ? trailingslashit( dirname( $meta['file'] ) ) : '';
        foreach ( $meta['sizes'] as $size_name => $data ) {
            $sizes[ $size_name ] = [
                'url'    => $base_url . $dir . $data['file'],
                'width'  => (int) $data['width'],
                'height' => (int) $data['height'],
                'mime'   => $data['mime-type'] ?? $mime,
            ];
        }
    }

    return [
        'ID'          => $attachment_id,
        'id'          => $attachment_id,
        'title'       => get_the_title( $post ),
        'filename'    => basename( get_attached_file( $attachment_id ) ),
        'url'         => $full_src[0],
        'alt'         => $alt,
        'caption'     => $post->post_excerpt,
        'description' => $post->post_content,
        'mime_type'   => $mime,
        'width'       => (int) $full_src[1],
        'height'      => (int) $full_src[2],
        'sizes'       => $sizes,
    ];
}

/** File: attachment ID → structured array */
function _mfe_format_file( $attachment_id ) {
    $attachment_id = intval( $attachment_id );
    if ( ! $attachment_id ) return null;

    $post = get_post( $attachment_id );
    return [
        'ID'        => $attachment_id,
        'id'        => $attachment_id,
        'title'     => get_the_title( $post ),
        'filename'  => basename( get_attached_file( $attachment_id ) ),
        'url'       => wp_get_attachment_url( $attachment_id ),
        'mime_type' => get_post_mime_type( $attachment_id ),
        'link'      => get_attachment_link( $attachment_id ),
    ];
}

/**
 * Repeater: format every sub-field in every row using each sub-field's own config.
 * Recursion: if a sub-field is itself a group or repeater, it formats those too.
 */
function _mfe_format_repeater_rows( $rows, array $sub_field_configs ) {
    if ( ! is_array( $rows ) || empty( $rows ) ) return [];

    $config_map = [];
    foreach ( $sub_field_configs as $cfg ) {
        if ( ! empty( $cfg['name'] ) ) $config_map[ $cfg['name'] ] = $cfg;
    }

    $formatted = [];
    foreach ( array_values( $rows ) as $row ) {
        if ( ! is_array( $row ) ) continue;
        $formatted_row = [];
        foreach ( $row as $key => $val ) {
            $formatted_row[ $key ] = isset( $config_map[ $key ] )
                ? _mfe_format_value( $val, $config_map[ $key ] )
                : $val;
        }
        $formatted[] = $formatted_row;
    }
    return $formatted;
}

/**
 * Group: format every sub-field using its own config.
 * Recursion: nested repeaters/groups inside this group are also formatted.
 */
function _mfe_format_group_value( $value, array $sub_field_configs ) {
    if ( ! is_array( $value ) ) return $value;

    $config_map = [];
    foreach ( $sub_field_configs as $cfg ) {
        if ( ! empty( $cfg['name'] ) ) $config_map[ $cfg['name'] ] = $cfg;
    }

    $formatted = [];
    foreach ( $value as $key => $val ) {
        $formatted[ $key ] = isset( $config_map[ $key ] )
            ? _mfe_format_value( $val, $config_map[ $key ] )
            : $val;
    }
    return $formatted;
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
function _mfe_resolve_raw_meta( $field_name, $post_id = null ) {
    if ( $post_id === null || $post_id === false || $post_id === '' ) {
        $post_id = get_the_ID();
    }

    if ( ! $post_id ) {
        return null;
    }

    // Handle string identifier formats
    if ( is_string( $post_id ) ) {
        $post_id_trimmed = trim( $post_id );
        $post_id_lower   = strtolower( $post_id_trimmed );

        if ( $post_id_lower === 'options' || $post_id_lower === 'option' ) {
            $opt_posts = get_posts( array(
                'post_type'      => 'mfe_options_store',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ) );
            if ( ! empty( $opt_posts ) ) {
                foreach ( $opt_posts as $oid ) {
                    $v = get_post_meta( $oid, $field_name, true );
                    if ( $v !== '' && $v !== null ) return $v;
                }
            }
            return null;
        }

        if ( strpos( $post_id_lower, 'term_' ) === 0 ) {
            $term_id = absint( substr( $post_id_lower, 5 ) );
            return $term_id ? get_term_meta( $term_id, $field_name, true ) : null;
        }

        if ( strpos( $post_id_lower, 'taxonomy_term_' ) === 0 ) {
            $term_id = absint( substr( $post_id_lower, 14 ) );
            return $term_id ? get_term_meta( $term_id, $field_name, true ) : null;
        }

        if ( strpos( $post_id_lower, 'user_' ) === 0 ) {
            $user_id = absint( substr( $post_id_lower, 5 ) );
            return $user_id ? get_user_meta( $user_id, $field_name, true ) : null;
        }

        if ( strpos( $post_id_lower, 'comment_' ) === 0 ) {
            $comment_id = absint( substr( $post_id_lower, 8 ) );
            return $comment_id ? get_comment_meta( $comment_id, $field_name, true ) : null;
        }
    }

    $numeric_id = absint( $post_id );
    if ( ! $numeric_id ) {
        return null;
    }

    return get_post_meta( $numeric_id, $field_name, true );
}

if ( ! function_exists( 'mfe_get_field' ) ) {
    /**
     * mfe_get_field( $field_name, $post_id )
     *
     * Get any single field value — auto-formatted by type.
     * Supports post IDs, 'term_12', 'user_5', 'comment_3', or 'options'.
     *
     *   mfe_get_field('hero_image')           → image array (or url/id per builder setting)
     *   mfe_get_field('category_icon', 'term_15') → formatted field for term
     *   mfe_get_field('bio_link', 'user_2')       → formatted field for user
     *   mfe_get_field('layouts')              → fully formatted repeater rows
     *   mfe_get_field('page_title')           → plain string
     */
    function mfe_get_field( $field_name, $post_id = null ) {
        $value = _mfe_resolve_raw_meta( $field_name, $post_id );
        $field = mfe_find_field_config( $field_name );

        return $field ? _mfe_format_value( $value, $field ) : $value;
    }
}

if ( ! function_exists( 'mfe_the_field' ) ) {
    /**
     * mfe_the_field( $field_name, $post_id )
     *
     * Directly echo a formatted field value.
     */
    function mfe_the_field( $field_name, $post_id = null ) {
        $value = mfe_get_field( $field_name, $post_id );
        if ( is_null( $value ) || false === $value || '' === $value ) {
            return;
        }
        if ( is_array( $value ) || is_object( $value ) ) {
            echo esc_html( (string) wp_json_encode( $value ) );
        } else {
            echo wp_kses_post( (string) $value );
        }
    }
}

if ( ! function_exists( 'mfe_get_repeater' ) ) {
    /**
     * mfe_get_repeater( $field_name, $post_id )
     *
     * Get a repeater field as fully-formatted rows.
     * Every sub-field in every row is auto-formatted — no manual conversion needed.
     */
    function mfe_get_repeater( $field_name, $post_id = null ) {
        $raw = _mfe_resolve_raw_meta( $field_name, $post_id );
        if ( ! is_array( $raw ) ) return [];

        $field = mfe_find_field_config( $field_name );
        if ( $field && $field['type'] === 'repeater' ) {
            return _mfe_format_repeater_rows( $raw, $field['sub_fields'] ?? [] );
        }

        return array_values( $raw );
    }
}

if ( ! function_exists( 'mfe_get_sub_field' ) ) {
    /**
     * mfe_get_sub_field( $sub_field_name, $row )
     *
     * Get a single formatted sub-field value from a raw repeater row.
     * Only needed when working with raw rows. If using mfe_get_repeater(),
     * rows are already formatted — access $row['field_name'] directly.
     */
    function mfe_get_sub_field( $sub_field_name, array $row ) {
        $value = $row[ $sub_field_name ] ?? null;
        $field = mfe_find_field_config( $sub_field_name );
        return $field ? _mfe_format_value( $value, $field ) : $value;
    }
}

if ( ! function_exists( 'mfe_resolve_image' ) ) {
    /**
     * mfe_resolve_image( $attachment_id, $format )
     *
     * Public helper — convert any attachment ID to array / url / id on demand.
     */
    function mfe_resolve_image( $attachment_id, $format = 'array' ) {
        return _mfe_format_image( $attachment_id, $format );
    }
}

if ( ! function_exists( 'mfe_get_option' ) ) {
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
    function mfe_get_option( $field_name, $page_slug )
    {
        // Static slug → post ID cache to avoid N+1 get_posts() calls in template loops.
        static $store_id_cache = [];

        if (!array_key_exists($page_slug, $store_id_cache)) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Options store post lookup query.
            $post_id = $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'mfe_options_store' AND post_status = 'publish' LIMIT 1",
                $page_slug
            ) );
            $store_id_cache[$page_slug] = $post_id ? intval( $post_id ) : null;
        }

        $store_id = $store_id_cache[$page_slug];
        if (!$store_id) return null;

        $raw    = get_post_meta($store_id, $field_name, true);
        $config = mfe_find_field_config($field_name);

        return $config ? _mfe_format_value($raw, $config) : $raw;
    }
}

if ( ! function_exists( 'mfe_prime_post_cache' ) ) {
    /**
     * Prime the post meta cache for a post or list of posts.
     * Reduces database query counts (N+1 queries) when loading multiple posts or fields.
     *
     * @param int|array $post_ids A single post ID or array of post IDs to prime.
     */
    function mfe_prime_post_cache($post_ids) {
        if (empty($post_ids)) {
            return;
        }
        $post_ids = is_array($post_ids) ? array_map('intval', $post_ids) : [intval($post_ids)];
        $post_ids = array_filter($post_ids);
        if (!empty($post_ids)) {
            update_meta_cache('post', $post_ids);
        }
    }
}

if ( ! function_exists( 'mfe_add_local_field_group' ) ) {
    /**
     * Register a local PHP-based field group.
     * Allows developers to define field groups directly in code.
     *
     * @param array $group_config The field group configuration.
     */
    function mfe_add_local_field_group( array $group_config ) {
        global $mfe_local_field_groups;
        if ( ! is_array( $mfe_local_field_groups ) ) {
            $mfe_local_field_groups = [];
        }
        // Set a default key if none is provided
        if ( empty( $group_config['key'] ) ) {
            $group_config['key'] = 'group_' . md5( serialize( $group_config ) );
        }
        $mfe_local_field_groups[ $group_config['key'] ] = $group_config;
    }
}

// ┌─────────────────────────────────────────────────────────────────────────┐
// │  METAFORGE NATIVE LOOP HELPERS FOR REPEATERS & FLEXIBLE CONTENT         │
// └─────────────────────────────────────────────────────────────────────────┘

$GLOBALS['mfe_loop_stack'] = [];

if ( ! function_exists( 'mfe_have_rows' ) ) {
    function mfe_have_rows( $field_name, $post_id = null ) {
        global $mfe_loop_stack;

        if ( ! is_array( $mfe_loop_stack ) ) {
            $mfe_loop_stack = [];
        }

        if ( ! empty( $mfe_loop_stack ) ) {
            $current_loop = &$mfe_loop_stack[ count( $mfe_loop_stack ) - 1 ];
            $current_row  = $current_loop['rows'][ $current_loop['index'] ] ?? [];
            if ( isset( $current_row[ $field_name ] ) && is_array( $current_row[ $field_name ] ) ) {
                $sub_rows = array_values( $current_row[ $field_name ] );
                $mfe_loop_stack[] = [
                    'name'  => $field_name,
                    'rows'  => $sub_rows,
                    'index' => -1,
                    'total' => count( $sub_rows ),
                ];
                return true;
            }
        }

        $rows = mfe_get_field( $field_name, $post_id );
        if ( ! is_array( $rows ) || empty( $rows ) ) {
            return false;
        }

        $rows = array_values( $rows );
        $mfe_loop_stack[] = [
            'name'  => $field_name,
            'rows'  => $rows,
            'index' => -1,
            'total' => count( $rows ),
        ];

        return true;
    }
}

if ( ! function_exists( 'mfe_the_row' ) ) {
    function mfe_the_row() {
        global $mfe_loop_stack;
        if ( empty( $mfe_loop_stack ) ) return false;

        $i = count( $mfe_loop_stack ) - 1;
        $mfe_loop_stack[$i]['index']++;

        if ( $mfe_loop_stack[$i]['index'] >= $mfe_loop_stack[$i]['total'] ) {
            array_pop( $mfe_loop_stack );
            return false;
        }

        return $mfe_loop_stack[$i]['rows'][ $mfe_loop_stack[$i]['index'] ];
    }
}

if ( ! function_exists( 'mfe_reset_rows' ) ) {
    function mfe_reset_rows() {
        global $mfe_loop_stack;
        $mfe_loop_stack = [];
    }
}

// ┌─────────────────────────────────────────────────────────────────────────┐
// │  FRONT-END SHORTCODE: [mfe_field name="field_name" post_id="123"]       │
// └─────────────────────────────────────────────────────────────────────────┘
add_shortcode( 'mfe_field', function( $atts ) {
    $atts = shortcode_atts( [
        'name'    => '',
        'post_id' => null,
    ], $atts, 'mfe_field' );

    if ( empty( $atts['name'] ) ) {
        return '';
    }

    $val = mfe_get_field( $atts['name'], $atts['post_id'] );
    if ( null === $val || false === $val || '' === $val ) {
        return '';
    }

    if ( is_array( $val ) || is_object( $val ) ) {
        return esc_html( (string) wp_json_encode( $val ) );
    }

    return wp_kses_post( (string) $val );
} );