<?php
if (!defined('ABSPATH')) exit;

abstract class MetaForge_Field_Type {
    /**
     * Unique key for this field type (e.g. 'text', 'textarea', 'repeater')
     * @var string
     */
    public $name = '';

    /**
     * Human-readable label for this field type
     * @var string
     */
    public $label = '';

    /**
     * Category of the field type for grouping (basic, content, choice, relational, layout)
     * @var string
     */
    public $category = 'basic';

    /**
     * Render the field input UI in admin post edit screen or options page.
     *
     * @param array  $field The field configuration array.
     * @param mixed  $value The current value of the field.
     * @param string $name  The HTML input name attribute override.
     */
    abstract public function render($field, $value = '', $name = null);

    /**
     * Format the raw database value for frontend rendering.
     *
     * @param mixed  $value   The raw database value.
     * @param int    $post_id The post ID associated with the field.
     * @param array  $field   The field configuration array.
     * @return mixed
     */
    public function format_value($value, $post_id, $field) {
        return $value;
    }

    /**
     * Helper method to sanitize raw embed HTML (iframe, script, embed, etc.)
     *
     * @param mixed $value
     * @return mixed
     */
    public static function sanitize_embed_value($value) {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = self::sanitize_embed_value($v);
            }
            return $out;
        }

        if (current_user_can('unfiltered_html')) {
            return wp_unslash((string) $value);
        }

        $allowed = array_merge(wp_kses_allowed_html('post'), [
            'iframe' => [
                'src'             => true,
                'width'           => true,
                'height'          => true,
                'frameborder'     => true,
                'allowfullscreen' => true,
                'allow'           => true,
                'title'           => true,
                'loading'         => true,
                'sandbox'         => true,
                'style'           => true,
                'class'           => true,
                'id'              => true,
                'name'            => true,
                'referrerpolicy'  => true,
            ],
            'script' => [
                'src'   => true,
                'type'  => true,
                'async' => true,
                'defer' => true,
                'id'    => true,
                'class' => true,
            ],
            'style' => [
                'type' => true,
                'id'   => true,
            ],
            'embed' => [
                'src'    => true,
                'type'   => true,
                'width'  => true,
                'height' => true,
            ],
            'object' => [
                'width'  => true,
                'height' => true,
                'data'   => true,
                'type'   => true,
            ],
            'param' => [
                'name'  => true,
                'value' => true,
            ],
        ]);

        return wp_kses(wp_unslash((string) $value), $allowed);
    }

    /**
     * Sanitize the field value before saving to the database.
     *
     * @param mixed $value The raw input value.
     * @param array $field The field configuration array.
     * @return mixed
     */
    public function sanitize($value, $field) {
        if (!empty($field['allow_embed'])) {
            return self::sanitize_embed_value($value);
        }
        return sanitize_text_field($value);
    }
}
