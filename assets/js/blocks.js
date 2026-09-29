(function(wp) {
    if (!wp || !wp.blocks || !wp.element || !wp.components) return;

    var blocks = wp.blocks;
    var element = wp.element;
    var blockEditor = wp.blockEditor || wp.editor;
    var components = wp.components;

    if (!blockEditor) return;

    var el = element.createElement;
    var Fragment = element.Fragment;
    var useState = element.useState;
    var InspectorControls = blockEditor.InspectorControls;
    var BlockControls = blockEditor.BlockControls;
    var useBlockProps = blockEditor.useBlockProps;
    var MediaUpload = blockEditor.MediaUpload;

    var metaforgeBlocks = window.metaforgeBlocksData || [];

    // Helper to render field controls for both Canvas and Sidebar
    function renderFieldControl(field, attributes, setAttributes, isCanvas) {
        var attrName = field.name;
        var val = attributes[attrName];
        var label = field.label || attrName;
        var help = field.instructions || field.description || '';
        var type = field.type || 'text';

        var onChange = function(newVal) {
            var newAttrs = {};
            newAttrs[attrName] = newVal;
            setAttributes(newAttrs);
        };

        if (type === 'true_false') {
            return el(components.ToggleControl, {
                key: attrName,
                label: label,
                help: help,
                checked: !!val,
                onChange: onChange
            });
        }

        if (type === 'textarea') {
            return el(components.TextareaControl, {
                key: attrName,
                label: label,
                help: help,
                value: val || '',
                rows: isCanvas ? 3 : 4,
                onChange: onChange
            });
        }

        if (type === 'wysiwyg') {
            return el(components.TextareaControl, {
                key: attrName,
                label: label + ' (Content / HTML)',
                help: help,
                value: val || '',
                rows: isCanvas ? 4 : 6,
                onChange: onChange
            });
        }

        if (type === 'select' || type === 'radio') {
            var optionsList = [{ label: '— Select —', value: '' }];
            var choices = field.choices || field.options || {};
            if (Array.isArray(choices)) {
                choices.forEach(function(c) {
                    if (typeof c === 'object' && c !== null) {
                        optionsList.push({ label: c.label || c.value, value: c.value });
                    } else {
                        optionsList.push({ label: String(c), value: String(c) });
                    }
                });
            } else if (typeof choices === 'object' && choices !== null) {
                Object.keys(choices).forEach(function(k) {
                    optionsList.push({ label: choices[k], value: k });
                });
            }

            if (type === 'radio' && !isCanvas) {
                return el(components.RadioControl, {
                    key: attrName,
                    label: label,
                    help: help,
                    selected: val || '',
                    options: optionsList.filter(function(o) { return o.value !== ''; }),
                    onChange: onChange
                });
            }

            return el(components.SelectControl, {
                key: attrName,
                label: label,
                help: help,
                value: val || '',
                options: optionsList,
                onChange: onChange
            });
        }

        if (type === 'color_picker') {
            return el('div', { key: attrName, style: { marginBottom: '14px' } },
                el('label', { style: { display: 'block', marginBottom: '4px', fontSize: '13px', fontWeight: '500', color: '#1e293b' } }, label),
                el('div', { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
                    el('input', {
                        type: 'color',
                        value: (val && String(val).startsWith('#')) ? String(val) : '#000000',
                        onChange: function(e) { onChange(e.target.value); },
                        style: { width: '36px', height: '36px', padding: 0, border: '1px solid #cbd5e1', borderRadius: '4px', cursor: 'pointer' }
                    }),
                    el('input', {
                        type: 'text',
                        value: val || '',
                        placeholder: '#000000',
                        onChange: function(e) { onChange(e.target.value); },
                        style: { flex: 1, padding: '6px 10px', fontSize: '13px', border: '1px solid #cbd5e1', borderRadius: '4px', fontFamily: 'monospace' }
                    })
                ),
                help ? el('p', { style: { fontSize: '11px', color: '#64748b', margin: '4px 0 0' } }, help) : null
            );
        }

        if (type === 'number') {
            return el(components.TextControl, {
                key: attrName,
                type: 'number',
                label: label,
                help: help,
                value: val !== undefined && val !== null ? val : '',
                onChange: function(newNum) { onChange(newNum === '' ? '' : Number(newNum)); }
            });
        }

        if (type === 'range') {
            return el(components.RangeControl, {
                key: attrName,
                label: label,
                help: help,
                value: val || 0,
                min: field.min !== undefined ? Number(field.min) : 0,
                max: field.max !== undefined ? Number(field.max) : 100,
                step: field.step !== undefined ? Number(field.step) : 1,
                onChange: onChange
            });
        }

        if (type === 'image' || type === 'file') {
            var mediaUrl = (val && typeof val === 'object') ? val.url : (typeof val === 'string' ? val : '');
            var isImage = type === 'image';

            return el('div', { key: attrName, style: { marginBottom: '16px' } },
                el('label', { style: { display: 'block', marginBottom: '4px', fontSize: '13px', fontWeight: '500', color: '#1e293b' } }, label),
                mediaUrl ?
                    el('div', { style: { display: 'flex', flexDirection: 'column', gap: '8px' } },
                        isImage ? el('div', { style: { maxWidth: '240px', borderRadius: '6px', overflow: 'hidden', border: '1px solid #cbd5e1', background: '#f8fafc' } },
                            el('img', { src: mediaUrl, style: { maxWidth: '100%', maxHeight: '160px', display: 'block', objectFit: 'contain' } })
                        ) : el('div', { style: { padding: '8px 12px', background: '#f1f5f9', borderRadius: '6px', fontSize: '12px', wordBreak: 'break-all', border: '1px solid #cbd5e1' } }, mediaUrl),
                        el('div', { style: { display: 'flex', gap: '8px' } },
                            MediaUpload ? el(MediaUpload, {
                                onSelect: function(media) {
                                    onChange({ id: media.id, url: media.url, title: media.title || '', alt: media.alt || '' });
                                },
                                allowedTypes: isImage ? ['image'] : undefined,
                                value: (val && typeof val === 'object') ? val.id : null,
                                render: function(obj) {
                                    return el(components.Button, { variant: 'secondary', isSecondary: true, isSmall: true, onClick: obj.open }, 'Replace');
                                }
                            }) : null,
                            el(components.Button, {
                                variant: 'destructive',
                                isDestructive: true,
                                isSmall: true,
                                onClick: function() { onChange(null); }
                            }, 'Remove')
                        )
                    ) :
                    (MediaUpload ? el(MediaUpload, {
                        onSelect: function(media) {
                            onChange({ id: media.id, url: media.url, title: media.title || '', alt: media.alt || '' });
                        },
                        allowedTypes: isImage ? ['image'] : undefined,
                        render: function(obj) {
                            return el(components.Button, {
                                variant: 'primary',
                                isPrimary: true,
                                isSmall: true,
                                icon: isImage ? 'format-image' : 'upload',
                                onClick: obj.open
                            }, isImage ? 'Select Image' : 'Select File');
                        }
                    }) : el(components.TextControl, {
                        placeholder: 'Enter media URL',
                        value: val || '',
                        onChange: onChange
                    })),
                help ? el('p', { style: { fontSize: '11px', color: '#64748b', margin: '4px 0 0' } }, help) : null
            );
        }

        // Fallback: standard TextControl
        return el(components.TextControl, {
            key: attrName,
            label: label,
            help: help,
            value: val || '',
            onChange: onChange
        });
    }

    metaforgeBlocks.forEach(function(blockData) {
        if (!blockData || !blockData.slug) return;
        var blockKey = 'metaforge/' + blockData.slug;

        // Build typed attributes schema matching server
        var attributes = {};
        if (blockData.fields && Array.isArray(blockData.fields)) {
            blockData.fields.forEach(function(field) {
                var fieldType = field.type || 'text';
                if (fieldType === 'true_false') {
                    attributes[field.name] = { type: 'boolean', default: false };
                } else if (fieldType === 'number' || fieldType === 'range') {
                    attributes[field.name] = { type: 'number', default: 0 };
                } else if (fieldType === 'image' || fieldType === 'file') {
                    attributes[field.name] = { type: 'object', default: null };
                } else if (fieldType === 'checkbox' || fieldType === 'repeater' || fieldType === 'gallery' || fieldType === 'group') {
                    attributes[field.name] = { type: 'array', default: [] };
                } else {
                    attributes[field.name] = { type: 'string', default: '' };
                }
            });
        }

        // Avoid collision if already registered
        if (typeof blocks.getBlockType === 'function' && blocks.getBlockType(blockKey)) {
            blocks.unregisterBlockType(blockKey);
        }

        var blockCategory = (blockData.category && blockData.category !== 'common') ? blockData.category : 'metaforge';

        blocks.registerBlockType(blockKey, {
            apiVersion: 3,
            title: blockData.title,
            icon: blockData.icon || 'admin-generic',
            category: blockCategory,
            keywords: [blockData.title, blockData.slug, 'metaforge', 'custom block'],
            attributes: attributes,
            supports: {
                align: ['wide', 'full'],
                html: false,
                customClassName: true
            },

            edit: function(props) {
                var attributes = props.attributes || {};
                var setAttributes = props.setAttributes;
                var isSelected = props.isSelected;

                // State: toggle between in-canvas edit mode and preview mode
                var editState = useState(true);
                var isEditing = editState[0];
                var setIsEditing = editState[1];

                // Block props from Gutenberg hook
                var blockProps = useBlockProps ? useBlockProps({
                    className: 'mfe-block-editor-wrapper mfe-block-' + blockData.slug,
                    style: {
                        margin: '16px 0',
                        boxSizing: 'border-box'
                    }
                }) : {
                    className: 'mfe-block-editor-wrapper mfe-block-' + blockData.slug
                };

                // Build sidebar controls and canvas controls
                var sidebarControls = [];
                var canvasControls = [];
                var previewSummary = [];

                if (blockData.fields && Array.isArray(blockData.fields)) {
                    blockData.fields.forEach(function(field) {
                        sidebarControls.push(renderFieldControl(field, attributes, setAttributes, false));
                        canvasControls.push(renderFieldControl(field, attributes, setAttributes, true));

                        var val = attributes[field.name];
                        if (val !== undefined && val !== null && val !== '') {
                            if (field.type === 'image' && val) {
                                var imgUrl = typeof val === 'object' ? val.url : val;
                                previewSummary.push(el('div', { key: field.name, style: { marginBottom: '8px' } },
                                    el('strong', { style: { display: 'block', fontSize: '11px', color: '#64748b', textTransform: 'uppercase', marginBottom: '4px' } }, field.label || field.name),
                                    el('img', { src: imgUrl, style: { maxHeight: '160px', borderRadius: '6px', border: '1px solid #e2e8f0', objectFit: 'contain' } })
                                ));
                            } else if (field.type === 'true_false') {
                                previewSummary.push(el('div', { key: field.name, style: { display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' } },
                                    el('strong', { style: { color: '#475569' } }, (field.label || field.name) + ': '),
                                    el('span', {
                                        style: {
                                            padding: '2px 8px',
                                            borderRadius: '12px',
                                            fontSize: '11px',
                                            fontWeight: '600',
                                            background: val ? '#dcfce7' : '#fee2e2',
                                            color: val ? '#15803d' : '#b91c1c'
                                        }
                                    }, val ? 'Yes' : 'No')
                                ));
                            } else if (field.type === 'color_picker') {
                                previewSummary.push(el('div', { key: field.name, style: { display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' } },
                                    el('strong', { style: { color: '#475569' } }, (field.label || field.name) + ': '),
                                    el('span', { style: { display: 'inline-block', width: '16px', height: '16px', borderRadius: '4px', background: String(val), border: '1px solid #cbd5e1' } }),
                                    el('span', { style: { color: '#334155', fontFamily: 'monospace' } }, String(val))
                                ));
                            } else {
                                previewSummary.push(el('div', { key: field.name, style: { fontSize: '13px', margin: '4px 0' } },
                                    el('strong', { style: { color: '#475569' } }, (field.label || field.name) + ': '),
                                    el('span', { style: { color: '#0f172a' } }, typeof val === 'object' ? JSON.stringify(val) : String(val))
                                ));
                            }
                        }
                    });
                }

                return el(Fragment, null,
                    // Gutenberg Floating Toolbar Controls
                    BlockControls ? el(BlockControls, { key: 'mfe-block-controls' },
                        el(components.ToolbarGroup, null,
                            el(components.ToolbarButton, {
                                icon: 'edit',
                                label: 'Edit Block Fields',
                                isPressed: isEditing,
                                onClick: function() { setIsEditing(true); }
                            }),
                            el(components.ToolbarButton, {
                                icon: 'visibility',
                                label: 'Preview Block Values',
                                isPressed: !isEditing,
                                onClick: function() { setIsEditing(false); }
                            })
                        )
                    ) : null,

                    // Right Sidebar Inspector Controls
                    el(InspectorControls, { key: 'mfe-inspector-controls' },
                        el(components.PanelBody, {
                            title: blockData.title + ' Settings',
                            initialOpen: true
                        },
                            sidebarControls.length ? sidebarControls : el('p', { style: { color: '#64748b', fontSize: '13px', fontStyle: 'italic' } }, 'No fields defined for this block.')
                        )
                    ),

                    // Canvas Element with useBlockProps attached
                    el('div', blockProps,
                        el('div', {
                            className: 'mfe-block-card',
                            style: {
                                border: isSelected ? '2px solid #6366f1' : '1px solid #cbd5e1',
                                borderRadius: '10px',
                                background: '#ffffff',
                                boxShadow: isSelected ? '0 4px 14px rgba(99, 102, 241, 0.12)' : '0 1px 3px rgba(0,0,0,0.05)',
                                overflow: 'hidden',
                                transition: 'all 0.2s ease',
                                fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
                            }
                        },
                            // Header
                            el('div', {
                                style: {
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'space-between',
                                    padding: '12px 18px',
                                    background: '#f8fafc',
                                    borderBottom: '1px solid #e2e8f0'
                                }
                            },
                                el('div', { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
                                    el('span', { className: 'dashicons dashicons-' + (blockData.icon || 'admin-generic'), style: { color: '#6366f1', fontSize: '18px', width: '18px', height: '18px' } }),
                                    el('strong', { style: { fontSize: '14px', color: '#1e293b' } }, blockData.title),
                                    el('span', {
                                        style: {
                                            fontSize: '11px',
                                            background: '#ede9fe',
                                            color: '#6366f1',
                                            padding: '2px 8px',
                                            borderRadius: '999px',
                                            fontWeight: '600'
                                        }
                                    }, 'MetaForge Block')
                                ),
                                el('div', { style: { display: 'flex', gap: '6px' } },
                                    el(components.Button, {
                                        isSmall: true,
                                        variant: isEditing ? 'primary' : 'secondary',
                                        isPrimary: isEditing,
                                        isSecondary: !isEditing,
                                        onClick: function() { setIsEditing(true); }
                                    }, 'Edit Fields'),
                                    el(components.Button, {
                                        isSmall: true,
                                        variant: !isEditing ? 'primary' : 'secondary',
                                        isPrimary: !isEditing,
                                        isSecondary: isEditing,
                                        onClick: function() { setIsEditing(false); }
                                    }, 'Preview')
                                )
                            ),

                            // Body
                            isEditing ?
                                el('div', { style: { padding: '20px' } },
                                    canvasControls.length ?
                                        el('div', {
                                            className: 'mfe-canvas-fields-stack',
                                            style: { display: 'flex', flexDirection: 'column', gap: '18px', width: '100%' }
                                        },
                                            canvasControls.map(function(ctrl, idx) {
                                                return el('div', {
                                                    key: 'mfe-field-row-' + idx,
                                                    className: 'mfe-canvas-field-row',
                                                    style: { width: '100%', boxSizing: 'border-box' }
                                                }, ctrl);
                                            })
                                        ) :
                                        el('p', { style: { color: '#64748b', fontStyle: 'italic', margin: 0, fontSize: '13px' } }, 'No fields defined for this block.')
                                ) :
                                el('div', { style: { padding: '18px' } },
                                    previewSummary.length ?
                                        el('div', { style: { display: 'flex', flexDirection: 'column', gap: '10px' } }, previewSummary) :
                                        el('div', { style: { textAlign: 'center', padding: '24px', color: '#64748b' } },
                                            el('p', { style: { margin: '0 0 12px 0', fontSize: '13px' } }, 'No field values entered yet.'),
                                            el(components.Button, {
                                                variant: 'primary',
                                                isPrimary: true,
                                                isSmall: true,
                                                onClick: function() { setIsEditing(true); }
                                            }, '✏️ Edit Block Fields')
                                        )
                                )
                        )
                    )
                );
            },

            save: function() {
                return null;
            }
        });
    });
})(window.wp);