<?php
declare(strict_types=1);
// Test-only. Cannot run under a deployed PHP-FPM/Apache SAPI or without an explicit external fixture directory.
if(PHP_SAPI!=='cli-server' || !in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) || !getenv('FURNITURE_TEST_DATA')) { http_response_code(404);exit; }
define('PATH',dirname(__DIR__));
spl_autoload_register(static function($class) { $file=PATH.'/'.str_replace('\\','/',$class).'.php';if(is_file($file))require_once $file; });
require __DIR__.'/OAuthFixtureStorage.php';
require __DIR__.'/FurnitureBusinessHttpFixture.php';
class FixtureLoginTemplate {
    public static $page_title='';private string $name='';private static string $js='';
    public function loadTemplate($name): void { $this->name=$name; }
    public static function addJsInline($js): void { self::$js.=$js; }
    public function showHtml(): void { include PATH.'/Tpl/'.$this->name.'.php';echo '<script>'.self::$js.'</script>'; }
}
class FixtureLoginLang { public static function getText($key) { return $key; } }
class FixtureLoginUsers {
    public static function getFullInfoCustom($where) {
        if(($where['user_login']??'')!=='fixture-owner')return [];
        return $GLOBALS['fixture_oauth_store']->user(1)+['user_pass'=>password_hash('fixture-password',PASSWORD_DEFAULT),'auth_token'=>'fixture-only-existing-auth'];
    }
}
class_alias(FixtureLoginTemplate::class,'System\\Template');
class_alias(FixtureLoginLang::class,'System\\Lang');
class_alias(FixtureLoginUsers::class,'Models\\Users');
class FixtureCatalogService {
    public static function search(array $args): array {
        if(!\System\Roles::userCan('catalog.read'))throw new RuntimeException('Fixture ACL failed');
        return ['list'=>[['id'=>1,'sku'=>'000123','source_name'=>'Fixture "chair"']],'total_num'=>1,'page_size'=>1,'page_offset'=>0,'has_more'=>false];
    }
}
class_alias(FixtureCatalogService::class,'Services\\Api\\CatalogService');
$_ENV['MCP_PUBLIC_ORIGIN']='https://furniture.http-fixture.example';
session_save_path(getenv('FURNITURE_TEST_DATA').'/sessions');session_start();
$store=new OAuthFixtureStorage(getenv('FURNITURE_TEST_DATA').'/state.json');
$GLOBALS['fixture_oauth_store']=$store;
$oauth=new \Controllers\API\OAuth($store);
\System\Auth::$auth_user=$store->user((int)($_SESSION['auth_user']??$_SESSION['fixture_user']??0));
\System\Core::$template_obj=new FixtureLoginTemplate();
$path=rtrim((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
if($path==='/fixture/login') { $_SESSION['fixture_user']=(int)($_GET['id']??1);echo 'fixture login';exit; }
if($path==='/health') { echo 'ok';exit; }
if($path==='/fixture/expire-login') { foreach($_SESSION['mcp_oauth_logins']??[] as $key=>$entry)$_SESSION['mcp_oauth_logins'][$key]['expires_at']=time()-1;echo 'expired';exit; }
\System\Router::$request_uri=$_SERVER['REQUEST_URI'];\System\Router::checkIsApiURI();
$rules=\System\Router::$is_api?\System\Router::getApiRules():\System\Router::getMainRules();
$normalizer=new ReflectionMethod(\System\Router::class,'normalizePattern');
foreach($rules as $pattern=>$rule) {
    $pattern=$normalizer->invoke(new \System\Router(),$pattern);
    $matchPath=\System\Router::$is_api?$path:$path.'/';
    if(!preg_match('|^'.$pattern.'/?$|iu',$matchPath))continue;
    if($rule['controller']===\Controllers\API\OAuth::class) { $oauth->{$rule['method']}();exit; }
    if($rule['controller']===\Controllers\Auth::class) { (new \Controllers\Auth())->{$rule['method']}();exit; }
    if($rule['controller']===\Controllers\API\Mcp::class) {
        session_write_close();
        // Only the bounded listener lifetime changes in this HTTP integration fixture.
        $mcp=new class($oauth) extends \Controllers\API\Mcp { protected function streamLifetimeSeconds(): float { return 9.0; } };
        $mcp->endpoint();exit;
    }
}
http_response_code(404);
