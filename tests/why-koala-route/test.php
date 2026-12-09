<?php
$_SERVER['REQUEST_URI'] = '/why-koala';
define('OBJECT', 'OBJECT');
function get_page_by_path($path, ...$args) {
    throw new RuntimeException('Corporate Why Koala must not query a location with an empty slug');
}
function get_header() { echo "PASS: root Why Koala uses the corporate branch\n"; exit; }
require dirname(__DIR__, 2).'/wp-content/themes/bricks/page-why-koala.php';
