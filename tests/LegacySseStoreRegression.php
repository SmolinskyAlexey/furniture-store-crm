<?php
declare(strict_types=1);
define('PATH',dirname(__DIR__));
spl_autoload_register(static function($class) { $file=PATH.'/'.str_replace('\\','/',$class).'.php';if(is_file($file))require_once $file; });
$_ENV['MCP_PUBLIC_ORIGIN']='https://furniture.sse-fixture.example';
use Services\Mcp\Principal;
use Services\Mcp\LegacySseSessionStore as Store;
$store=new Store();$ids=[];$checks=0;
function check($ok,$why) { global $checks;if(!$ok)throw new RuntimeException($why);++$checks; }
$p=new Principal(1001,'furniture-claude',['mcp'],'https://furniture.sse-fixture.example/api/mcp/','family-one');
$other=new Principal(1002,'furniture-claude',['mcp'],$p->resource,'family-one');
$otherFamily=new Principal(1001,'furniture-claude',['mcp'],$p->resource,'family-two');
$statePath=new ReflectionMethod($store,'statePath');$lockPath=new ReflectionMethod($store,'lockPath');
try {
    $sid=$store->create($p);$ids[]=$sid;check(is_string($sid),'Create session');
    check($store->accepts($sid,$p),'Own principal accepted');
    check(!$store->acceptsOrRecovers($sid,$other),'Other user rejected');
    check(!$store->acceptsOrRecovers($sid,$otherFamily),'Other OAuth connection rejected');
    check(!$store->acceptsOrRecovers('../bad',$p),'Traversal rejected');
    check($store->shouldEmitLegacyBootstrap($sid,$p) && !$store->shouldEmitLegacyBootstrap($sid,$p),'Short bootstrap only once');
    $lease=$store->claimStream($sid,$p);check(is_resource($lease),'Listener claimed');
    check($store->claimStream($sid,$p)===false,'Second draining listener excluded');
    check($store->enqueue($sid,$p,['jsonrpc'=>'2.0','id'=>9,'result'=>['sku'=>'0001']]),'Queue writable while listener owns lease');
    check(!$store->enqueue($sid,$otherFamily,['jsonrpc'=>'2.0','id'=>1,'result'=>[]]),'Foreign connection cannot enqueue');
    $store->releaseStream($lease);$lease=$store->claimStream($sid,$p);check(is_resource($lease),'Released lease can be claimed');$store->releaseStream($lease);
    $drained=$store->drain($sid,$p);check(count($drained)===1 && json_decode($drained[0],true)['result']['sku']==='0001','Actual response drained once');
    check($store->drain($sid,$p)===[],'Queue empty after drain');
    for($i=0;$i<64;$i++)check($store->enqueue($sid,$p,['id'=>$i,'result'=>[]]),'Bounded queue accepts available slot');
    check(!$store->enqueue($sid,$p,['id'=>99,'result'=>[]]),'Overflow rejected, earlier messages retained');
    check(count($store->drain($sid,$p))===64,'No silent queue truncation');
    check($store->markLegacyToolsListSeen($sid,$p) && !$store->shouldEmitLegacyResumeEndpoint($sid,$p),'Endpoint replay stops after actual catalog');
    $state=json_decode(file_get_contents($statePath->invoke($store,$sid)),true);
    $state['last_seen']=time()-3700;$state['queue']=['stale'];
    file_put_contents($statePath->invoke($store,$sid),json_encode($state));
    check(!$store->acceptsOrRecovers($sid,$other),'Expired foreign state still protected');
    check($store->acceptsOrRecovers($sid,$p) && $store->drain($sid,$p)===[],'Expired own session recovers with empty queue');
    unlink($statePath->invoke($store,$sid));
    check($store->acceptsOrRecovers($sid,$p),'Own session recovers after temp cleanup');
    check($store->markLegacyToolsListSeen($sid,$p) && !$store->shouldEmitLegacyBootstrap($sid,$p),'No unsolicited catalog after actual tools/list');
    echo json_encode(['ok'=>true,'assertions'=>$checks]).PHP_EOL;
} finally {
    foreach($ids as $id)if(is_string($id))foreach([$statePath->invoke($store,$id),$lockPath->invoke($store,$id),$statePath->invoke($store,$id).'.listener'] as $file)if(is_file($file))unlink($file);
}
