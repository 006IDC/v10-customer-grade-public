<?php
// Independent, explicit repair for the one verified native PromoCode 4.2.3 file.
// Requires PHP 7.4 CLI. It is deliberately not part of any plugin installer.
const BEFORE_SHA256 = '729c4714e4eccb43cd73e347910ea1765d05efa532f76dca1b4be1fc44a15242';
const AFTER_SHA256 = 'be124c4043629e641cb5a3d50978879d52a94abf6415c79b0fa2ad53752e7e7d';
const RELATIVE_FILE = 'public/plugins/addon/promo_code/model/PromoCodeModel.php';

function stopWith($message)
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if (PHP_SAPI !== 'cli' || $argc !== 3 || !in_array($argv[1], ['--check', '--apply'], true)) {
    stopWith('用法：php promocode-423-single-user-once.php --check|--apply /absolute/path/to/V10');
}
$root = realpath($argv[2]);
if ($root === false || !is_dir($root)) {
    stopWith('站点根目录不存在');
}
$target = $root . DIRECTORY_SEPARATOR . RELATIVE_FILE;
if (!is_file($target) || is_link($target)) {
    stopWith('未找到预期原生文件，或目标为符号链接');
}
$raw = file_get_contents($target);
if ($raw === false) {
    stopWith('原生文件不可读');
}
$sha = hash('sha256', $raw);
if (hash_equals(AFTER_SHA256, $sha)) {
    echo "已修补；无需再写入。SHA256 {$sha}" . PHP_EOL;
    exit(0);
}
if (!hash_equals(BEFORE_SHA256, $sha)) {
    stopWith("原生文件前像不匹配，未写入。实际 SHA256 {$sha}");
}
$start = strpos($raw, 'public function apply(');
$end = $start === false ? false : strpos($raw, 'public function applyBatch(', $start);
if ($start === false || $end === false || $end <= $start) {
    stopWith('未找到预期 apply 方法边界，未写入');
}
$newline = strpos($raw, "\r\n") !== false ? "\r\n" : "\n";
$section = substr($raw, $start, $end - $start);
$first = "                \$excludeWithClientLevel = \$result['data']['exclude_with_client_level']??0;" . $newline;
$second = "            'exclude_with_client_level' => \$excludeWithClientLevel??0" . $newline;
if (substr_count($section, $first) !== 1 || substr_count($section, $second) !== 1) {
    stopWith('预期字段位置不匹配，未写入');
}
$section = str_replace($first, $first . "                \$singleUserOnce = \$result['data']['single_user_once']??0;" . $newline, $section);
$section = str_replace($second, "            'exclude_with_client_level' => \$excludeWithClientLevel??0," . $newline . "            'single_user_once' => \$singleUserOnce??0" . $newline, $section);
$candidate = substr($raw, 0, $start) . $section . substr($raw, $end);
$candidateSha = hash('sha256', $candidate);
if (!hash_equals(AFTER_SHA256, $candidateSha)) {
    stopWith("候选文件摘要不匹配，未写入。实际 SHA256 {$candidateSha}");
}
if ($argv[1] === '--check') {
    echo "可修补；前像 SHA256 {$sha}；预期后像 SHA256 {$candidateSha}。未写入。" . PHP_EOL;
    exit(0);
}

$runtimeDir = $root . DIRECTORY_SEPARATOR . 'runtime';
if (is_link($runtimeDir)) {
    stopWith('runtime 为符号链接，无法确认备份位于站点目录，未写入');
}
$backupDir = $runtimeDir . DIRECTORY_SEPARATOR . '006idc-native-dependency-compat';
if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
    stopWith('无法创建非公开备份目录，未写入');
}
if (is_link($backupDir) || !is_dir($backupDir)) {
    stopWith('备份目录不是普通目录，未写入');
}
$backup = $backupDir . DIRECTORY_SEPARATOR . 'PromoCodeModel.php.before-' . BEFORE_SHA256;
if (file_exists($backup)) {
    if (!is_file($backup) || is_link($backup) || hash_file('sha256', $backup) !== BEFORE_SHA256) {
        stopWith('已有备份与预期原件不符，未写入');
    }
} else {
    $handle = fopen($backup, 'x');
    if ($handle === false) {
        stopWith('无法建立原件备份，未写入');
    }
    chmod($backup, 0600);
    $written = fwrite($handle, $raw);
    fclose($handle);
    if ($written !== strlen($raw) || hash_file('sha256', $backup) !== BEFORE_SHA256) {
        stopWith('原件备份未写完整，未写入');
    }
}
$mode = fileperms($target) & 0777;
$owner = fileowner($target);
$group = filegroup($target);
if ($owner === false || $group === false) {
    stopWith('无法读取原件属主或属组；未写入');
}
$temp = tempnam(dirname($target), '.promo-code-compat-');
if ($temp === false) {
    stopWith('无法建立临时文件；原件未改动');
}
try {
    if (file_put_contents($temp, $candidate) !== strlen($candidate) || !chmod($temp, $mode)
        || hash_file('sha256', $temp) !== AFTER_SHA256) {
        throw new \RuntimeException('临时文件校验失败；原件未改动');
    }
    if (fileowner($temp) !== $owner && !@chown($temp, $owner)) {
        throw new \RuntimeException('无法保留原件属主；请以原属主或有权恢复属主的账号执行。原件未改动');
    }
    if (filegroup($temp) !== $group && !@chgrp($temp, $group)) {
        throw new \RuntimeException('无法保留原件属组；请以原属组或有权恢复属组的账号执行。原件未改动');
    }
    clearstatcache(true, $temp);
    if (fileowner($temp) !== $owner || filegroup($temp) !== $group || (fileperms($temp) & 0777) !== $mode) {
        throw new \RuntimeException('临时文件属主、属组或权限回读不符；原件未改动');
    }
    clearstatcache(true, $target);
    if (fileowner($target) !== $owner || filegroup($target) !== $group) {
        throw new \RuntimeException('写入前原件属主或属组已变化；未覆盖');
    }
    if (hash_file('sha256', $target) !== BEFORE_SHA256) {
        throw new \RuntimeException('写入前原件已变化；未覆盖');
    }
    if (!rename($temp, $target)) {
        throw new \RuntimeException('替换原生文件失败；原件未改动');
    }
} catch (\RuntimeException $error) {
    $failure = $error->getMessage();
} finally {
    if (file_exists($temp)) {
        unlink($temp);
    }
}
if (isset($failure)) {
    stopWith($failure);
}
echo "已修补；原件备份 {$backup}；目标 SHA256 " . hash_file('sha256', $target) . PHP_EOL;
