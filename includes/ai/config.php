<?php
function ai_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $dir = dirname(__DIR__, 2) . '/config';
    $base = is_file($dir . '/ai.php') ? require $dir . '/ai.php' : [];
    $localFile = $dir . '/ai.local.php';
    $local = is_file($localFile) ? require $localFile : [];
    if (!is_array($base)) $base = [];
    if (!is_array($local)) $local = [];
    $cfg = array_merge($base, $local);
    $envKey = getenv('OPENROUTER_API_KEY');
    if ((empty($cfg['api_key']) || !is_string($cfg['api_key'])) && $envKey) $cfg['api_key'] = $envKey;
    $cfg['api_key'] = isset($cfg['api_key']) && is_string($cfg['api_key']) ? trim($cfg['api_key']) : '';
    return $cfg;
}
