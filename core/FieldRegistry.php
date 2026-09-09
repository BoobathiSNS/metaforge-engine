<?php
if (!defined('ABSPATH')) exit;

class MFE_Field_Registry {
    private static $instances = [];

    /**
     * Register a field type instance.
     *
     * @param MFE_Field_Type $field_type
     * @return bool
     */
    public static function register_field_type(MFE_Field_Type $field_type) {
        if (empty($field_type->name)) {
            return false;
        }
        self::$instances[$field_type->name] = $field_type;
        return true;
    }

    /**
     * Get a registered field type instance.
     *
     * @param string $name
     * @return MFE_Field_Type|null
     */
    public static function get_field_type($name) {
        if (empty(self::$instances)) {
            self::register_core_field_types();
        }
        return self::$instances[$name] ?? null;
    }

    /**
     * Get all registered field type instances.
     *
     * @return MFE_Field_Type[]
     */
    public static function get_all() {
        if (empty(self::$instances)) {
            self::register_core_field_types();
        }
        return self::$instances;
    }

    /**
     * Register default core field types (20 Free Fields) and trigger Pro fields hook.
     */
    public static function register_core_field_types() {
        // 20 Core (Free) Field Types
        self::register_field_type(new MFE_TextField());
        self::register_field_type(new MFE_TextareaField());
        self::register_field_type(new MFE_NumberField());
        self::register_field_type(new MFE_SelectField());
        self::register_field_type(new MFE_CheckboxField());
        self::register_field_type(new MFE_RadioField());
        self::register_field_type(new MFE_TrueFalseField());
        self::register_field_type(new MFE_RangeField());
        self::register_field_type(new MFE_ButtonField());
        self::register_field_type(new MFE_ImageField());
        self::register_field_type(new MFE_FileField());
        self::register_field_type(new MFE_WysiwygField());
        self::register_field_type(new MFE_ColorPickerField());
        self::register_field_type(new MFE_DateTimeField());
        self::register_field_type(new MFE_LinkField());
        self::register_field_type(new MFE_PostTypeSelectorField());
        self::register_field_type(new MFE_TaxonomyField());
        self::register_field_type(new MFE_UserField());
        self::register_field_type(new MFE_GroupField());
        self::register_field_type(new MFE_TabField());

        // Trigger action for MetaForge Pro to register the 8 Pro Field Types
        do_action('mfe_register_pro_field_types');
    }
}

