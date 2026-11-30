<?php
/**
 * Deploy endpoint: install a new version of the S1 Sports theme or this plugin from a zip sent over
 * the REST API, the same way as "Upload theme/plugin" -> "Replace current with uploaded" in
 * wp-admin. Used by scripts/deploy.mjs, so a release can be made from any computer or a cloud
 * session without handling zip files by hand.
 *
 *   GET  /wp-json/s1/v1/deploy                    installed versions, whether deploys can run, the last deploys
 *   POST /wp-json/s1/v1/deploy  type=theme|plugin, package=<zip>, ref=<git commit, optional>
 *
 * Only for users who may install and update themes/plugins (administrators), authenticated with an
 * Application Password. Only the two S1 Sports packages are accepted: the zip must hold exactly one
 * folder, s1sports-theme/ or s1sports-content/, with the expected main file and a version. Anything
 * else is refused before WordPress sees it. Rollback = deploy an older commit.
 */
defined('ABSPATH') || exit;

const S1_DEPLOY_PACKAGES = [
    'theme' => ['folder' => 's1sports-theme', 'main' => 'style.css', 'caps' => ['install_themes', 'update_themes']],
    'plugin' => ['folder' => 's1sports-content', 'main' => 's1sports-content.php', 'caps' => ['install_plugins', 'update_plugins']],
];
const S1_DEPLOY_MAX_BYTES = 30 * 1024 * 1024;

add_action('rest_api_init', function (): void {
    register_rest_route('s1/v1', '/deploy', [
        [
            'methods' => 'GET',
            'callback' => 's1_deploy_status',
            'permission_callback' => static fn(): bool => current_user_can('install_themes') && current_user_can('install_plugins'),
        ],
        [
            'methods' => 'POST',
            'callback' => 's1_deploy_install',
            'permission_callback' => static function (WP_REST_Request $request): bool {
                $package = S1_DEPLOY_PACKAGES[(string) $request->get_param('type')] ?? null;
                if (!$package) return current_user_can('install_themes') && current_user_can('install_plugins');
                foreach ($package['caps'] as $cap) if (!current_user_can($cap)) return false;
                return true;
            },
        ],
    ]);
});

function s1_deploy_installed(): array {
    $theme = wp_get_theme('s1sports-theme');
    $plugin_file = WP_PLUGIN_DIR . '/s1sports-content/s1sports-content.php';
    $plugin = is_readable($plugin_file) ? get_file_data($plugin_file, ['Version' => 'Version']) : ['Version' => ''];
    return [
        'theme' => ['version' => $theme->exists() ? (string) $theme->get('Version') : '', 'active' => get_template() === 's1sports-theme'],
        'plugin' => ['version' => (string) $plugin['Version'], 'active' => s1_deploy_plugin_active('s1sports-content/s1sports-content.php')],
    ];
}

function s1_deploy_plugin_active(string $file): bool {
    if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    return is_plugin_active($file);
}

/** Why a deploy cannot run on this server, or ''. */
function s1_deploy_blocker(): string {
    if (defined('DISALLOW_FILE_MODS') && DISALLOW_FILE_MODS) return 'DISALLOW_FILE_MODS is set in wp-config.php, so WordPress may not install themes or plugins.';
    if (!class_exists('ZipArchive')) return 'PHP has no ZipArchive, so the package cannot be checked.';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $method = get_filesystem_method([], WP_CONTENT_DIR);
    if ($method !== 'direct') return 'WordPress writes files with "' . $method . '", which needs FTP details; deploys need direct file access.';
    return '';
}

function s1_deploy_status(): WP_REST_Response {
    return new WP_REST_Response([
        'installed' => s1_deploy_installed(),
        'can_deploy' => s1_deploy_blocker() === '',
        'blocker' => s1_deploy_blocker(),
        'max_bytes' => S1_DEPLOY_MAX_BYTES,
        'log' => array_values((array) get_option('s1_deploy_log', [])),
    ]);
}

