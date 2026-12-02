<?php
$u=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$root=$_SERVER['DOCUMENT_ROOT'];
if (preg_match('#(^|/)\.|^/(lib\.php|.*\.md|.*\.sqlite.*|.*\.log)$#',$u)) { http_response_code(403); echo 'proibido'; return true; }
if (preg_match('#^/foto/([a-z0-9]{24}\.(jpg|png|webp|gif))$#',$u,$m)) { $_GET['id']=$m[1]; require $root.'/foto.php'; return true; }
if ($u!=='/'&&is_file($root.$u)) return false;
require $root.'/index.php'; return true;
