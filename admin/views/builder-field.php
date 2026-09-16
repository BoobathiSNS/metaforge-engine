<?php
if (!defined('ABSPATH')) exit;

/**
 * Variables expected in this view:
 * @var string $type
 * @var string $label
 * @var string $name
 * @var array $field
 * @var array $options
 * @var array $sub_fields
 * @var int $conditional_logic
 * @var array $conditions
 * @var string $img_return
 * @var bool $is_sub
 * @var string $row_class
 * @var string $header_class
 * @var string|int $print_idx
 * @var string $icon
 * @var string $field_json
 * @var string $name_prefix
 * @var int|string $index
 * @var int $depth
 * @var bool $is_template
 * @var MFE_Loader $this
 */
?>
<div class="<?php echo esc_attr($row_class); ?>" data-field-index="<?php echo $is_template ? 'MFE_INDEX' : esc_attr($index); ?>" data-mfe-field="<?php echo esc_attr($field_json); ?>">

    <div class="<?php echo esc_attr($header_class . ' mfe-toggle'); ?>">
        <!-- Drag handle -->
        <div class="mfe-cell-drag">
            <span class="mfe-drag-handle" title="Drag to reorder" style="display:inline-flex; align-items:center; justify-content:center; color:#9ca3af; cursor:grab; width:20px; height:20px;">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="2" cy="2" r="1.5"/><circle cx="7" cy="2" r="1.5"/><circle cx="12" cy="2" r="1.5"/>
                    <circle cx="2" cy="7" r="1.5"/><circle cx="7" cy="7" r="1.5"/><circle cx="12" cy="7" r="1.5"/>
                    <circle cx="2" cy="12" r="1.5"/><circle cx="7" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/>
                </svg>
            </span>
        </div>
        <div class="mfe-cell-order">
            <span class="dashicons dashicons-arrow-right-alt2 mfe-expand-arrow"></span>
            <span class="mfe-index"><?php echo esc_html($print_idx); ?></span>
        </div>
        <div class="mfe-cell-label mfe-head-title">
            <strong><?php echo esc_html($label ?: 'New Field'); ?></strong>
        </div>
        <div class="mfe-cell-name">
            <span class="mfe-head-name"><?php echo esc_html($name); ?></span>
            <?php if (!$is_template && !empty($name)): ?>
                        <button type="button" class="mfe-copy-name-btn" title="Copy field name"
                            onclick="mfeCopyFieldName(event, this)">
                            <span class="dashicons dashicons-admin-page"></span>
                        </button>
                        <?php
            endif; ?>
        </div>
        <div class="mfe-cell-type">
            <?php 
            $is_endpoint = ($type === 'tab' && !empty($field['endpoint']));
            $display_type_text = $is_endpoint ? 'Tab (Endpoint)' : ($type ?: 'text');
            ?>
            <span class="mfe-type-badge mfe-head-type <?php echo $is_endpoint ? 'mfe-badge-endpoint' : ''; ?>" <?php if ($is_endpoint) echo 'style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;"'; ?>>
                <span class="dashicons <?php echo esc_attr($icon); ?>"></span>
                <span class="mfe-head-type-text"><?php echo esc_html($display_type_text); ?></span>
            </span>
        </div>
        <!-- Action buttons (all fields including sub-fields) -->
        <div class="mfe-cell-actions">
            <?php $is_saved_field = (!$is_template && !empty($name)); ?>
            <button type="button" class="mfe-code-btn<?php echo !$is_saved_field ? ' is-disabled' : ''; ?>"
                title="<?php echo $is_saved_field ? 'Get PHP Template Code' : 'Save field group first to view PHP code'; ?>"
                <?php echo !$is_saved_field ? 'disabled="disabled"' : ''; ?>
                onclick="mfeShowCode(this, event)"><span class="dashicons dashicons-editor-code"></span></button>
            <button type="button" class="mfe-duplicate-field<?php echo !$is_saved_field ? ' is-disabled' : ''; ?>"
                title="<?php echo $is_saved_field ? 'Duplicate field' : 'Save field group first to duplicate'; ?>"
                <?php echo !$is_saved_field ? 'disabled="disabled"' : ''; ?>
                onclick="mfeDuplicateField(this, event)">
                <span class="dashicons dashicons-admin-page"></span>
            </button>
            <button type="button"
                class="mfe-remove-field-header <?php echo $is_sub ? 'mfe-delete-sub' : 'mfe-delete'; ?>"
                title="Remove field"
                style="background:transparent; border:none; cursor:pointer; color:#ef4444; padding:0 5px;">
                <span class="dashicons dashicons-trash" style="font-size:14px;width:14px;height:14px;"></span>
            </button>
        </div>
    </div>

    <div class="mfe-field-body" style="<?php echo $is_template ? '' : 'display:none;'; ?>">

        <ul class="mfe-field-tabs">
            <li class="active" data-tab="general">General</li>
            <li data-tab="validation">Validation</li>
            <li data-tab="presentation">Presentation</li>
            <li data-tab="conditional-logic">Conditional Logic</li>
            <li data-tab="layout" style="<?php echo in_array($type, ['repeater', 'group', 'flexible_content']) ? '' : 'display:none;'; ?>">
                Layout</li>
        </ul>

        <!-- GENERAL TAB -->
        <div class="mfe-tab-content mfe-tab-general active">

            <div class="mfe-setting-row">
                <div class="mfe-setting-label">Field Type</div>
                <div class="mfe-setting-input">
                    <?php 
                    $registered_types = MFE_Field_Registry::get_all();
                    $is_pro_type = in_array($type, ['repeater', 'flexible_content', 'gallery', 'relationship', 'oembed', 'icon_picker', 'code_editor', 'accordion'], true);
                    $is_pro_active = defined('MFE_PRO_VERSION') && isset($registered_types[$type]);
                    $is_pro_inactive = !$is_pro_active;
                    ?>
                    <select name="<?php echo esc_attr($name_prefix . '[type]'); ?>" class="mfe-type-input" data-original-type="<?php echo esc_attr($type); ?>" data-pro-inactive="<?php echo ($is_pro_type && $is_pro_inactive) ? '1' : '0'; ?>">
                        <optgroup label="Basic">
                            <option value="text" <?php selected($type, 'text'); ?>>Text</option>
                            <option value="textarea" <?php selected($type, 'textarea'); ?>>Textarea</option>
                            <option value="number" <?php selected($type, 'number'); ?>>Number</option>
                            <option value="range" <?php selected($type, 'range'); ?>>Range / Slider</option>
                            <option value="color_picker" <?php selected($type, 'color_picker'); ?>>Color Picker</option>
                            <option value="date_time" <?php selected($type, 'date_time'); ?>>Date / Time Picker</option>
                        </optgroup>
                        <optgroup label="Content & Media">
                            <option value="image" <?php selected($type, 'image'); ?>>Image</option>
                            <?php if (isset($registered_types['gallery']) || (!$is_template && $type === 'gallery')) : ?>
                                <option value="gallery" <?php selected($type, 'gallery'); ?>>Gallery<?php echo !isset($registered_types['gallery']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <option value="file" <?php selected($type, 'file'); ?>>File</option>
                            <option value="wysiwyg" <?php selected($type, 'wysiwyg'); ?>>Wysiwyg Editor</option>
                            <?php if (isset($registered_types['icon_picker']) || (!$is_template && $type === 'icon_picker')) : ?>
                                <option value="icon_picker" <?php selected($type, 'icon_picker'); ?>>Icon Picker<?php echo !isset($registered_types['icon_picker']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <?php if (isset($registered_types['code_editor']) || (!$is_template && $type === 'code_editor')) : ?>
                                <option value="code_editor" <?php selected($type, 'code_editor'); ?>>Code Editor<?php echo !isset($registered_types['code_editor']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <?php if (isset($registered_types['oembed']) || (!$is_template && $type === 'oembed')) : ?>
                                <option value="oembed" <?php selected($type, 'oembed'); ?>>oEmbed Field<?php echo !isset($registered_types['oembed']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                        </optgroup>
                        <optgroup label="Choice">
                            <option value="select" <?php selected($type, 'select'); ?>>Select</option>
                            <option value="checkbox" <?php selected($type, 'checkbox'); ?>>Checkbox</option>
                            <option value="radio" <?php selected($type, 'radio'); ?>>Radio Button</option>
                            <option value="true_false" <?php selected($type, 'true_false'); ?>>True / False</option>
                        </optgroup>
                        <optgroup label="Relational">
                            <option value="link" <?php selected($type, 'link'); ?>>Link</option>
                            <option value="button" <?php selected($type, 'button'); ?>>Button / CTA</option>
                            <option value="post_type_selector" <?php selected($type, 'post_type_selector'); ?>>Post Type Selector</option>
                            <option value="taxonomy" <?php selected($type, 'taxonomy'); ?>>Taxonomy</option>
                            <?php if (isset($registered_types['relationship']) || (!$is_template && $type === 'relationship')) : ?>
                                <option value="relationship" <?php selected($type, 'relationship'); ?>>Relationship Field<?php echo !isset($registered_types['relationship']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <option value="user" <?php selected($type, 'user'); ?>>User Selector</option>
                        </optgroup>
                        <optgroup label="Layout">
                            <option value="group" <?php selected($type, 'group'); ?>>Group</option>
                            <?php if (isset($registered_types['repeater']) || (!$is_template && $type === 'repeater')) : ?>
                                <option value="repeater" <?php selected($type, 'repeater'); ?>>Repeater<?php echo !isset($registered_types['repeater']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <?php if (isset($registered_types['flexible_content']) || (!$is_template && $type === 'flexible_content')) : ?>
                                <option value="flexible_content" <?php selected($type, 'flexible_content'); ?>>Flexible Content<?php echo !isset($registered_types['flexible_content']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                            <option value="tab" <?php selected($type, 'tab'); ?>>Tab</option>
                            <?php if (isset($registered_types['accordion']) || (!$is_template && $type === 'accordion')) : ?>
                                <option value="accordion" <?php selected($type, 'accordion'); ?>>Accordion<?php echo !isset($registered_types['accordion']) ? ' (Pro)' : ''; ?></option>
                            <?php endif; ?>
                        </optgroup>
                    </select>
                    <?php if ($is_pro_type && $is_pro_inactive && !$is_template) : ?>
                        <div class="mfe-pro-field-warning" style="margin-top:8px; padding:8px 12px; background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b; border-radius:4px; font-size:12px; color:#92400e; display:flex; align-items:center; gap:8px;">
                            <span class="dashicons dashicons-warning" style="color:#d97706; font-size:16px; width:16px; height:16px; flex-shrink:0;"></span>
                            <span><strong>MetaForge Pro is deactivated.</strong> Existing layout and sub-fields are preserved. If you change this field type, its sub-fields will be removed.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mfe-setting-row">
                <div class="mfe-setting-label">Field Label <small>Appears on the edit screen</small></div>
                <div class="mfe-setting-input">
                    <input type="text" class="mfe-label-input" name="<?php echo esc_attr($name_prefix . '[label]'); ?>"
                        value="<?php echo esc_attr($label); ?>" placeholder="e.g. Hero Title">
                </div>
            </div>

            <div class="mfe-setting-row">
                <div class="mfe-setting-label">Field Name <small>Unique slug. No spaces.</small></div>
                <div class="mfe-setting-input">
                    <input type="text" class="mfe-name-input" name="<?php echo esc_attr($name_prefix . '[name]'); ?>"
                        value="<?php echo esc_attr($name); ?>" placeholder="e.g. hero_title">
                </div>
            </div>

            <!-- Tab Endpoint Setting (tab type only) -->
            <?php $is_tab_endpoint = !empty($field['endpoint']); ?>
            <div class="mfe-setting-row mfe-tab-endpoint-row"
                style="<?php echo ($type === 'tab') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Endpoint <small>Define an endpoint for the previous tabs to stop.<br>Fields added after this will appear below the tabs.</small></div>
                <div class="mfe-setting-input">
                    <label class="mfe-checkbox-label" style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; background:#f8fafc; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px;">
                        <input type="checkbox" name="<?php echo esc_attr($name_prefix . '[endpoint]'); ?>" value="1" <?php checked($is_tab_endpoint); ?> class="mfe-tab-endpoint-checkbox" style="margin:0;">
                        <span style="font-size:13px; font-weight:600; color:#1e40af;">Close previous tab group (Endpoint)</span>
                    </label>
                </div>
            </div>

            <!-- Image return format (only for image type) -->
            <div class="mfe-setting-row mfe-image-return-row"
                style="<?php echo ($type === 'image') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Return Format <small>What gets saved</small></div>
                <div class="mfe-setting-input">
                    <div class="mfe-radio-pill-group">
                        <?php foreach (['array' => 'Image Array', 'url' => 'Image URL', 'id' => 'Image ID'] as $val => $lbl): ?>
                                    <label class="mfe-radio-pill <?php echo ($img_return === $val) ? 'active' : ''; ?>">
                                        <input type="radio" name="<?php echo esc_attr($name_prefix . '[image_return_format]'); ?>"
                                            value="<?php echo esc_attr($val); ?>" <?php checked($img_return, $val); ?>>
                                        <?php echo esc_html($lbl); ?>
                                    </label>
                                    <?php
                        endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Choices (select / radio / checkbox) -->
            <div class="mfe-setting-row mfe-options-row"
                style="<?php echo in_array($type, ['select', 'radio', 'checkbox']) ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">
                    Choices <small>Enter each choice on a new line.<br>Slugs are auto-generated.</small>
                    <button type="button" class="button button-small mfe-sync-layouts-btn" style="margin-top:6px; font-size:11px; display:inline-flex; align-items:center; gap:4px; padding:0 8px; height:24px; line-height:22px; cursor:pointer;" title="Auto-fill choices from sibling layout blocks in this repeater">
                        <span class="dashicons dashicons-update" style="font-size:13px; width:13px; height:13px; margin-top:2px;"></span> Re-sync Choices
                    </button>
                </div>
                <div class="mfe-setting-input mfe-choices-wrap" style="position:relative; max-height:250px; overflow-y:auto; overflow-x:hidden; border:1px solid #dcdcde; border-radius:4px; background:#fff; box-sizing:border-box;">
                    <div style="display:flex; gap:12px; min-height:120px; box-sizing:border-box;">
                        <textarea name="<?php echo esc_attr($name_prefix . '[options]'); ?>" class="mfe-choices-textarea"
                            placeholder="Title&#10;Short Description"
                            style="flex:1; border:none; box-sizing:border-box; box-shadow:none; outline:none; line-height:28px; font-size:13px; padding:8px 8px; font-family:monospace; white-space:pre; overflow:hidden; resize:none; background:transparent; margin:0; height:auto;"
                            wrap="off"><?php echo esc_textarea($field['options_raw'] ?? ''); ?></textarea>
                        <div class="mfe-choices-badges"
                            style="width:40px; box-sizing:border-box; padding:8px 0; font-family:monospace; font-size:13px; line-height:28px; border-left:1px dashed #e2e8f0; pointer-events:auto; text-align:center;">
                            <?php
                            $raw_opts = $field['options_raw'] ?? '';
                            if (!empty($raw_opts)) {
                                $lines = explode("\n", $raw_opts);
                                foreach ($lines as $line) {
                                    $line = trim($line);
                                    if (empty($line)) {
                                        echo '<div style="height:28px;"></div>';
                                        continue;
                                    }
                                    $slug = strpos($line, ':') !== false 
                                        ? trim(explode(':', $line)[0]) 
                                        : trim(preg_replace('/(^_|_$)/', '', preg_replace('/[^a-z0-9]+/', '_', strtolower($line))));
                                    echo '<div style="height:28px; display:flex; align-items:center; justify-content:center;"><span class="mfe-choice-badge icon-only" data-slug="' . esc_attr($slug) . '" title="Copy: ' . esc_attr($slug) . '" style="cursor:pointer; color:#6b7280; display:inline-flex;"><span class="dashicons dashicons-admin-page"></span></span></div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Taxonomy Dropdown (taxonomy type only) -->
            <?php
            $all_taxonomies = get_taxonomies(['public' => true], 'objects');
            $saved_tax_slug = $field['taxonomy_slug'] ?? '';
            // Fallback: if saved via old textarea method
            if (empty($saved_tax_slug) && !empty($field['options_raw'])) {
                $saved_tax_slug = sanitize_key(trim(explode("\n", $field['options_raw'])[0]));
            }
            ?>
            <div class="mfe-setting-row mfe-taxonomy-slug-row"
                style="<?php echo $type === 'taxonomy' ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Taxonomy <small>Select the taxonomy to use</small></div>
                <div class="mfe-setting-input">
                    <select name="<?php echo esc_attr($name_prefix . '[taxonomy_slug]'); ?>" style="min-width:220px;">
                        <option value="">— Select Taxonomy —</option>
                        <?php foreach ($all_taxonomies as $tax): ?>
                            <option value="<?php echo esc_attr($tax->name); ?>" <?php selected($saved_tax_slug, $tax->name); ?>>
                                <?php echo esc_html($tax->label); ?> (<?php echo esc_html($tax->name); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Dynamic Source (taxonomy only) -->
            <div class="mfe-setting-row mfe-dynamic-source-row"
                style="<?php echo $type === 'taxonomy' ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Dynamic Source <small>Field Name of a post_type_selector field to auto-filter this taxonomy.</small></div>
                <div class="mfe-setting-input">
                    <select name="<?php echo esc_attr($name_prefix . '[dynamic_source]'); ?>"
                        class="mfe-dynamic-source-select"
                        data-value="<?php echo esc_attr($field['dynamic_source'] ?? ''); ?>"
                        style="max-width:300px; width:100%;">
                        <option value="">— None —</option>
                    </select>
                </div>
            </div>

            <!-- Appearance (taxonomy/select/post_type_selector) -->
            <div class="mfe-setting-row mfe-appearance-row"
                style="<?php echo in_array($type, ['select', 'taxonomy', 'post_type_selector']) ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Appearance <small>Select the input appearance</small></div>
                <div class="mfe-setting-input">
                    <?php
                    // Handle backward compatibility for the old 'multiple' toggle
                    $appearance = $field['appearance'] ?? '';
                    if (empty($appearance) && isset($field['multiple'])) {
                        $appearance = !empty($field['multiple']) ? 'multi_select' : 'select';
                    } elseif (empty($appearance)) {
                        $appearance = 'select'; // Default
                    }
                    ?>
                    <select name="<?php echo esc_attr($name_prefix . '[appearance]'); ?>">
                        <optgroup label="Multiple Values">
                            <option value="checkbox" <?php selected($appearance, 'checkbox'); ?>>Checkbox</option>
                            <option value="multi_select" <?php selected($appearance, 'multi_select'); ?>>Multi Select</option>
                        </optgroup>
                        <optgroup label="Single Value">
                            <option value="radio" <?php selected($appearance, 'radio'); ?>>Radio Buttons</option>
                            <option value="select" <?php selected($appearance, 'select'); ?>>Select</option>
                        </optgroup>
                    </select>
                </div>
            </div>

            <!-- Sub-fields (repeater / group / flexible_content) — sortable -->
            <div class="mfe-setting-row mfe-subfields-row"
                style="<?php echo in_array($type, ['repeater', 'group', 'flexible_content']) ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Sub Fields</div>
                <div class="mfe-setting-input" style="padding:0;border:none;background:transparent;">
                    <div class="mfe-sub-fields-table mfe-sub-fields mfe-fields-box">
                        <div class="mfe-sf-head mfe-fields-table-header">
                            <div class="mfe-cell-drag"></div>
                            <div class="mfe-cell-order">#</div>
                            <div class="mfe-cell-label">Label</div>
                            <div class="mfe-cell-name">Name</div>
                            <div class="mfe-cell-type">Type</div>
                            <div class="mfe-cell-actions">Actions</div>
                        </div>
                        <div class="mfe-sf-list mfe-sortable">
                            <?php foreach ($sub_fields as $j => $sub): ?>
                                        <?php $this->render_builder_field($sub, $name_prefix . '[sub_fields][' . $j . ']', $j, $depth + 1); ?>
                                        <?php
                            endforeach; ?>
                        </div>
                        <div class="mfe-add-field-action">
                            <button type="button" class="mfe-btn-add" onclick="addSubField(this)">+ Add Field</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Flexible Content Layouts Builder -->
            <?php
            $fc_layouts = $field['layouts'] ?? [];
            ?>
            <div class="mfe-setting-row mfe-fc-layouts-row" style="<?php echo ($type === 'flexible_content') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Layouts <small>Define section types</small></div>
                <div class="mfe-setting-input" style="padding:0;border:none;background:transparent;">
                    <div class="mfe-fc-layouts-builder">

                        <?php foreach ($fc_layouts as $li => $fc_layout): ?>
                            <?php
                            $lname  = esc_attr($fc_layout['name'] ?? '');
                            $llabel = esc_attr($fc_layout['label'] ?? '');
                            $lsfs   = $fc_layout['sub_fields'] ?? [];
                            $lpfx   = $name_prefix . '[layouts][' . $li . ']';
                            ?>
                            <div class="mfe-fc-layout-block" style="border:1px solid #cbd5e1; border-radius:6px; margin-bottom:10px; overflow:hidden;">
                                <div class="mfe-fc-layout-header" style="background:#f1f5f9; padding:8px 12px; display:flex; align-items:center; justify-content:space-between; cursor:pointer;">
                                    <div style="display:flex; align-items:center; gap:8px; flex:1;">
                                        <span class="dashicons dashicons-menu" style="color:#94a3b8; font-size:16px; width:16px; height:16px; flex-shrink:0;"></span>
                                        <input type="text" name="<?php echo esc_attr($lpfx . '[label]'); ?>" value="<?php echo esc_attr($llabel); ?>" placeholder="Layout Label (e.g. Hero Section)" class="mfe-fc-layout-label-input" style="border:none; background:transparent; font-weight:600; font-size:13px; color:#334155; width:180px; outline:none;" onclick="event.stopPropagation();">
                                        <span style="color:#94a3b8; font-size:11px;">slug:</span>
                                        <input type="text" name="<?php echo esc_attr($lpfx . '[name]'); ?>" value="<?php echo esc_attr($lname); ?>" placeholder="layout_slug" class="mfe-fc-layout-name-input" style="border:none; background:transparent; font-size:11px; color:#64748b; width:120px; outline:none; font-family:monospace;" onclick="event.stopPropagation();">
                                    </div>
                                    <a href="#" class="mfe-fc-remove-layout" title="Remove Layout" style="color:#ef4444; text-decoration:none;" onclick="event.stopPropagation(); event.preventDefault(); $(this).closest('.mfe-fc-layout-block').remove(); if(typeof mfeRenumberAllFields==='function') mfeRenumberAllFields();"><span class="dashicons dashicons-trash"></span></a>
                                </div>
                                <div class="mfe-fc-layout-body" style="padding:10px;">
                                    <div class="mfe-sub-fields-table mfe-fields-box">
                                        <div class="mfe-sf-head mfe-fields-table-header">
                                            <div class="mfe-cell-drag"></div>
                                            <div class="mfe-cell-order">#</div>
                                            <div class="mfe-cell-label">Label</div>
                                            <div class="mfe-cell-name">Name</div>
                                            <div class="mfe-cell-type">Type</div>
                                            <div class="mfe-cell-actions">Actions</div>
                                        </div>
                                        <div class="mfe-sf-list mfe-sortable">
                                            <?php foreach ($lsfs as $lj => $lsf): ?>
                                                <?php $this->render_builder_field($lsf, $lpfx . '[sub_fields][' . $lj . ']', $lj, $depth + 1); ?>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mfe-add-field-action">
                                            <button type="button" class="mfe-btn-add mfe-fc-add-sub-field" onclick="addSubField(this)">+ Add Field</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <button type="button" class="mfe-btn-add mfe-fc-add-layout-block" data-prefix="<?php echo esc_attr($name_prefix); ?>" style="margin-top:4px;">+ Add Layout</button>
                    </div>
                </div>
            </div>

            <!-- Allow Embed Code (text / textarea / wysiwyg only) -->
            <div class="mfe-setting-row mfe-allow-embed-row"
                style="<?php echo in_array($type, ['text', 'textarea', 'wysiwyg']) ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Allow Embed Code <small>Enables iframe/script insertion in this field</small></div>
                <div class="mfe-setting-input">
                    <label class="mfe-switch">
                        <input type="checkbox" name="<?php echo esc_attr($name_prefix . '[allow_embed]'); ?>"
                            class="mfe-allow-embed-toggle" value="1"
                            <?php echo !empty($field['allow_embed']) ? 'checked' : ''; ?>>
                        <span>Allow raw embed code (iframe, script, etc.)</span>
                    </label>
                </div>
            </div>

            <!-- Number Field Settings (Min, Max, Step, Placeholder) -->
            <div class="mfe-setting-row mfe-number-settings-row"
                style="<?php echo ($type === 'number') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Number Constraints <small>Min, Max, Step, Placeholder</small></div>
                <div class="mfe-setting-input" style="display:flex; gap:10px; align-items:center;">
                    <div>
                        <span style="font-size:11px; color:#64748b; display:block;">Min</span>
                        <input type="number" name="<?php echo esc_attr($name_prefix . '[min]'); ?>"
                            value="<?php echo esc_attr($field['min'] ?? ''); ?>" placeholder="-1" style="width:75px;">
                    </div>
                    <div>
                        <span style="font-size:11px; color:#64748b; display:block;">Max</span>
                        <input type="number" name="<?php echo esc_attr($name_prefix . '[max]'); ?>"
                            value="<?php echo esc_attr($field['max'] ?? ''); ?>" placeholder="Any" style="width:75px;">
                    </div>
                    <div>
                        <span style="font-size:11px; color:#64748b; display:block;">Step</span>
                        <input type="text" name="<?php echo esc_attr($name_prefix . '[step]'); ?>"
                            value="<?php echo esc_attr($field['step'] ?? ''); ?>" placeholder="1 or 0.01" style="width:75px;">
                    </div>
                    <div>
                        <span style="font-size:11px; color:#64748b; display:block;">Placeholder</span>
                        <input type="text" name="<?php echo esc_attr($name_prefix . '[placeholder]'); ?>"
                            value="<?php echo esc_attr($field['placeholder'] ?? ''); ?>" placeholder="e.g. 100" style="width:110px;">
                    </div>
                </div>
            </div>

        </div><!-- /general -->

        <!-- VALIDATION -->
        <div class="mfe-tab-content mfe-tab-validation" style="display:none;">
            <div class="mfe-setting-row">
                <div class="mfe-setting-label">Required?</div>
                <div class="mfe-setting-input">
                    <label class="mfe-switch">
                        <input type="checkbox" name="<?php echo esc_attr($name_prefix . '[required]'); ?>" value="1" <?php echo !empty($field['required']) ? 'checked' : ''; ?>>
                        <span>Yes, required</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- PRESENTATION -->
        <div class="mfe-tab-content mfe-tab-presentation" style="display:none;">
            <div class="mfe-setting-row">
                <div class="mfe-setting-label">Layout <small>Inline or stacked</small></div>
                <div class="mfe-setting-input">
                    <select name="<?php echo esc_attr($name_prefix . '[layout]'); ?>">
                        <option value="vertical" <?php selected(($field['layout'] ?? 'vertical'), 'vertical'); ?>>
                            Vertical</option>
                        <option value="horizontal" <?php selected(($field['layout'] ?? 'vertical'), 'horizontal'); ?>>
                            Horizontal</option>
                    </select>
                </div>
            </div>

            <!-- Textarea Rows (textarea field only) -->
            <div class="mfe-setting-row mfe-textarea-rows-row" style="<?php echo ($type === 'textarea') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Rows <small>Height of text area in lines</small></div>
                <div class="mfe-setting-input">
                    <input type="number" name="<?php echo esc_attr($name_prefix . '[rows]'); ?>"
                        value="<?php echo esc_attr($field['rows'] ?? '4'); ?>" placeholder="4" min="1" max="50" style="width:75px;">
                </div>
            </div>

            <!-- Textarea New Lines (textarea field only) -->
            <div class="mfe-setting-row mfe-textarea-newlines-row" style="<?php echo ($type === 'textarea') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">New Lines <small>Controls how new lines are formatted on output</small></div>
                <div class="mfe-setting-input">
                    <?php $nl = $field['new_lines'] ?? 'br'; ?>
                    <select name="<?php echo esc_attr($name_prefix . '[new_lines]'); ?>">
                        <option value="br" <?php selected($nl, 'br'); ?>>Automatically add &lt;br&gt;</option>
                        <option value="wpautop" <?php selected($nl, 'wpautop'); ?>>Automatically add paragraphs</option>
                        <option value="" <?php selected($nl, ''); ?>>No Formatting</option>
                    </select>
                </div>
            </div>

            <!-- Accept Empty Rows (repeater type only) -->
            <div class="mfe-setting-row mfe-repeater-empty-row"
                style="<?php echo ($type === 'repeater') ? '' : 'display:none;'; ?>">
                <div class="mfe-setting-label">Accept Empty Rows? <small>If checked, 0 rows can be saved. If unchecked, min 1 row is required.</small></div>
                <div class="mfe-setting-input">
                    <label class="mfe-switch">
                        <input type="checkbox" name="<?php echo esc_attr($name_prefix . '[allow_empty]'); ?>"
                            class="mfe-allow-empty-toggle" value="1"
                            <?php echo !empty($field['allow_empty']) ? 'checked' : ''; ?>>
                        <span>Accept empty rows (allow saving 0 rows)</span>
                    </label>
                </div>
            </div>

            <div class="mfe-setting-row" style="border-bottom:none;">
                <div class="mfe-setting-label">Wrapper Width <small>Explicit width on edit screen</small></div>
                <div class="mfe-setting-input">
                    <select name="<?php echo esc_attr($name_prefix . '[width]'); ?>">
                        <option value="100" <?php selected(($field['width'] ?? '100'), '100'); ?>>100%</option>
                        <option value="75" <?php selected(($field['width'] ?? '100'), '75'); ?>>75%</option>
                        <option value="66" <?php selected(($field['width'] ?? '100'), '66'); ?>>66%</option>
                        <option value="50" <?php selected(($field['width'] ?? '100'), '50'); ?>>50%</option>
                        <option value="33" <?php selected(($field['width'] ?? '100'), '33'); ?>>33%</option>
                        <option value="25" <?php selected(($field['width'] ?? '100'), '25'); ?>>25%</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- LAYOUT (for group and repeater) -->
        <div class="mfe-tab-content mfe-tab-layout" style="display:none;">
            <div class="mfe-setting-row" style="border-bottom:none;">
                <div class="mfe-setting-label">Display View</div>
                <div class="mfe-setting-input">
                    <?php $l = $field['sub_layout'] ?? 'block'; ?>
                    <label style="margin-right:15px;"><input type="radio"
                            name="<?php echo esc_attr($name_prefix . '[sub_layout]'); ?>" value="block" <?php checked($l, 'block'); ?>> Block</label>
                    <label style="margin-right:15px;"><input type="radio"
                            name="<?php echo esc_attr($name_prefix . '[sub_layout]'); ?>" value="table" <?php checked($l, 'table'); ?>> Table</label>
                    <label><input type="radio" name="<?php echo esc_attr($name_prefix . '[sub_layout]'); ?>" value="row"
                            <?php checked($l, 'row'); ?>> Row</label>
                </div>
            </div>
        </div>

        <!-- CONDITIONAL LOGIC -->
        <div class="mfe-tab-content mfe-tab-conditional-logic" style="display:none;">
            <div class="mfe-setting-row" style="border-bottom:none;">
                <div class="mfe-setting-label">Conditional Logic <small>Show/hide based on other fields</small></div>
                <div class="mfe-setting-input">
                    <label class="mfe-switch">
                        <input type="checkbox" name="<?php echo esc_attr($name_prefix . '[conditional_logic]'); ?>"
                            class="mfe-condition-toggle" value="1" <?php echo empty($conditional_logic) ? '' : 'checked'; ?>>
                        <span>Enable Conditional Logic</span>
                    </label>

                    <div class="mfe-condition-rules-wrap"
                        style="<?php echo empty($conditional_logic) ? 'display:none;' : ''; ?>">
                        <div class="mfe-condition-rules">
                            <?php
                            if (!empty($conditions) && is_array($conditions)) {
                                foreach ($conditions as $ci => $rule) {
                                    $rf = esc_attr($rule['field'] ?? '');
                                    $rop = esc_attr($rule['operator'] ?? '==');
                                    $rv = esc_attr($rule['value'] ?? '');
                                    echo '<div class="mfe-rule-row">';
                                    echo '<select name="' . esc_attr($name_prefix) . '[conditions][' . intval($ci) . '][field]" class="mfe-rule-field" data-selected="' . esc_attr($rf) . '"></select>';
                                    echo '<select name="' . esc_attr($name_prefix) . '[conditions][' . intval($ci) . '][operator]" class="mfe-rule-operator">';
                                    foreach (['==' => 'is equal to', '!=' => 'is not equal to', '>' => 'greater than', '<' => 'less than', 'has_any_value' => 'has any value', 'is_empty' => 'is empty'] as $v => $l) {
                                        echo '<option value="' . esc_attr($v) . '"' . selected($rop, $v, false) . '>' . esc_html($l) . '</option>';
                                    }
                                    echo '</select>';
                                    echo '<input type="text" name="' . esc_attr($name_prefix) . '[conditions][' . intval($ci) . '][value]" class="mfe-rule-value" value="' . esc_attr($rv) . '" placeholder="Value">';
                                    echo '<button type="button" class="button mfe-remove-rule">−</button>';
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                        <button type="button" class="mfe-add-rule button"
                            data-prefix="<?php echo esc_attr($name_prefix); ?>">+ Add Rule</button>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /body -->
</div><!-- /row -->