/** Check the zip: one top folder with the expected name, the main file with a version, no odd paths. */
function s1_deploy_check_zip(string $file, array $package): array {
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) return ['error' => 'The package is not a readable zip file.'];
    $folder = $package['folder'] . '/';
    $main = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (strpos($name, $folder) !== 0 || strpos($name, '..') !== false || strpos($name, '\\') !== false) {
            $zip->close();
            return ['error' => 'The zip may only contain the folder ' . $folder . ' (found "' . $name . '").'];
        }
        if ($name === $folder . $package['main']) $main = (string) $zip->getFromIndex($i);
    }
    $zip->close();
    if ($main === '') return ['error' => 'The zip has no ' . $folder . $package['main'] . '.'];
    if (!preg_match('/^[ \t\/*#@]*Version:\s*([0-9][0-9A-Za-z.\-]*)/mi', $main, $m)) return ['error' => 'No Version in ' . $package['main'] . '.'];
    return ['version' => $m[1]];
}

function s1_deploy_install(WP_REST_Request $request) {
    $type = (string) $request->get_param('type');
    $package = S1_DEPLOY_PACKAGES[$type] ?? null;
    if (!$package) return new WP_Error('s1_deploy_type', 'type must be "theme" or "plugin".', ['status' => 400]);
    $blocker = s1_deploy_blocker();
    if ($blocker !== '') return new WP_Error('s1_deploy_blocked', $blocker, ['status' => 409]);

    $files = $request->get_file_params();
    $upload = $files['package'] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $upload['tmp_name'])) {
        return new WP_Error('s1_deploy_file', 'Send the zip as the multipart field "package".', ['status' => 400]);
    }
    if ((int) $upload['size'] > S1_DEPLOY_MAX_BYTES) return new WP_Error('s1_deploy_size', 'The zip is larger than ' . S1_DEPLOY_MAX_BYTES . ' bytes.', ['status' => 413]);

    $check = s1_deploy_check_zip((string) $upload['tmp_name'], $package);
    if (isset($check['error'])) return new WP_Error('s1_deploy_package', $check['error'], ['status' => 422]);

    // The upgrader wants a file name ending in .zip.
    $zip_path = trailingslashit(get_temp_dir()) . $package['folder'] . '-' . wp_generate_password(12, false) . '.zip';
    if (!move_uploaded_file((string) $upload['tmp_name'], $zip_path)) {
        return new WP_Error('s1_deploy_tmp', 'Could not store the uploaded zip on the server.', ['status' => 500]);
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/theme.php';
    WP_Filesystem();

    $before = s1_deploy_installed()[$type]['version'];
    $skin = new WP_Ajax_Upgrader_Skin();
    $upgrader = $type === 'theme' ? new Theme_Upgrader($skin) : new Plugin_Upgrader($skin);
    $result = $upgrader->install($zip_path, ['overwrite_package' => true, 'clear_update_cache' => true]);
    @unlink($zip_path);

    if (is_wp_error($result) || $result !== true || $skin->get_errors()->has_errors()) {
        $error = is_wp_error($result) ? $result : $skin->get_errors();
        $message = $error->has_errors() ? $error->get_error_message() : 'WordPress could not install the package.';
        return new WP_Error('s1_deploy_failed', $message, ['status' => 500, 'log' => $skin->get_upgrade_messages()]);
    }

    // The plugin replaces itself here: read the new version from disk, not from the loaded code.
    clearstatcache();
    wp_clean_themes_cache();
    $after = s1_deploy_installed()[$type]['version'];
    $user = wp_get_current_user();
    $log = (array) get_option('s1_deploy_log', []);
    array_unshift($log, [
        'time' => current_time('mysql'),
        'type' => $type,
        'from' => $before,
        'to' => $after,
        'ref' => substr(sanitize_text_field((string) $request->get_param('ref')), 0, 40),
        'user' => $user ? $user->user_login : '',
    ]);
    update_option('s1_deploy_log', array_slice($log, 0, 20), false);

    return new WP_REST_Response([
        'type' => $type,
        'from' => $before,
        'to' => $after,
        'expected' => $check['version'],
        'installed' => s1_deploy_installed(),
        'messages' => $skin->get_upgrade_messages(),
    ]);
}
