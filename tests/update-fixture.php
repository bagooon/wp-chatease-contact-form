<?php
define('ABSPATH', '/test/');
function add_filter(...$args) {}
function plugin_basename($path) { return 'chatease-contact-form/chatease-contact-form.php'; }
function wp_safe_remote_get($url, $args) { return $GLOBALS['manifest_response']; }
function wp_remote_retrieve_response_code($response) { return $response['status']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function is_wp_error($object) { return $object instanceof WP_Error; }
function download_url($url, $timeout) { return $GLOBALS['download_file']; }
function wp_delete_file($path) { unlink($path); }
class WP_Error { public $code; public function __construct($code, $message) { $this->code = $code; } }
require __DIR__ . '/../src/updates.php';
function verify_update($condition, $message) {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
}
$package = tempnam(sys_get_temp_dir(), 'wp-pulse-test-');
file_put_contents($package, 'fixture zip');
$GLOBALS['download_file'] = $package;
$manifest = array('version' => '0.5.0', 'sha256' => hash_file('sha256', $package));
$GLOBALS['manifest_response'] = array('status' => 200, 'body' => json_encode($manifest));
$plugin = 'chatease-contact-form/chatease-contact-form.php';
$candidate = ChatEaseUpdates\check_agent_update(false, array(), $plugin);
verify_update($candidate['version'] === '0.5.0', 'new version');
verify_update(ChatEaseUpdates\download_agent_update(false, $candidate['package'], null, array('plugin' => $plugin)) === $package, 'matching hash');
file_put_contents($package, 'altered');
$result = ChatEaseUpdates\download_agent_update(false, $candidate['package'], null, array('plugin' => $plugin));
verify_update(is_wp_error($result) && $result->code === 'chatease_update_checksum', 'invalid checksum rejected');
verify_update(!file_exists($package), 'invalid package removed');
$manifest['version'] = '0.4.1';
$GLOBALS['manifest_response']['body'] = json_encode($manifest);
$candidate = ChatEaseUpdates\check_agent_update(false, array(), $plugin);
verify_update($candidate['version'] === '0.4.1', 'same version is reported for WordPress no_update');
$manifest['version'] = '0.4.0';
$GLOBALS['manifest_response']['body'] = json_encode($manifest);
$candidate = ChatEaseUpdates\check_agent_update(false, array(), $plugin);
verify_update($candidate['version'] === '0.4.0', 'older published version is reported for WordPress no_update');
$manifest['version'] = '../bad';
$GLOBALS['manifest_response']['body'] = json_encode($manifest);
verify_update(ChatEaseUpdates\check_agent_update(false, array(), $plugin) === false, 'invalid version rejected');
$manifest['version'] = '0.5.0';
$manifest['sha256'] = 'invalid';
$GLOBALS['manifest_response']['body'] = json_encode($manifest);
verify_update(ChatEaseUpdates\check_agent_update(false, array(), $plugin) === false, 'invalid hash rejected');
verify_update(ChatEaseUpdates\check_agent_update('untouched', array(), 'other/plugin.php') === 'untouched', 'other plugin ignored');
$GLOBALS['manifest_response']['status'] = 503;
verify_update(ChatEaseUpdates\check_agent_update(false, array(), $plugin) === false, 'unavailable manifest does not advertise an update');
$result = ChatEaseUpdates\download_agent_update(false, 'https://other.example/file.zip', null, array('plugin' => $plugin));
verify_update(is_wp_error($result) && $result->code === 'chatease_update_source', 'invalid update origin rejected');
echo "Agent update fixtures passed\n";
