<?php

namespace ChatEaseUpdates;

if (!defined('ABSPATH')) {
    exit;
}

const UPDATE_ORIGIN = 'https://wp-plugins.hashimoto.dev/chatease-contact-form/';

add_filter('update_plugins_wp-plugins.hashimoto.dev', __NAMESPACE__ . '\\check_agent_update', 10, 3);
add_filter('upgrader_pre_download', __NAMESPACE__ . '\\download_agent_update', 10, 4);

function fetch_agent_manifest()
{
    $response = wp_safe_remote_get(UPDATE_ORIGIN . 'latest.json', array(
        'timeout' => 10,
        'redirection' => 0,
        'limit_response_size' => 8192,
        'headers' => array('Accept' => 'application/json', 'Cache-Control' => 'no-cache'),
    ));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    $manifest = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($manifest) || !isset($manifest['version'], $manifest['sha256']) ||
        !is_string($manifest['version']) || !preg_match('/^\d+\.\d+\.\d+$/D', $manifest['version']) ||
        !is_string($manifest['sha256']) || !preg_match('/^[a-f0-9]{64}$/D', $manifest['sha256'])) {
        return null;
    }
    return $manifest;
}

function check_agent_update($update, $plugin_data, $plugin_file)
{
    if ($plugin_file !== plugin_basename(__DIR__ . '/chatease-contact-form.php')) {
        return $update;
    }
    $manifest = fetch_agent_manifest();
    if (!$manifest) {
        return false;
    }
    return array(
        'id' => UPDATE_ORIGIN,
        'slug' => 'chatease-contact-form',
        'version' => $manifest['version'],
        'package' => UPDATE_ORIGIN . 'chatease-contact-form-' . $manifest['version'] . '.zip',
        'requires_php' => '8.1',
    );
}

function download_agent_update($reply, $package, $upgrader, $extra)
{
    $plugin = plugin_basename(__DIR__ . '/chatease-contact-form.php');
    $target = is_array($extra) && (($extra['plugin'] ?? null) === $plugin ||
        (isset($extra['plugins']) && is_array($extra['plugins']) && in_array($plugin, $extra['plugins'], true)));
    if (!$target) {
        return $reply;
    }
    if ($reply !== false || strpos((string) $package, UPDATE_ORIGIN) !== 0) {
        return new \WP_Error('chatease_update_source', 'ChatEase Contact Formの更新元を確認できませんでした。');
    }
    $manifest = fetch_agent_manifest();
    $expected = $manifest ? UPDATE_ORIGIN . 'chatease-contact-form-' . $manifest['version'] . '.zip' : '';
    if (!$manifest || $package !== $expected) {
        return new \WP_Error('chatease_update_manifest', 'ChatEase Contact Formの更新情報を確認できませんでした。');
    }
    $file = download_url($package, 30);
    if (is_wp_error($file)) {
        return $file;
    }
    $digest = hash_file('sha256', $file);
    if (!is_string($digest) || !hash_equals($manifest['sha256'], $digest)) {
        wp_delete_file($file);
        return new \WP_Error('chatease_update_checksum', 'ChatEase Contact Formの更新ファイルを確認できませんでした。');
    }
    return $file;
}
