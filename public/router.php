<?php
// PHP 内置服务器路由文件：php think run 时使用
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}
require_once __DIR__ . '/index.php';
