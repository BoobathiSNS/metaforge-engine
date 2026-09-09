<?php

if (!defined('ABSPATH')) {
    exit;
}

class MFE_AISettings
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu'], 50);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_ajax_mfe_ai_test_connection', [$this, 'test_connection']);
    }

    public function test_connection()
    {
        check_ajax_referer('mfe_ai_test_connection_nonce', 'nonce');

        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }
        
        $test_key   = sanitize_text_field(wp_unslash($_POST['api_key'] ?? ''));
        $test_model = sanitize_text_field(wp_unslash($_POST['model'] ?? ''));

        if (empty($test_key)) {
            wp_send_json_error(['message' => 'Please enter an API key to test.']);
        }

        $clean_test_key = class_exists('MFE_APIClient') ? MFE_APIClient::decrypt_key($test_key) : $test_key;

        // Temporarily override the saved options so the client uses the unsaved ones
        add_filter('pre_option_mfe_ai_settings', function() use ($clean_test_key, $test_model) {
            return [
                'api_key' => $clean_test_key,
                'model'   => $test_model
            ];
        });

        // This is a dry run with minimal tokens
        $client = new MFE_APIClient();

        $system = "You are a test script. Respond with exactly 'OK'.";
        $user   = "Test connection.";
        
        $response = $client->generate($system, $user, false);
        
        if (is_wp_error($response)) {
            $error_data = $response->get_error_data();
            $retry      = isset($error_data['retry_after']) ? intval($error_data['retry_after']) : 0;
            wp_send_json_error([
                'message'     => $response->get_error_message(),
                'code'        => $response->get_error_code(),
                'retry_after' => $retry
            ]);
        }
        
        wp_send_json_success(['message' => 'Connection successful! Engine is ready.']);
    }

    public function admin_menu()
    {
        add_submenu_page(
            'metaforge',
            'AI Settings',
            'AI Settings',
            'manage_metaforge',
            'mfe_ai_settings',
            [$this, 'admin_page']
        );
    }

    public function register_settings()
    {
        register_setting('mfe_ai_settings_group', 'mfe_ai_settings', [$this, 'sanitize_settings']);
    }

    public function sanitize_settings($input)
    {
        $sanitized = [];
        if (isset($input['license_key'])) {
            $sanitized['license_key'] = sanitize_text_field($input['license_key']);
        }
        if (isset($input['api_key'])) {
            $raw_key = sanitize_text_field($input['api_key']);
            $sanitized['api_key'] = class_exists('MFE_APIClient') ? MFE_APIClient::encrypt_key($raw_key) : $raw_key;
        }
        if (isset($input['model'])) {
            $sanitized['model'] = sanitize_text_field($input['model']);
        }
        $sanitized['detect_layout'] = isset($input['detect_layout']) ? '1' : '0';
        $sanitized['generate_schema'] = isset($input['generate_schema']) ? '1' : '0';
        $sanitized['fallback_ai'] = isset($input['fallback_ai']) ? '1' : '0';

        if (isset($input['telemetry_consent']) && $input['telemetry_consent'] === '1') {
            update_option('mfe_telemetry_consent', 'yes');
            $sanitized['telemetry_consent'] = '1';
        } else {
            update_option('mfe_telemetry_consent', 'no');
            $sanitized['telemetry_consent'] = '0';
        }

        return $sanitized;
    }

    public function admin_page()
    {
        if (!current_user_can('manage_metaforge')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        if (isset($_GET['settings-updated']) && sanitize_text_field(wp_unslash($_GET['settings-updated']))) {
            add_settings_error('mfe_ai_messages', 'mfe_ai_message', 'Settings Saved Successfully', 'updated');
        }

        $options = get_option('mfe_ai_settings', [
            'license_key' => '',
            'api_key'     => '',
            'model'       => 'gemini-2.0-flash-lite',
            'detect_layout'   => '0',
            'generate_schema' => '0',
            'fallback_ai'     => '0',
            'telemetry_consent' => '0'
        ]);

        $options['telemetry_consent'] = (get_option('mfe_telemetry_consent', 'no') === 'yes') ? '1' : '0';

        ?>
        <div class="wrap mfe-wrap">
            <div class="mfe-top-bar">
                <div class="mfe-top-bar-left">
                    <h1>AI Settings &amp; License</h1>
                </div>
                <div class="mfe-top-bar-right">
                    <a href="https://github.com/BoobathiSNS/metaforge_engine#readme" target="_blank" class="mfe-btn-secondary" style="text-decoration:none;">
                        <span class="dashicons dashicons-book-alt"></span> Documentation
                    </a>
                </div>
            </div>

            <?php
            $errors = get_settings_errors('mfe_ai_messages');
            foreach ($errors as $error) {
                $class = ($error['type'] === 'error') ? 'mfe-notice-error' : 'mfe-notice-success';
                echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($error['message']) . '</p></div>';
            }
            if (!defined('AUTH_KEY')) {
                echo '<div class="notice notice-warning inline" style="margin-bottom:16px;"><p><strong>🔒 Security Recommendation:</strong> <code>AUTH_KEY</code> is not explicitly set in <code>wp-config.php</code>. Define a unique <code>AUTH_KEY</code> or <code>MFE_AI_API_KEY</code> in <code>wp-config.php</code> for maximum API key encryption security.</p></div>';
            }
            ?>

            <div class="mfe-builder-wrap">
                <form action="options.php" method="post">
                    <?php settings_fields('mfe_ai_settings_group'); ?>

                    <!-- MetaForge Pro License Key Card -->
                    <?php
                    $lic_mgr = MFE_LicenseManager::get_instance();
                    $license_key = $options['license_key'] ?? '';
                    $tier_info = $lic_mgr->parse_license_tier($license_key);
                    $current_domain = $lic_mgr->get_current_domain();
                    $is_valid = $lic_mgr->is_license_valid();
                    ?>
                    <div class="mfe-card" style="margin-bottom: 20px; border-left: 4px solid <?php echo $is_valid ? '#10b981' : '#ef4444'; ?>; background:#fff; border-radius:8px; border-top:1px solid #e2e8f0; border-right:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                        <div class="mfe-card-header" style="display:flex; justify-content:space-between; align-items:center; padding:16px 24px; background:#f8fafc; border-bottom:1px solid #e2e8f0; border-top-right-radius:8px;">
                            <div class="mfe-card-header-left" style="font-weight:700; font-size:1rem; color:#0f172a; display:flex; align-items:center; gap:8px;">
                                <span class="dashicons dashicons-shield-alt" style="color:#2563eb;"></span> MetaForge Pro License &amp; Domain Activation
                            </div>
                            <?php if (!empty($license_key)): ?>
                                <?php if ($is_valid): ?>
                                    <span style="background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; padding:5px 14px; border-radius:20px; font-weight:700; font-size:0.82rem; display:inline-flex; align-items:center; gap:6px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        ✓ <?php echo esc_html($tier_info['tier']); ?> Active
                                    </span>
                                <?php else: ?>
                                    <span style="background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:5px 14px; border-radius:20px; font-weight:700; font-size:0.82rem; display:inline-flex; align-items:center; gap:6px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        ❌ Invalid License Key
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="mfe-card-body">
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row">MetaForge License Key</th>
                                    <td>
                                        <?php $has_license = !empty($license_key); ?>
                                        <div style="display:flex; align-items:center; max-width:600px; gap:8px;">
                                            <div style="position:relative; flex-grow:1; display:flex; align-items:center;">
                                                <input type="password" name="mfe_ai_settings[license_key]" id="mfe-license-key"
                                                    value="<?php echo esc_attr($license_key); ?>" class="regular-text"
                                                    placeholder="e.g. MF-STARTER-xxxx, MF-PRO-xxxx, or MF-ENT-xxxx"
                                                    style="width: 100%; font-family: monospace; font-weight: bold; letter-spacing: 1px; padding-right: 36px; <?php echo $has_license ? 'background:#f3f4f6; cursor:not-allowed;' : ''; ?>" <?php echo $has_license ? 'readonly="readonly"' : ''; ?> />
                                                
                                                <button type="button" class="mfe-toggle-eye-btn" data-target="#mfe-license-key" title="Toggle visibility"
                                                    style="position:absolute; right:8px; background:none; border:none; cursor:pointer; color:#64748b; padding:4px; display:flex; align-items:center;">
                                                    <span class="dashicons dashicons-visibility" style="font-size:1.1rem; width:1.1rem; height:1.1rem;"></span>
                                                </button>
                                            </div>

                                            <?php if ($has_license): ?>
                                                <button type="button" class="button mfe-edit-license-btn">Edit</button>
                                            <?php else: ?>
                                                <button type="button" class="button mfe-edit-license-btn" style="display:none;">Edit</button>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($has_license && !$is_valid): ?>
                                            <div id="mfe-license-status-msg" style="margin-top: 8px; color: #dc2626; font-weight: 600; font-size: 0.85rem; display:flex; align-items:center; gap:6px;">
                                                <span class="dashicons dashicons-dismiss"></span> Invalid License Key format. Please enter a valid key (e.g. MF-PRO-xxxx or MF-ENT-xxxx).
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div style="margin-top: 12px; background: rgba(0,0,0,0.03); border: 1px solid #e5e7eb; padding: 12px 16px; border-radius: 6px; max-width: 600px;">
                                            <div style="display:flex; justify-content:space-between; margin-bottom: 6px; font-size: 0.88rem;">
                                                <span><strong>Current Site Domain:</strong> <code><?php echo esc_html($current_domain); ?></code></span>
                                                <span><strong>Allowed Site Limit:</strong> 
                                                    <?php 
                                                    if ($tier_info['max_sites'] >= 999999) {
                                                        echo '<strong style="color:#10b981;">Unlimited Sites</strong>';
                                                    } else {
                                                        echo '<strong>' . intval($tier_info['max_sites']) . ' ' . ($tier_info['max_sites'] === 1 ? 'Site' : 'Sites') . '</strong>';
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="description" style="margin: 0; font-size: 0.82rem; color: #6b7280;">
                                                <strong>How Restrictions Work:</strong><br>
                                                • <strong>1 Site (Starter):</strong> Restricts key usage to 1 active domain activation.<br>
                                                • <strong>Multi-Site (Developer Pro):</strong> Supports up to 5 or 25 active domain activations.<br>
                                                • <strong>Unlimited (Enterprise):</strong> Unrestricted domain activations across unlimited client sites.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- AI API Key Configuration Card -->
                    <div class="mfe-card" style="margin-bottom: 20px;">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-admin-network"></span> AI Provider API Configuration
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row">Provider API Key</th>
                                    <td>
                                        <?php 
                                        $has_key = !empty($options['api_key']); 
                                        $display_api_key = class_exists('MFE_APIClient') ? MFE_APIClient::decrypt_key($options['api_key']) : $options['api_key'];
                                        ?>
                                        <div style="display:flex; align-items:center; max-width:600px; gap:8px;">
                                            <div style="position:relative; flex-grow:1; display:flex; align-items:center;">
                                                <input type="password" name="mfe_ai_settings[api_key]" id="mfe-ai-api-key"
                                                    value="<?php echo esc_attr($display_api_key); ?>" class="regular-text"
                                                    style="width: 100%; padding-right: 36px; <?php echo $has_key ? 'background:#f3f4f6; cursor:not-allowed;' : ''; ?>" <?php echo $has_key ? 'readonly="readonly"' : ''; ?> />
                                                
                                                <button type="button" class="mfe-toggle-eye-btn" data-target="#mfe-ai-api-key" title="Toggle visibility"
                                                    style="position:absolute; right:8px; background:none; border:none; cursor:pointer; color:#64748b; padding:4px; display:flex; align-items:center;">
                                                    <span class="dashicons dashicons-visibility" style="font-size:1.1rem; width:1.1rem; height:1.1rem;"></span>
                                                </button>
                                            </div>

                                            <?php if ($has_key): ?>
                                                <button type="button" class="button mfe-edit-api-btn">Edit</button>
                                                <button type="button" class="button mfe-ai-test-btn" style="display:none;">Test Connection</button>
                                            <?php else: ?>
                                                <button type="button" class="button mfe-edit-api-btn" style="display:none;">Edit</button>
                                                <button type="button" class="button mfe-ai-test-btn">Test Connection</button>
                                            <?php endif; ?>
                                        </div>

                                        <div id="mfe-ai-test-result" style="margin-top: 10px; <?php echo $has_key ? 'display:block;' : 'display:none;'; ?>">
                                            <?php if ($has_key): ?>
                                                <span style="color: #10b981; font-weight: 500;"><span class="dashicons dashicons-yes-alt"></span> API Key Configured</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="description">
                                            Your API key is stored securely using AES-256-CBC encryption in the database.<br>
                                            <strong>DeepSeek:</strong> Get your key at <a href="https://platform.deepseek.com/api_keys" target="_blank">platform.deepseek.com</a><br>
                                            <strong>Google Gemini:</strong> Get a free API key at <a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com</a><br>
                                            <strong>Groq (Fast / Free Llama 3):</strong> Get a free tier key at <a href="https://console.groq.com/keys" target="_blank">console.groq.com</a><br>
                                            <strong>OpenAI:</strong> Get an API key at <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a><br>
                                            <strong>Anthropic (Claude):</strong> Get a key at <a href="https://console.anthropic.com/settings/keys" target="_blank">console.anthropic.com</a><br>
                                            <strong>OpenRouter:</strong> Universal gateway key at <a href="https://openrouter.ai/keys" target="_blank">openrouter.ai</a>
                                        </p>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">AI Model Selection</th>
                                    <td>
                                        <select name="mfe_ai_settings[model]" style="width: 100%; max-width: 600px;" id="mfe-ai-model-select">
                                            <optgroup label="— DeepSeek Direct API">
                                                <option value="deepseek-chat" <?php selected($options['model'], 'deepseek-chat'); ?>>DeepSeek V3 (High Intelligence, Low Cost)</option>
                                                <option value="deepseek-reasoner" <?php selected($options['model'], 'deepseek-reasoner'); ?>>DeepSeek R1 (Deep Reasoning Engine)</option>
                                            </optgroup>
                                            <optgroup label="— Groq (Fast Free Tier API)">
                                                <option value="deepseek-r1-distill-llama-70b" <?php selected($options['model'], 'deepseek-r1-distill-llama-70b'); ?>>DeepSeek R1 Distill Llama 70B (Groq Fast)</option>
                                                <option value="llama-3.3-70b-versatile" <?php selected($options['model'], 'llama-3.3-70b-versatile'); ?>>Llama 3.3 70B (Versatile &amp; Fast)</option>
                                                <option value="llama-3.1-8b-instant" <?php selected($options['model'], 'llama-3.1-8b-instant'); ?>>Llama 3.1 8B (Extremely Fast ⚡)</option>
                                            </optgroup>
                                            <optgroup label="— Google Gemini">
                                                <option value="gemini-2.5-flash" <?php selected($options['model'], 'gemini-2.5-flash'); ?>>Gemini 2.5 Flash (Recommended ⚡)</option>
                                                <option value="gemini-2.5-pro" <?php selected($options['model'], 'gemini-2.5-pro'); ?>>Gemini 2.5 Pro (Advanced Reasoning)</option>
                                                <option value="gemini-2.0-flash-lite" <?php selected($options['model'], 'gemini-2.0-flash-lite'); ?>>Gemini 2.0 Flash Lite (Free &amp; Super Fast)</option>
                                                <option value="gemini-2.0-flash" <?php selected($options['model'], 'gemini-2.0-flash'); ?>>Gemini 2.0 Flash</option>
                                                <option value="gemini-1.5-pro" <?php selected($options['model'], 'gemini-1.5-pro'); ?>>Gemini 1.5 Pro</option>
                                            </optgroup>
                                            <optgroup label="— OpenAI">
                                                <option value="gpt-4o-mini" <?php selected($options['model'], 'gpt-4o-mini'); ?>>GPT-4o Mini (Fast &amp; Cost-effective)</option>
                                                <option value="gpt-4o" <?php selected($options['model'], 'gpt-4o'); ?>>GPT-4o (Omni Benchmark Leader)</option>
                                                <option value="gpt-4.5-preview" <?php selected($options['model'], 'gpt-4.5-preview'); ?>>GPT-4.5 Preview</option>
                                                <option value="o3-mini" <?php selected($options['model'], 'o3-mini'); ?>>o3-mini (Reasoning Model)</option>
                                                <option value="o1" <?php selected($options['model'], 'o1'); ?>>o1 (Full Reasoning Model)</option>
                                            </optgroup>
                                            <optgroup label="— Anthropic Claude">
                                                <option value="claude-3-7-sonnet" <?php selected($options['model'], 'claude-3-7-sonnet'); ?>>Claude 3.7 Sonnet (Hybrid Reasoning)</option>
                                                <option value="claude-3-5-sonnet" <?php selected($options['model'], 'claude-3-5-sonnet'); ?>>Claude 3.5 Sonnet</option>
                                                <option value="claude-3-5-haiku" <?php selected($options['model'], 'claude-3-5-haiku'); ?>>Claude 3.5 Haiku (Fast)</option>
                                                <option value="claude-3-opus" <?php selected($options['model'], 'claude-3-opus'); ?>>Claude 3 Opus</option>
                                            </optgroup>
                                            <optgroup label="— OpenRouter Gateway">
                                                <option value="openrouter/auto" <?php selected($options['model'], 'openrouter/auto'); ?>>OpenRouter Auto Route</option>
                                            </optgroup>
                                        </select>
                                        <p class="description">Select the target AI model. Ensure your API Key corresponds to your chosen provider key.</p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="mfe-card" style="margin-bottom: 20px;">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-admin-generic"></span> Feature Toggles
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row">Smart Layout Detection</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[detect_layout]" value="1" <?php checked($options['detect_layout'], '1'); ?> />
                                            Enable AI-suggested UI layouts based on field types
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">Schema Generation</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[generate_schema]" value="1" <?php checked($options['generate_schema'], '1'); ?> />
                                            Automatically generate structured schema (JSON-LD) for SEO
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">Fallback AI Generation</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[fallback_ai]" value="1" <?php checked($options['fallback_ai'], '1'); ?> />
                                            Allow AI to generate placeholder content when fields are left blank
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">SaaS Telemetry Option</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[telemetry_consent]" value="1" <?php checked($options['telemetry_consent'], '1'); ?> />
                                            Enable SaaS Telemetry Opt-in (Anonymous usage telemetry to improve AI performance and suggestions)
                                        </label>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <p class="submit">
                        <button type="submit" class="mfe-btn-primary">Save Settings</button>
                    </p>
                </form>
            </div>
        </div>
        <?php
    }
}
