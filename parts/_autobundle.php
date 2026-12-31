<?php
/**
 * SONIC AUTOBUNDLE — BATCH 15 (runtime, tanpa terminal).
 * Membaca daftar file LANGSUNG dari tools/build_bundles.php (satu sumber kebenaran,
 * nol duplikasi daftar). Rebuild hanya bila basi: mtime/ukuran/list berubah.
 * Aman: flock anti-balapan, tulis atomik, gagal = diam (modular/bundle lama tetap jalan).
 * Toggle: $sysconf['template']['sonic_autobundle'] (default 1).
 */
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }

if (!function_exists('sonic_autobundle_lists')) {
    function sonic_autobundle_lists() {
        static $lists = null;
        if ($lists !== null) return $lists;
        $lists = ['css' => [], 'js' => []];
        $tool = dirname(__DIR__) . '/tools/build_bundles.php';
        if (!is_file($tool)) return $lists;
        $src = (string)@file_get_contents($tool);
        if (preg_match('/\$cssFiles\s*=\s*\[(.*?)\];/s', $src, $m)) {
            preg_match_all("/'([^']+)'/", $m[1], $f);
            $lists['css'] = $f[1];
        }
        if (preg_match('/\$jsFiles\s*=\s*\[(.*?)\];/s', $src, $m)) {
            preg_match_all("/'([^']+)'/", $m[1], $f);
            $lists['js'] = $f[1];
        }
        return $lists;
    }
}

if (!function_exists('sonic_autobundle_sig')) {
    function sonic_autobundle_sig($kind, array $names) {
        $base = dirname(__DIR__) . '/assets/' . $kind . '/';
        $rows = [];
        foreach ($names as $n) {
            $p = $base . $n . '.' . $kind;
            if (is_file($p)) $rows[] = [$n, (int)filemtime($p), (int)filesize($p)];
        }
        return [md5(json_encode($rows)), $rows];
    }
}

if (!function_exists('sonic_autobundle_write')) {
    function sonic_autobundle_write($target, $content) {
        $tmp = $target . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $content) === false) return false;
        if (@rename($tmp, $target)) return true;
        /* Windows: rename kadang gagal menimpa — fallback salin */
        if (@copy($tmp, $target)) { @unlink($tmp); return true; }
        @unlink($tmp);
        return false;
    }
}

if (!function_exists('sonic_autobundle')) {
    function sonic_autobundle() {
        static $done = false;
        if ($done) return;
        $done = true;
        global $sysconf;
        if (PHP_SAPI === 'cli') return;
        if ((int)($sysconf['template']['sonic_autobundle'] ?? 1) !== 1) return;

        $root = dirname(__DIR__);
        $cacheDir = function_exists('sonic_cache_dir') ? sonic_cache_dir() : $root . '/cache/sonic';
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
        if (!is_dir($cacheDir) || !is_writable($cacheDir)) return;

        $lock = @fopen($cacheDir . '/autobundle.lock', 'c');
        if (!$lock) return;
        if (!flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); return; } /* sedang dibangun proses lain */

        try {
            $lists = sonic_autobundle_lists();
            foreach (['css', 'js'] as $kind) {
                $names = $lists[$kind];
                if (!$names) continue;
                $target = $root . '/assets/' . $kind . '/sonic.bundle.' . $kind;
                [$sig, $rows] = sonic_autobundle_sig($kind, $names);
                if (!$rows) continue;

                $fresh = false;
                if (is_file($target)) {
                    $head = (string)@file_get_contents($target, false, null, 0, 220);
                    if (preg_match('/sonic-ab:\{"sig":"([a-f0-9]{32})"/', $head, $m)) {
                        $fresh = ($m[1] === $sig);
                    }
                }
                if ($fresh) continue;

                $out = '/* sonic-ab:{"sig":"' . $sig . '","t":' . time() . ',"n":' . count($rows) . '} */' . "\n";
                $base = $root . '/assets/' . $kind . '/';
                foreach ($rows as $r) {
                    $code = (string)@file_get_contents($base . $r[0] . '.' . $kind);
                    if ($kind === 'js') $out .= "\n;/* --- " . $r[0] . ".js --- */\n" . $code . "\n";
                    else                $out .= "\n/* --- " . $r[0] . ".css --- */\n" . $code . "\n";
                }
                sonic_autobundle_write($target, $out);
                @touch($target); /* pastikan mtime naik untuk cache-buster */
            }
        } catch (\Throwable $e) { /* diam: bundle lama / modular tetap melayani */ }

        flock($lock, LOCK_UN);
        fclose($lock);
    }
}