<?php
if (!defined('ABSPATH')) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * Variables expected in this view:
 * @var string $group_name
 * @var string $post_type
 * @var array $fields
 * @var array $all_post_types
 * @var bool $is_edit
 * @var bool $saved
 * @var string|null $validation_error
 * @var array $group
 * @var MetaForge_Loader $this
 * @var int|null $index
 */
?>
<div class="wrap mfe-wrap">
	<?php MetaForge_AdminHeader::render_top_bar('field_groups'); ?>
	<form method="post" id="mfe-group-form">
		<input type="hidden" name="metaforge_save_fields" value="1">
		<input type="hidden" id="metaforge_group_json" name="metaforge_group_json" value="">
		<?php wp_nonce_field('metaforge_save_group', 'metaforge_save_group_nonce'); ?>

		<!-- Sticky top bar -->
		<div class="mfe-top-bar">
			<div class="mfe-top-bar-left">
				<h1><?php echo $is_edit ? 'Edit Field Group' : 'Add Field Group'; ?></h1>
				<input type="text" name="group_name" value="<?php echo esc_attr($group_name); ?>"
					placeholder="Enter group name…" required>
				<?php if (!empty($validation_error)): ?>
					<span class="mfe-badge-inactive">
						<span class="dashicons dashicons-warning"></span>
						<?php echo esc_html($validation_error); ?>
					</span>
				<?php endif; ?>
			</div>
			<div class="mfe-top-bar-right">
				<a href="?page=metaforge" class="mfe-btn-secondary">← Back</a>
				<?php $can_show_group_code = ($is_edit && !empty($fields)); ?>
				<button type="button" onclick="mfeShowGroupCode()"
					class="mfe-btn-secondary mfe-btn-code-modal<?php echo !$can_show_group_code ? ' is-disabled' : ''; ?>"
					<?php echo !$can_show_group_code ? 'disabled="disabled" title="Save field group first to view PHP code"' : 'title="View PHP template code"'; ?>>
					<span class="dashicons dashicons-editor-code"></span>
					PHP Code
				</button>
				<button type="submit" class="mfe-btn-primary mfe-btn-save-header">
					<span class="dashicons dashicons-saved"></span>
					Save Changes
				</button>
			</div>
		</div>

		<?php if ($saved): ?>
			<div class="mfe-notice-success">
				<span class="dashicons dashicons-yes mfe-notice-icon"></span>
				<p><?php esc_html_e('Field group saved.', 'metaforge-engine'); ?></p>
				<button type="button" class="mfe-notice-close"
					aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
			</div>
		<?php endif; ?>

		<div class="mfe-builder-wrap">

			<!-- Fields card -->
			<div class="mfe-card" id="mfe-fields-card">
				<div class="mfe-card-header" onclick="mfeToggleCard(this)">
					<div class="mfe-card-header-left">
						<span class="dashicons dashicons-editor-ul"></span> Fields
					</div>
					<span class="mfe-card-toggle dashicons dashicons-arrow-up-alt2"></span>
				</div>
				<div class="mfe-card-body">
					<div class="mfe-fields-table-header">
						<div class="mfe-cell-drag"></div>
						<div class="mfe-cell-order">#</div>
						<div class="mfe-cell-label">Label</div>
						<div class="mfe-cell-name">Name</div>
						<div class="mfe-cell-type">Type</div>
						<div class="mfe-cell-actions">Actions</div>
					</div>

					<!-- Sortable field list -->
					<div class="mfe-fields mfe-sf-list mfe-sortable">
						<?php foreach ($fields as $i => $field): ?>
							<?php $this->render_builder_field($field, "fields[$i]", $i, 0); ?>
							<?php
						endforeach;
						?>
					</div>

					<div class="mfe-add-field-action mfe-builder-actions">
						<button type="button" class="mfe-btn-add" onclick="addFieldRow()">+ Add Field</button>
						<?php
						$ai_settings = get_option('metaforge_ai_settings', array());
						if (!empty($ai_settings['detect_layout'])):
							?>
							<button type="button" id="mfe-ai-chat-trigger" class="mfe-btn-secondary mfe-ask-ai-btn">
								<span class="dashicons dashicons-format-chat"></span> Ask AI to
								Generate
							</button>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Settings card -->
			<div class="mfe-card" id="mfe-settings-card">
				<div class="mfe-card-header" onclick="mfeToggleCard(this)">
					<div class="mfe-card-header-left">
						<span class="dashicons dashicons-admin-settings"></span> Settings
					</div>
					<span class="mfe-card-toggle dashicons dashicons-arrow-up-alt2"></span>
				</div>
				<div class="mfe-card-body">
					<?php
					// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for block settings display.
					$register_as_block = !empty($group['register_as_block'])
						|| (!empty($index) && is_numeric($index) && (get_post_meta(intval($index), '_metaforge_is_gutenberg_block', true) === '1' || get_post_meta(intval($index), '_mfe_is_gutenberg_block', true) === '1'))
						|| !empty($_GET['is_block']);
					// phpcs:enable WordPress.Security.NonceVerification.Recommended

					$allowed_stabs = array('location', 'presentation', 'group-settings', 'block-settings');
					$active_stab = $register_as_block ? 'block-settings' : 'location';

					// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for active settings tab display.
					if (!empty($_GET['stab'])) {
						$requested_stab = sanitize_key(wp_unslash($_GET['stab']));
						if (in_array($requested_stab, $allowed_stabs, true)) {
							$active_stab = $requested_stab;
						}
					} elseif (!empty($group['active_settings_tab'])) {
						$saved_stab = sanitize_key($group['active_settings_tab']);
						// If this is a block group, ignore legacy unconfigured 'location' default so block-settings remains default.
						if (in_array($saved_stab, $allowed_stabs, true) && (!$register_as_block || $saved_stab !== 'location')) {
							$active_stab = $saved_stab;
						}
					}
					// phpcs:enable WordPress.Security.NonceVerification.Recommended
					?>
					<input type="hidden" name="active_settings_tab" id="mfe-active-settings-tab"
						value="<?php echo esc_attr($active_stab); ?>">
					<ul class="mfe-settings-tabs">
						<li class="<?php echo $active_stab === 'location' ? 'active' : ''; ?>" data-stab="location">
							Location Rules</li>
						<li class="<?php echo $active_stab === 'presentation' ? 'active' : ''; ?>"
							data-stab="presentation">Presentation</li>
						<li class="<?php echo $active_stab === 'group-settings' ? 'active' : ''; ?>"
							data-stab="group-settings">Group Settings</li>
						<li class="<?php echo $active_stab === 'block-settings' ? 'active' : ''; ?>"
							data-stab="block-settings">⬛ Block Settings</li>
					</ul>

					<!-- Location Rules -->
					<div class="mfe-stab-content mfe-stab-location<?php echo $active_stab === 'location' ? ' is-active' : ''; ?>">
						<div class="mfe-location-rules">
							<div class="mfe-rules-label">Rules</div>
							<div class="mfe-rules-sublabel">Show this field group if</div>

							<div class="mfe-rule-groups-wrap">
								<?php
								$location_rules = $group['location_rules'] ?? array();
								if (empty($location_rules)) {
									$location_rules = array(
										array(
											array(
												'param' => 'post_type',
												'operator' => '==',
												'value' => $post_type,
											),
										),
									);
								}

								foreach ($location_rules as $group_index => $rule_group):
									?>
									<div class="mfe-location-rule-group">
										<div class="mfe-location-drag-handle-wrap">
											<span class="mfe-location-drag-handle dashicons dashicons-move"></span>
										</div>
										<div class="mfe-rule-or-label
										<?php
										if ($group_index === 0) {
											echo ' mfe-hidden';
										}
										?>
											">OR</div>

										<?php foreach ($rule_group as $rule_index => $rule): ?>
											<div class="mfe-rule-group
											<?php
											if ($rule_index > 0) {
												echo ' mfe-rule-group-stacked';
											}
											?>
												">
												<span class="mfe-rule-and-label
												<?php
												if ($rule_index === 0) {
													echo ' mfe-hidden';
												}
												?>
													">and</span>

												<select
													name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][param]"
													class="mfe-location-param">
													<option value="post_type" <?php selected($rule['param'], 'post_type'); ?>>
														Post Type</option>
													<option value="page_template" <?php selected($rule['param'], 'page_template'); ?>>Page Template</option>
													<option value="post_status" <?php selected($rule['param'], 'post_status'); ?>>Post Status</option>
													<option value="options_page" <?php selected($rule['param'], 'options_page'); ?>>Options Page</option>
													<option value="taxonomy" <?php selected($rule['param'], 'taxonomy'); ?>>
														Taxonomy</option>
													<option value="user_role" <?php selected($rule['param'], 'user_role'); ?>>
														User Role</option>
													<option value="comment" <?php selected($rule['param'], 'comment'); ?>>
														Comment</option>
												</select>

												<select
													name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][operator]"
													class="mfe-location-operator">
													<option value="==" <?php selected($rule['operator'], '=='); ?>>is equal to
													</option>
													<option value="!=" <?php selected($rule['operator'], '!='); ?>>is not
														equal
														to</option>
												</select>

												<div class="mfe-location-value-wrap">
													<?php if (($rule['param'] ?? '') === 'page_template'): ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<option value="default" <?php selected($rule['value'] ?: '', 'default'); ?>>Default Template</option>
															<?php
															$templates = wp_get_theme()->get_page_templates();
															foreach ($templates as $file => $name):
																?>
																<option value="<?php echo esc_attr($file); ?>" <?php selected($rule['value'] ?: '', $file); ?>>
																	<?php echo esc_html($name); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php elseif (($rule['param'] ?? '') === 'post_status'): ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<?php
															$statuses = get_post_stati(array('internal' => false), 'objects');
															foreach ($statuses as $status_obj):
																?>
																<option value="<?php echo esc_attr($status_obj->name); ?>" <?php selected($rule['value'] ?: '', $status_obj->name); ?>>
																	<?php echo esc_html($status_obj->label); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php elseif (($rule['param'] ?? '') === 'options_page'): ?>
														<?php
														$opts_pages = get_option(MetaForge_OptionsPageManager::OPTION_KEY, array());
														if (!is_array($opts_pages)) {
															$opts_pages = array();
														}
														?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<option value="">— Select Options Page —</option>
															<?php foreach ($opts_pages as $opts_page): ?>
																<option value="<?php echo esc_attr($opts_page['slug']); ?>" <?php selected($rule['value'] ?? '', $opts_page['slug']); ?>>
																	<?php echo esc_html($opts_page['title']); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php elseif (($rule['param'] ?? '') === 'taxonomy'): ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<?php
															$taxonomies = get_taxonomies(array('public' => true), 'objects');
															foreach ($taxonomies as $tax_obj):
																?>
																<option value="<?php echo esc_attr($tax_obj->name); ?>" <?php selected($rule['value'] ?? '', $tax_obj->name); ?>>
																	<?php echo esc_html($tax_obj->label); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php elseif (($rule['param'] ?? '') === 'user_role'): ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<?php
															$roles = wp_roles()->roles;
															foreach ($roles as $role_slug => $role_details):
																?>
																<option value="<?php echo esc_attr($role_slug); ?>" <?php selected($rule['value'] ?? '', $role_slug); ?>>
																	<?php echo esc_html($role_details['name']); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php elseif (($rule['param'] ?? '') === 'comment'): ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<option value="all" <?php selected($rule['value'] ?? '', 'all'); ?>>
																All
																Comments</option>
														</select>
													<?php else:  // Default: post_type ?>
														<select
															name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
															class="mfe-location-value">
															<?php foreach ($all_post_types as $pt): ?>
																<option value="<?php echo esc_attr($pt->name); ?>" <?php selected($rule['value'] ?: $post_type, $pt->name); ?>>
																	<?php echo esc_html($pt->label); ?>
																</option>
															<?php endforeach; ?>
														</select>
													<?php endif; ?>
												</div>

												<?php if ($rule_index === 0): ?>
													<button type="button"
														class="mfe-rule-and-btn mfe-add-location-rule">and</button>
												<?php endif; ?>
												<button type="button" class="button mfe-remove-location-rule"
													title="<?php esc_attr_e('Remove Rule', 'metaforge-engine'); ?>">&times;</button>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endforeach; ?>
							</div>

							<div class="mfe-rule-or-link-wrap">
								<span class="mfe-rule-or-link">or</span>
							</div>
							<?php
							$pts_json = wp_json_encode(
								array_values(
									array_map(
										fn($pt) => array(
											'name' => $pt->name,
											'label' => $pt->label,
										),
										(array) $all_post_types
									)
								)
							);
							$templates_json = wp_json_encode(
								array_map(
									fn($name, $file) => array(
										'name' => $file,
										'label' => $name,
									),
									wp_get_theme()->get_page_templates(),
									array_keys(wp_get_theme()->get_page_templates())
								)
							);
							$statuses_json = wp_json_encode(
								array_values(
									array_map(
										fn($s) => array(
											'name' => $s->name,
											'label' => $s->label,
										),
										get_post_stati(array('internal' => false), 'objects')
									)
								)
							);
							$opts_pages_raw = get_option(MetaForge_OptionsPageManager::OPTION_KEY, array());
							if (!is_array($opts_pages_raw)) {
								$opts_pages_raw = array();
							}
							$opts_pages_json = wp_json_encode(
								array_values(
									array_map(
										fn($p) => array(
											'name' => $p['slug'],
											'label' => $p['title'],
										),
										$opts_pages_raw
									)
								)
							);
							$taxonomies_json = wp_json_encode(
								array_values(
									array_map(
										fn($t) => array(
											'name' => $t->name,
											'label' => $t->label,
										),
										get_taxonomies(array('public' => true), 'objects')
									)
								)
							);
							$user_roles_json = wp_json_encode(
								array_values(
									array_map(
										fn($role_slug, $role_details) => array(
											'name' => $role_slug,
											'label' => $role_details['name'],
										),
										array_keys(wp_roles()->roles),
										wp_roles()->roles
									)
								)
							);
							$comments_json = wp_json_encode(
								array(
									array(
										'name' => 'all',
										'label' => 'All Comments',
									),
								)
							);
							?>
							<button type="button" class="mfe-add-rule-group-btn" id="mfe-add-location-group"
								data-post-types="<?php echo esc_attr($pts_json); ?>"
								data-templates="<?php echo esc_attr($templates_json); ?>"
								data-statuses="<?php echo esc_attr($statuses_json); ?>"
								data-options-pages="<?php echo esc_attr($opts_pages_json); ?>"
								data-taxonomies="<?php echo esc_attr($taxonomies_json); ?>"
								data-user-roles="<?php echo esc_attr($user_roles_json); ?>"
								data-comments="<?php echo esc_attr($comments_json); ?>">
								+ Add rule group
							</button>
						</div>
					</div>

					<?php
					$raw_group_style    = strtolower( (string) ( $group['style'] ?? 'default' ) );
					$group_style        = ( strpos( $raw_group_style, 'seamless' ) !== false ) ? 'seamless' : 'default';
					$raw_group_position = strtolower( (string) ( $group['position'] ?? 'normal' ) );
					$group_position     = ( $raw_group_position === 'side' ) ? 'side' : 'normal';
					$group_active       = isset( $group['active'] ) ? (int) $group['active'] : 1;
					?>
					<!-- Presentation -->
					<div class="mfe-stab-content mfe-stab-presentation<?php echo $active_stab === 'presentation' ? ' is-active' : ''; ?>">
						<div class="mfe-presentation-row">
							<div class="mfe-presentation-label">Style</div>
							<div class="mfe-presentation-input">
								<select name="style">
									<option value="default" <?php selected($group_style, 'default'); ?>>Default (WP Metabox)</option>
									<option value="seamless" <?php selected($group_style, 'seamless'); ?>>Seamless (no metabox)</option>
								</select>
							</div>
						</div>
						<div class="mfe-presentation-row">
							<div class="mfe-presentation-label">Position</div>
							<div class="mfe-presentation-input">
								<select name="position">
									<option value="normal" <?php selected($group_position, 'normal'); ?>>Normal</option>
									<option value="side" <?php selected($group_position, 'side'); ?>>Side</option>
								</select>
							</div>
						</div>
					</div>

					<!-- Group Settings -->
					<div class="mfe-stab-content mfe-stab-group-settings<?php echo $active_stab === 'group-settings' ? ' is-active' : ''; ?>">
						<div class="mfe-presentation-row">
							<div class="mfe-presentation-label">Active</div>
							<div class="mfe-presentation-input">
								<label class="mfe-switch">
									<input type="checkbox" name="active" value="1" <?php checked($group_active, 1); ?>>
									<span>Enable this field group</span>
								</label>
							</div>
						</div>
					</div>

					<!-- Block Settings -->
					<?php
					if (!isset($register_as_block)) {
						$register_as_block = !empty($group['register_as_block']);
					}
					$block_title = esc_attr(!empty($group['block_title']) ? $group['block_title'] : $group_name);
					$block_slug = esc_attr(!empty($group['block_slug']) ? $group['block_slug'] : sanitize_title($group_name));
					$block_category = !empty($group['block_category']) && $group['block_category'] !== 'common' ? $group['block_category'] : 'metaforge';
					$block_icon = esc_attr(!empty($group['block_icon']) ? $group['block_icon'] : 'admin-generic');
					?>
					<div class="mfe-stab-content mfe-stab-block-settings<?php echo $active_stab === 'block-settings' ? ' is-active' : ''; ?>">
						<div class="mfe-presentation-row">
							<div class="mfe-presentation-label">Register as Block
								<small class="mfe-helper-text">Exposes this
									group as a native Gutenberg block</small>
							</div>
							<div class="mfe-presentation-input">
								<label class="mfe-switch">
									<input type="checkbox" name="register_as_block" value="1" id="mfe-register-as-block"
										<?php checked($register_as_block, true); ?>>
									<span>Enable Gutenberg Block</span>
								</label>
							</div>
						</div>
						<div class="mfe-block-settings-fields<?php echo $register_as_block ? '' : ' mfe-hidden'; ?>">
							<div class="mfe-presentation-row">
								<div class="mfe-presentation-label">Block Title</div>
								<div class="mfe-presentation-input">
									<input type="text" name="block_title" id="mfe-block-title"
										value="<?php echo esc_attr($block_title); ?>" placeholder="e.g. Hero Banner"
										class="regular-text">
								</div>
							</div>
							<div class="mfe-presentation-row">
								<div class="mfe-presentation-label">Block Slug <small class="mfe-helper-text">No spaces.
										Used as block
										identifier.</small></div>
								<div class="mfe-presentation-input">
									<input type="text" name="block_slug" id="mfe-block-slug"
										value="<?php echo esc_attr($block_slug); ?>" placeholder="e.g. hero-banner"
										class="regular-text">
									<p class="description">Registered as
										<code>metaforge/<span id="mfe-block-slug-preview"><?php echo esc_html($block_slug ?: 'your-slug'); ?></span></code>
									</p>
								</div>
							</div>
							<div class="mfe-presentation-row">
								<div class="mfe-presentation-label">Category</div>
								<div class="mfe-presentation-input">
									<select name="block_category">
										<option value="metaforge" <?php selected($block_category, 'metaforge'); ?>>
											MetaForge</option>
										<option value="text" <?php selected($block_category, 'text'); ?>>Text</option>
										<option value="media" <?php selected($block_category, 'media'); ?>>Media
										</option>
										<option value="design" <?php selected($block_category, 'design'); ?>>Design
										</option>
										<option value="widgets" <?php selected($block_category, 'widgets'); ?>>Widgets
										</option>
									</select>
								</div>
							</div>
							<div class="mfe-presentation-row">
								<div class="mfe-presentation-label">Icon <small class="mfe-helper-text">Dashicons
										slug</small></div>
								<div class="mfe-presentation-input">
									<input type="text" name="block_icon" value="<?php echo esc_attr($block_icon); ?>"
										placeholder="e.g. admin-generic" class="regular-text">
									<p class="description">Any <a
											href="https://developer.wordpress.org/resource/dashicons/"
											target="_blank">Dashicons</a> slug without the <code>dashicons-</code>
										prefix.</p>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>


		</div><!-- /.mfe-builder-wrap -->
		<div class="mfe-bottom-bar">
			<a href="<?php echo esc_url(admin_url('admin.php?page=metaforge')); ?>"
				class="mfe-btn-secondary mfe-btn-cancel">Cancel</a>
			<button type="submit" class="mfe-btn-primary">
				<span class="dashicons dashicons-saved"></span> Save Changes
			</button>
		</div>
	</form>

	<!-- ══ MFE AI Chatbot Panel ══ -->
	<div id="mfe-ai-chat-overlay"></div>
	<div id="mfe-ai-chat-panel" class="mfe-ai-chat-panel">
		<div class="mfe-chat-header">
			<div class="mfe-chat-header-left">
				<div class="mfe-chat-avatar">
					<span class="dashicons dashicons-admin-network"></span>
				</div>
				<div>
					<div class="mfe-chat-title">MetaForge AI</div>
					<div class="mfe-chat-subtitle">Field Builder Assistant</div>
				</div>
			</div>
			<button type="button" id="mfe-ai-chat-close" class="mfe-chat-close-btn" title="Close">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>
		<div class="mfe-chat-messages" id="mfe-chat-messages">
			<div class="mfe-chat-bubble mfe-chat-ai">
				<div class="mfe-bubble-avatar"><span class="dashicons dashicons-admin-network"></span></div>
				<div class="mfe-bubble-content">
					<p>👋 Hi! I'm your MetaForge AI assistant.</p>
					<p>Tell me what kind of fields you need, and I'll generate them instantly!</p>
					<ul class="mfe-chat-examples-list">
						<li><strong>Describe:</strong> <em>"Add Name, Email, and Phone"</em></li>
						<li><strong><?php echo metaforge_is_pro_active() ? 'Repeater Wizard:' : 'Layout Wizard:'; ?></strong>
							<em>"create page layout"</em>
						</li>
						<li><strong>Fresh Layout:</strong> <em>"new layout group"</em></li>
						<li><strong>Import JSON:</strong> Type <em>"import"</em> to paste raw fields</li>
					</ul>
				</div>
			</div>
		</div>
		<div class="mfe-chat-typing" id="mfe-chat-typing">
			<div class="mfe-chat-bubble mfe-chat-ai">
				<div class="mfe-bubble-avatar"><span class="dashicons dashicons-admin-network"></span></div>
				<div class="mfe-bubble-content">
					<div class="mfe-typing-dots"><span></span><span></span><span></span></div>
				</div>
			</div>
		</div>
		<div class="mfe-chat-input-wrap">
			<textarea id="mfe-ai-chat-input" class="mfe-chat-textarea"
				placeholder="Describe the fields you need… (Press Enter to send)" rows="2"></textarea>
			<button type="button" id="mfe-ai-chat-send" class="mfe-chat-send-btn">
				<span class="dashicons dashicons-arrow-right-alt2"></span>
			</button>
		</div>
		<div class="mfe-chat-footer">
			<span class="dashicons dashicons-shield mfe-chat-footer-icon"></span>
			Powered by MetaForge AI · Fields will be added to your group
		</div>
	</div>
	<?php MetaForge_AdminHeader::render_footer(); ?>
</div><!-- /.mfe-wrap -->

<!-- PHP Template Code Generator Modal -->
<div id="metaforge-php-code-modal" class="metaforge-template-modal-overlay">
	<div class="metaforge-template-modal-box">
		<div class="metaforge-template-modal-header">
			<div class="metaforge-template-modal-title">
				<span class="dashicons dashicons-editor-code"></span>
				PHP Template Code
			</div>
			<div class="metaforge-template-modal-actions">
				<button type="button" id="mfe-copy-code" class="mfe-btn-primary mfe-btn-sm">
					<span class="dashicons dashicons-admin-page"></span> Copy Code
				</button>
				<button type="button" id="mfe-close-modal" class="metaforge-template-modal-close">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>
		</div>
		<div class="metaforge-template-modal-body">
			<p class="mfe-code-desc">Copy this block to the top of your layout template to extract fields into
				variables.</p>
			<div class="mfe-code-viewport">
				<pre id="mfe-generated-code"><code></code></pre>
			</div>
		</div>
	</div>
</div>

<script type="text/html" id="mfe-field-template">
	<?php $this->render_builder_field(array(), 'MFE_FIELD_PREFIX', 'MFE_INDEX', 0, true); ?>
</script>