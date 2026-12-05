<?php
declare(strict_types=1);
define('PATH',dirname(__DIR__));
spl_autoload_register(static function($class) { $p=PATH.'/'.str_replace('\\','/',$class).'.php';if(is_file($p))require_once $p; });
require __DIR__.'/OAuthFixtureStorage.php';
use Services\Api\FurnitureBusinessService as B;
use Controllers\API\OAuth;
use CoreExt\AiTools\Project\ProjectAi;
$checks=0;
function check(bool $ok,string $why):void { global $checks; if(!$ok)throw new RuntimeException($why);++$checks; }
function reject(callable $fn,string $why):void { try{$fn();}catch(Throwable){check(true,$why);return;}throw new RuntimeException('Expected rejection: '.$why); }
function ctx(int $id=1,int $wh=0,int $root=1,int $admin=0,array $scopes=['mcp','furniture.orders.read','furniture.cash.read'],int $version=1):array {
    return ['auth'=>['authenticated'=>true,'scopes'=>$scopes], 'project_capabilities'=>['server_release'=>ProjectAi::SERVER_RELEASE], 'host_auth'=>['is_api'=>true,'grants'=>['can_get_list'=>true]],
        'business_auth'=>['user'=>['id'=>$id,'warehouse_id'=>$wh,'isRootAdmin'=>$root,'isWarehouseAdmin'=>$admin],'scopes'=>$scopes,'version'=>$version]];
}
check(B::cents('999999999999.99')===99999999999999,'Large DECIMAL remains exact');
check(B::money(B::cents('0.10')+B::cents('0.20'))==='0.30','No binary rounding');
check(B::money(B::cents(null)-B::cents('1.01'))==='-1.01','NULL and negative money');
reject(fn()=>B::cents('1e9'),'Exponent not money');
check(B::allowed(B::CASH_SCOPE,ctx()),'Root cash');
check(B::allowed(B::CASH_SCOPE,ctx(2,8,0,1)),'Warehouse administrator cash');
check(!B::allowed(B::CASH_SCOPE,ctx(2,8,0,0)) && B::allowed(B::ORDERS_SCOPE,ctx(2,8,0,0)),'Plain seller only own order tools');
check(!B::allowed(B::ORDERS_SCOPE,ctx(version:0)),'Legacy business version denied');
check(!B::allowed(B::CASH_SCOPE,ctx(scopes:['mcp'])),'Catalog-only denied');
check(!B::allowed(B::ORDERS_SCOPE,ctx(2,0,0,0)),'Unassigned seller denied');
$kernel=ProjectAi::kernel();
check(count($kernel->toolDefinitions(ctx(),'mcp','mcp'))===6,'Six root tools after consent');
check(count($kernel->toolDefinitions(ctx(2,8,0,0),'mcp','mcp'))===5,'Seller catalog excludes general cash');
check(count($kernel->toolDefinitions(ctx(scopes:['mcp'],version:0),'mcp','mcp'))===3,'Old catalog has exactly three tools');
foreach ([['order_id'=>1,'manager_id'=>1],['order_id'=>1,'contacts'=>true],['order_id'=>1,'page_size'=>51],['order_id'=>1,'page_offset'=>-1],['order_id'=>'1']] as $a) {
    $r=$kernel->dispatch('furniture_order_brief',$a,ctx()); check(!$r['ok'] && $r['error']['code']==='INVALID_INPUT','Strict unsupported/type/pagination argument');
}
$summary=$kernel->dispatch('getCapabilities',['client_tool_names'=>['getContext','getCapabilities','catalog_search']],ctx());
check($summary['data']['server_release']===ProjectAi::SERVER_RELEASE && count($summary['data']['tool_catalog_status']['missing_tools'])===3,'Release and stale catalog');
$store=new OAuthFixtureStorage();$oauth=new OAuth($store);$_ENV['MCP_PUBLIC_ORIGIN']='https://fixture.example';
function mint(OAuth $o,int $id,string $scope):array {
    $r=['client_id'=>'furniture-claude','redirect_uri'=>'https://claude.ai/api/mcp/auth_callback','response_type'=>'code','scope'=>$scope,'state'=>'fixture-state','code_challenge_method'=>'S256','code_challenge'=>OAuth::challenge(str_repeat('v',64))];
    $code=$o->createCode($id,$r);return $o->exchange(['client_id'=>'furniture-claude','grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>$r['redirect_uri'],'code_verifier'=>str_repeat('v',64)]);
}
$old=mint($oauth,1,'mcp');$oldP=$oauth->principal('Bearer '.$old['access_token']);
check($oldP['scopes']===['mcp'] && $oldP['api']['_business_version']===0,'Existing consent remains catalog-only');
reject(fn()=>$oauth->exchange(['client_id'=>'furniture-claude','grant_type'=>'refresh_token','refresh_token'=>$old['refresh_token'],'scope'=>'mcp furniture.orders.read furniture.cash.read']),'Refresh cannot escalate old consent');
$ref=$oauth->exchange(['client_id'=>'furniture-claude','grant_type'=>'refresh_token','refresh_token'=>$old['refresh_token']]);
check($ref['scope']==='mcp','Old refresh preserves catalog scope');
$new=mint($oauth,1,'mcp furniture.orders.read furniture.cash.read');$p=$oauth->principal('Bearer '.$new['access_token']);
check(count($p['scopes'])===3 && $p['api']['_business_version']===1,'New explicit scopes persist');
$ref=$oauth->exchange(['client_id'=>'furniture-claude','grant_type'=>'refresh_token','refresh_token'=>$new['refresh_token']]);
check($ref['scope']===$new['scope'],'New refresh preserves business scope');
reject(fn()=>mint($oauth,2,'mcp furniture.orders.read furniture.cash.read'),'Seller cannot mint general cash scope');
$seller=mint($oauth,2,'mcp furniture.orders.read');check(count($oauth->principal('Bearer '.$seller['access_token'])['scopes'])===2,'Seller order consent');
$store->users[2]['warehouse_id']=9;check($oauth->principal('Bearer '.$seller['access_token'])===null,'Fresh warehouse change revokes old authority');
reject(fn()=>OAuth::scope('mcp furniture.write'),'Unknown OAuth scope denied');

$o=['id'=>'724','order_number'=>'724','manager_id'=>'2','warehouse_id'=>'8','shift_id'=>'9','status_id'=>'3','status_name'=>'Finished','status'=>'finished','created_at'=>'2026-10-15 11:00:00','updated_at'=>'2026-10-16 12:00:00','date_of_delivery'=>null,'date_of_delivery_by'=>'0000-00-00 00:00:00','date_finished'=>null,'delivery_method_id'=>'0','total_amount_to_client'=>'35275.00','total_amount_serv'=>'1100.00','total_amount_debt'=>'28000.00',
    'prepay'=>'2500.00','prepay_date'=>null,'payment_method_id'=>'8','prepay_2'=>null,'prepay_2_date'=>null,'payment_method_2_id'=>null,'postpay'=>'4775.00','postpay_date'=>'2026-10-16','payment_method_postpay_id'=>'8','postpay2'=>null,'postpay2_date'=>null,'payment_method_postpay2_id'=>0,'services_pay'=>'1100.00','services_pay_date'=>'2026-10-16','payment_method_services_id'=>8];
$ledger=[['id'=>'10','shift_id'=>'9','warehouse_id'=>'8','direction'=>'cash_in','mov_type'=>'prepay','amount'=>'2500.00','payment_method_id'=>'8','created_at'=>'2026-10-15 11:00:00','updated_at'=>'2026-10-15 11:00:00','created_by'=>'0','shift_opened_at'=>'2026-10-15 09:00:00','shift_closed_at'=>'2026-10-15 18:00:00'],
    ['id'=>'11','shift_id'=>'9','warehouse_id'=>'8','direction'=>'cash_in','mov_type'=>'postpay','amount'=>'4775.00','payment_method_id'=>'3','created_at'=>'2026-10-16 10:00:00','updated_at'=>'2026-10-16 10:00:00','created_by'=>'0','shift_opened_at'=>'2026-10-15 09:00:00','shift_closed_at'=>'2026-10-15 18:00:00'],
    ['id'=>'12','shift_id'=>'9','warehouse_id'=>'8','direction'=>'cash_in','mov_type'=>'services_pay','amount'=>'1100.00','payment_method_id'=>'8','created_at'=>'2026-10-16 10:00:00','updated_at'=>'2026-10-16 10:00:00','created_by'=>'0','shift_opened_at'=>'2026-10-15 09:00:00','shift_closed_at'=>'2026-10-15 18:00:00']];
$queries=[];
$reader=function(string $sql,array $params)use(&$queries,&$o,&$ledger):array {
    $queries[]=$sql;
    if(str_contains($sql,'NOW()'))return [['as_of'=>'2026-10-18 12:00:00']];
    if(str_contains($sql,'FROM orders o'))return [$o];
    if(str_contains($sql,'FROM cash_movements c LEFT'))return $ledger;
    if(str_contains($sql,'FROM order_items'))return [['id'=>'1','product_id'=>'1','name'=>'Fixture','warehouse_id'=>8,'quantity'=>1,'price'=>'35275.00','sum'=>'35275.00']];
    if(str_contains($sql,'FROM product_returns'))return [['id'=>'3','return_type'=>'money','warehouse_id'=>8,'created_at'=>'2026-10-17 11:00:00']];
    throw new RuntimeException('Unexpected fixture query');
};
$b=new B($reader,ctx(2,8,0,0));$r=$b->read('furniture_order_brief',['order_id'=>724]);$d=$r['data'];
check($d['goods']['paid']==='7275.00' && $d['goods']['debt']==='28000.00','Goods excludes service payments');
check($d['services']['paid']==='1100.00' && !$d['services']['automatic_collectible_debt'],'Services separate and not automatic debt');
check($d['actual_completion_date']===null && $d['payments'][0]['date']===null,'No guessed payment/completion dates');
$reasons=array_column($d['conflicts'],'reason');
foreach(['PAYMENT_DATE_MISSING','PAYMENT_METHOD_CONFLICT','FINISHED_ORDER_DEBT','PAYMENT_OUTSIDE_SHIFT','MOVEMENT_CHANGED_AFTER_SHIFT_CLOSE'] as $reason)check(in_array($reason,$reasons,true),$reason);
check(!str_contains(json_encode($d),'client_info') && !str_contains(json_encode($d),'delivery_adress'),'No customer contact fields');
check((bool)array_filter($queries,fn($q)=>str_contains($q,'o.warehouse_id=8 AND o.manager_id=2')&&str_contains($q,'o.deleted_at IS NULL AND o.isMarkedForDeletion=0')),'Order SQL enforces ownership, warehouse and deletion');
check((bool)array_filter($queries,fn($q)=>str_contains($q,'c.warehouse_id=8')),'Related cash ACL enforced');
reject(fn()=>$b->read('furniture_order_brief',['order_id'=>724,'warehouse_id'=>9]),'Foreign warehouse denied');
$empty=new B(fn($sql,$p)=>str_contains($sql,'NOW()')?[['as_of'=>'2026-10-18 12:00:00']]:[],ctx());
reject(fn()=>$empty->read('furniture_order_brief',['order_id'=>999999]),'Deleted/missing/foreign ID indistinguishable');
$o['postpay']='0.00';$o['postpay2']='4775.00';$o['postpay2_date']='2026-10-16';
$reclass=$b->read('furniture_order_brief',['order_id'=>724]);
check(in_array('PAYMENT_RECLASSIFICATION',array_column($reclass['data']['conflicts'],'reason'),true),'Same total reclassification is not a missing receipt');
$o['total_amount_to_client']='100.00';$over=$b->read('furniture_order_brief',['order_id'=>724]);
check(in_array('FINISHED_ORDER_OVERPAYMENT',array_column($over['data']['conflicts'],'reason'),true),'Overpayment reviewed separately');
$ledger=array_fill(0,201,$ledger[0]);$trunc=$b->read('furniture_order_brief',['order_id'=>724,'page_size'=>2]);
check($trunc['data']['cash_page']['source_truncated'] && $trunc['data']['conflicts']===[] && count($trunc['data']['cash_movements'])===2,'Bounded ledger does not assert full comparisons');
$rootReader=new B($reader,ctx());
foreach([['date_from'=>'2026-02-30'],['date_from'=>'2026-10-19'],['date_from'=>'2026-09-01','date_to'=>'2026-10-18'],['date_from'=>'2026-03-25'],['mode'=>'calendar','shift_id'=>1]] as $a)reject(fn()=>$rootReader->read('furniture_cash_report',$a),'Calendar/freeze/range rejected');
$cashSql=[];
$cashReader=function(string $sql,array $params)use(&$cashSql):array {
    $cashSql[]=$sql;
    if(str_contains($sql,'NOW()'))return [['as_of'=>'2026-10-18 12:00:00']];
    if(str_contains($sql,'FROM shifts WHERE'))return [['id'=>9,'warehouse_id'=>8,'created_at'=>'2026-10-15 09:00:00','closed_at'=>'2026-10-15 18:00:00','updated_at'=>'2026-10-15 18:00:00','start_cash'=>'40.00','end_cash'=>'47.15']];
    if(str_contains($sql,'COUNT(*) AS row_count'))return [['row_count'=>'1','balance'=>'109.28']];
    if(str_contains($sql,'AS amount FROM cash_movements')){
        check(str_contains($sql,"c.created_at<'2026-") && !str_contains($sql,'2026-03-26') && !str_contains($sql,'>='),'Opening is the whole ledger before the range');
        return [['payment_method_id'=>8,'amount'=>'102.13']];
    }
    if(str_contains($sql,'AS income,'))return [['payment_method_id'=>8,'income'=>'10.20','expense'=>'3.05','movement_count'=>'2']];
    if(str_contains($sql,'FROM payment_methods'))return [['id'=>8,'name'=>'Mercury']];
    if(str_contains($sql,'SELECT c.id,c.order_id'))return [['id'=>1,'amount'=>'10.20'],['id'=>2,'amount'=>'3.05']];
    throw new RuntimeException('Unexpected cash fixture query');
};
$cash=new B($cashReader,ctx());
$r=$cash->read('furniture_cash_report',['date_from'=>'2026-10-17','page_size'=>2])['data'];
check($r['opening']==='102.13'&&$r['income']==='10.20'&&$r['expense']==='3.05'&&$r['calculated_closing']==='109.28','Calendar ledger opening plus signed movements');
check($r['stored_balance_check']['difference']==='0.00' && !$r['range']['incomplete_day'],'Independent stored source and full day');
$today=$cash->read('furniture_cash_report',[])['data'];check($today['range']['incomplete_day'],'Current day explicitly partial');
$r=$cash->read('furniture_cash_report',['mode'=>'shift','shift_id'=>9])['data'];
check($r['opening']==='40.00' && $r['calculated_closing']==='47.15'&&$r['by_payment_method'][0]['opening']===null,'Shift membership and start cash are separate from calendar');
$r=$cash->read('furniture_cash_report',['mode'=>'shift','shift_id'=>9,'payment_method_id'=>8])['data'];
check($r['opening']===null&&$r['calculated_closing']===null,'Never assign mixed shift opening to one payment method');
$cash->read('furniture_cash_report',['date_from'=>'2026-10-17','payment_method_id'=>8]);
check((bool)array_filter($cashSql,fn($q)=>str_contains($q,'COALESCE(c.payment_method,0)=8')&&!str_contains($q,'warehouse_id=8')),'Mercury account does not mean warehouse 8');
reject(fn()=>$cash->read('furniture_cash_report',['mode'=>'shift','shift_id'=>9,'date_from'=>'2026-10-17']),'Do not conflate shift and calendar');

$queueReader=function(string $sql,array $params)use($o):array {
    if(str_contains($sql,'NOW()'))return [['as_of'=>'2026-10-18 12:00:00']];
    if(str_starts_with($sql,'SELECT o.id FROM'))return array_map(fn($i)=>['id'=>$i],range(1,101));
    if(str_starts_with($sql,'SELECT o.id,o.order_number'))return [array_replace($o,['id'=>$params[0]])];
    if(str_contains($sql,'FROM cash_movements'))return [];
    throw new RuntimeException('Unexpected queue fixture query');
};
$queue=new B($queueReader,ctx());$q1=$queue->read('furniture_reconciliation',['date_from'=>'2026-10-17','page_size'=>2])['data'];
check($q1['scanned_orders']===100 && $q1['source_has_more'] && $q1['next_after_order_id']===100,'Bound source scan has continuation cursor');
check(count($q1['exceptions'])===2 && $q1['has_more'] && $q1['exceptions_in_scanned_batch']>2,'Exception pagination distinct from source scan');
$q2=$queue->read('furniture_reconciliation',['date_from'=>'2026-10-17','page_size'=>2,'page_offset'=>2])['data'];
check($q1['exceptions']!==$q2['exceptions'] && $q1['exceptions_in_scanned_batch']===$q2['exceptions_in_scanned_batch'],'Stable bounded exception pages');
$transferReader=function(string $sql,array $params):array {
    if(str_contains($sql,'NOW()'))return [['as_of'=>'2026-10-18 12:00:00']];
    if(str_starts_with($sql,'SELECT o.id FROM'))return [];
    if(str_contains($sql,'s.updated_at AS shift_updated_at FROM cash_movements c')){
        $rows=[['id'=>5001,'order_id'=>0,'shift_id'=>0,'warehouse_id'=>1,'direction'=>'cash_out','mov_type'=>'other','amount'=>'500.00','created_at'=>'2026-03-25 23:59:59','updated_at'=>'2026-03-25 23:59:59','shift_opened_at'=>null,'shift_closed_at'=>null,'shift_updated_at'=>null],
            ['id'=>4000,'order_id'=>0,'shift_id'=>0,'warehouse_id'=>1,'direction'=>'cash_out','mov_type'=>'other','amount'=>'70.00','created_at'=>'2026-03-25 12:00:00','updated_at'=>'2026-03-25 12:00:00','shift_opened_at'=>null,'shift_closed_at'=>null,'shift_updated_at'=>null]];
        // The opening-transfer condition must leave out exactly the transfer row, as the database would
        check(str_contains($sql,"AND NOT (c.created_at = '2026-03-25 23:59:59' AND c.shift_id = 0 AND c.order_id <=> 0 AND c.created_by = 0 AND c.mov_type = 'other')"),'Opening transfer excluded from manual cash');
        return array_values(array_filter($rows,fn($c)=>$c['created_at']!=='2026-03-25 23:59:59'));
    }
    throw new RuntimeException('Unexpected transfer fixture query');
};
$t=(new B($transferReader,ctx()))->read('furniture_reconciliation',['date_from'=>'2026-03-25'])['data'];
check(array_unique(array_column($t['exceptions'],'cash_id'))===[4000],'The 25.03 opening transfer is not a review exception; a real manual outflow that day still is');
echo json_encode(['ok'=>true,'assertions'=>$checks,'release'=>ProjectAi::SERVER_RELEASE])."\n";
