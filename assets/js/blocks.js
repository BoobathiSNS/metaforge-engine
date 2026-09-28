(function(blocks, element, blockEditor, components) {
    if (!blocks || !element || !blockEditor || !components) return;

    var el = element.createElement;
    var Fragment = element.Fragment;
    var InspectorControls = blockEditor.InspectorControls;
    var useBlockProps = blockEditor.useBlockProps || function(props) { return props || {}; };

    // Retrieve the dynamic block list passed via wp_localize_script
    var metaforgeBlocks = window.metaforgeBlocksData || [];

    metaforgeBlocks.forEach(function(blockData) {
        if (!blockData || !blockData.slug) return;
        var blockKey = 'metaforge/' + blockData.slug;

        // Prepare default attributes structure
        var attributes = {};
        if (blockData.fields && Array.isArray(blockData.fields)) {
            blockData.fields.forEach(function(field) {
                attributes[field.name] = {
                    type: field.type === 'true_false' ? 'boolean' : 'string',
                    default: field.type === 'true_false' ? false : ''
                };
            });
        }

        // Avoid collision if already registered by server definition
        if (typeof blocks.getBlockType === 'function' && blocks.getBlockType(blockKey)) {
            blocks.unregisterBlockType(blockKey);
        }

        var blockCategory = (blockData.category && blockData.category !== 'common') ? blockData.category : 'metaforge';

        blocks.registerBlockType(blockKey, {
            title: blockData.title,
            icon: blockData.icon || 'admin-generic',
            category: blockCategory,
            keywords: [blockData.title, blockData.slug, 'metaforge', 'custom block'],
            attributes: attributes,
            
            edit: function(props) {
                var inspectorElements = [];

                if (blockData.fields && Array.isArray(blockData.fields)) {
                    blockData.fields.forEach(function(field) {
                        var attrName = field.name;
                        var currentValue = props.attributes[attrName];
                        var label = field.label || attrName;

                        var onChange = function(newValue) {
                            var newAttrs = {};
                            newAttrs[attrName] = newValue;
                            props.setAttributes(newAttrs);
                        };

                        if (field.type === 'true_false') {
                            inspectorElements.push(el(components.ToggleControl, {
                                key: attrName,
                                label: label,
                                checked: !!currentValue,
                                onChange: onChange
                            }));
                        } else if (field.type === 'textarea') {
                            inspectorElements.push(el(components.TextareaControl, {
                                key: attrName,
                                label: label,
                                value: currentValue || '',
                                onChange: onChange
                            }));
                        } else if (field.type === 'select' || field.type === 'radio') {
                            var optionsList = [{ label: '— Select —', value: '' }];
                            if (field.options) {
                                Object.keys(field.options).forEach(function(k) {
                                    optionsList.push({ label: field.options[k], value: k });
                                });
                            }
                            inspectorElements.push(el(components.SelectControl, {
                                key: attrName,
                                label: label,
                                value: currentValue || '',
                                options: optionsList,
                                onChange: onChange
                            }));
                        } else if (field.type === 'color_picker') {
                            inspectorElements.push(el('div', { key: attrName, style: { marginBottom: '15px' } },
                                el('label', { style: { display: 'block', marginBottom: '5px', fontSize: '13px', fontWeight: '500' } }, label),
                                el(components.ColorPalette, {
                                    value: currentValue || '',
                                    onChange: onChange
                                })
                            ));
                        } else {
                            // Text input as fallback
                            inspectorElements.push(el(components.TextControl, {
                                key: attrName,
                                label: label,
                                value: currentValue || '',
                                onChange: onChange
                            }));
                        }
                    });
                }

                var previewFieldsHtml = [];
                if (blockData.fields && Array.isArray(blockData.fields)) {
                    blockData.fields.forEach(function(field) {
                        var val = props.attributes[field.name];
                        if (val !== undefined && val !== '') {
                            previewFieldsHtml.push(el('div', { key: field.name, style: { fontSize: '12px', margin: '4px 0' } },
                                el('strong', null, field.label + ': '),
                                typeof val === 'boolean' ? (val ? 'Yes' : 'No') : String(val)
                            ));
                        }
                    });
                }

                var blockProps = useBlockProps({
                    className: 'metaforge-block-preview',
                    style: {
                        padding: '20px',
                        background: '#f8fafc',
                        border: '1px solid #cbd5e1',
                        borderRadius: '8px',
                        boxShadow: '0 1px 3px rgba(0,0,0,0.05)',
                        margin: '12px 0'
                    }
                });

                return el(Fragment, null,
                    el(InspectorControls, { key: 'inspector' },
                        el(components.PanelBody, { title: blockData.title + ' Settings', initialOpen: true },
                            inspectorElements.length ? inspectorElements : el('p', null, 'No field attributes configured.')
                        )
                    ),
                    el('div', blockProps,
                        el('div', { style: { display: 'flex', alignItems: 'center', gap: '8px', borderBottom: '1px solid #e2e8f0', paddingBottom: '10px', marginBottom: '10px', fontWeight: '600', color: '#1e293b' } },
                            el('span', { className: 'dashicons dashicons-' + (blockData.icon || 'admin-generic'), style: { color: '#6366f1' } }),
                            blockData.title + ' (MetaForge Block)'
                        ),
                        previewFieldsHtml.length ? el('div', null, previewFieldsHtml) : el('div', { style: { color: '#94a3b8', fontStyle: 'italic', fontSize: '13px' } }, 'Configure block fields in the settings sidebar on the right.')
                    )
                );
            },

            save: function() {
                return null;
            }
        });
    });
})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor || window.wp.editor,
    window.wp.components
);
