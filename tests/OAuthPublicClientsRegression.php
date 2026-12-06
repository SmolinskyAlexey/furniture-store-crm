<?php
declare(strict_types=1);
define('PATH',dirname(__DIR__));
spl_autoload_register(static function($class) { $path=PATH.'/'.str_replace('\\','/',$class).'.php';if(is_file($path))require_once $path; });
require __DIR__.'/OAuthFixtureStorage.php';
use Controllers\API\OAuth;
$_ENV['MCP_PUBLIC_ORIGIN']='https://furniture.fixture.example';
$checks=0;
function check(bool $ok,string $why): void { global $checks;if(!$ok)throw new RuntimeException($why);++$checks; }
function reject(Closure $f,string $why): void { try { $f(); } catch(Throwable) { check(true,$why);return; }throw new RuntimeException('Expected rejection: '.$why); }
function authRequest(string $client='furniture-claude'): array {
    return ['client_id'=>$client,'redirect_uri'=>match($client) {'furniture-claude'=>'https://claude.ai/api/mcp/auth_callback','furniture-chatgpt'=>'https://chatgpt.com/connector_platform_oauth_redirect','furniture-dify'=>'https://cloud.dify.ai/console/api/mcp/oauth/callback','furniture-grok'=>'https://grok.com/connectors-oauth-exchange-code/',default=>'http://127.0.0.1:1455/callback'},
        'response_type'=>'code','scope'=>'mcp','state'=>'fixture-state','resource'=>OAuth::resource(),'code_challenge_method'=>'S256','code_challenge'=>OAuth::challenge(str_repeat('v',64))];
}
function mint(OAuth $oauth,int $id=1,string $client='furniture-claude'): array {
    $r=authRequest($client);$code=$oauth->createCode($id,$r);
    $input=['client_id'=>$client,'grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>$r['redirect_uri'],'resource'=>OAuth::resource(),'code_verifier'=>str_repeat('v',64)];
    return [$oauth->exchange($input),$input,$code];
}
$store=new OAuthFixtureStorage();$oauth=new OAuth($store);
foreach(['furniture-chatgpt','furniture-claude','furniture-codex','furniture-dify','furniture-grok'] as $client) {
    $r=authRequest($client);$m=OAuth::registrationMetadata(['redirect_uris'=>[$r['redirect_uri']],'token_endpoint_auth_method'=>'none']);
    check($m['client_id']===$client && !isset($m['client_secret']),'DCR is public, without a pasted shared secret');
    [$tokens,$exchange,$code]=mint($oauth,1,$client);
    check($oauth->principal('Bearer '.$tokens['access_token'])['user']['id']===1,'Owner account supported');
    reject(fn()=>$oauth->exchange($exchange),'Code single use');
    $state=$store->users[1]['mcp_oauth_state'];
    check(!str_contains($state,$tokens['access_token'])&&!str_contains($state,$tokens['refresh_token'])&&!str_contains($state,$code),'Only token/code hashes persisted');
}
[$seller]=mint($oauth,2);$principal=$oauth->principal('Bearer '.$seller['access_token']);
check($principal['user']['id']===2 && $principal['user']['warehouse_id']===8,'Seller identity retained');
check($principal['api']['can_edit']===0 && $principal['api']['can_add']===0 && $principal['api']['can_delete']===0,'OAuth grants remain read-only');
check(!isset($principal['user']['auth_version'],$principal['user']['mcp_oauth_state']),'Internal state hidden from authenticated user context');
[$first]=mint($oauth);$family=$oauth->principal('Bearer '.$first['access_token'])['connection_id'];
$refresh=['client_id'=>'furniture-claude','grant_type'=>'refresh_token','refresh_token'=>$first['refresh_token'],'resource'=>OAuth::resource()];
$second=$oauth->exchange($refresh);
check($oauth->principal('Bearer '.$first['access_token'])===null,'Refresh rotates access token');
check($oauth->principal('Bearer '.$second['access_token'])['connection_id']===$family,'Connection binding survives refresh');
$retry=$oauth->exchange($refresh);
check($oauth->principal('Bearer '.$retry['access_token'])['connection_id']===$family,'Grace retry of the previous refresh keeps the connection');
$raced=$oauth->exchange(array_replace($refresh,['refresh_token'=>$second['refresh_token']]));
check($oauth->principal('Bearer '.$raced['access_token'])['connection_id']===$family,'The other answer of the race also works inside the window');
reject(fn()=>$oauth->exchange(array_replace($refresh,['refresh_token'=>$retry['refresh_token']])),'Answer replaced by the next rotation no longer works');
$aged=json_decode($store->users[1]['mcp_oauth_state'],true);
foreach($aged['tokens'] as &$agedEntry) { $agedEntry['rotated_at']=time()-600; } unset($agedEntry);
$store->users[1]['mcp_oauth_state']=json_encode($aged);
reject(fn()=>$oauth->exchange(array_replace($refresh,['refresh_token'=>$second['refresh_token']])),'Refresh replay after the grace window rejected');
check($oauth->principal('Bearer '.$raced['access_token'])===null,'Refresh replay after the grace window revokes its entire family');
check($oauth->principal('Bearer '.$seller['access_token'])['user']['id']===2,'Other account survives replay revocation');
[$one]=mint($oauth);[$other]=mint($oauth);
$oauth->revokeToken($one['access_token'],'furniture-claude');
check($oauth->principal('Bearer '.$one['access_token'])===null,'Access token revocation');
check($oauth->principal('Bearer '.$other['access_token'])!==null,'Other connection survives token revoke');
$connection=$oauth->principal('Bearer '.$other['access_token'])['connection_id'];
$oauth->revokeConnection(2,$connection);
check($oauth->principal('Bearer '.$other['access_token'])!==null,'Another account cannot revoke a connection');
$oauth->revokeConnection(1,$connection);
check($oauth->principal('Bearer '.$other['access_token'])===null,'Own connection revoked');
[$changed]=mint($oauth);
$store->users[1]['auth_version']='new-password-version';
check($oauth->principal('Bearer '.$changed['access_token'])===null,'Password version change revokes bearer');
$store->users[1]['auth_version']='fixture-password-version';$store->users[1]['warehouse_id']=5;
check($oauth->principal('Bearer '.$changed['access_token'])===null,'Warehouse reassignment revokes bearer');
$store->users[1]['warehouse_id']=0;$store->allowed=false;
reject(fn()=>$oauth->principal('Bearer '.$changed['access_token']),'Removed global read grant denied');$store->allowed=true;
$store->apiId=99;check($oauth->principal('Bearer '.$changed['access_token'])===null,'Replacement AgentAI grant invalidates earlier binding');$store->apiId=2;
$request=authRequest();
foreach([['resource'=>'https://other.example/api/mcp/'],['scope'=>'mcp write'],['code_challenge_method'=>'plain'],['redirect_uri'=>'https://evil.example/callback'],['client_id'=>'unknown']] as $bad) {
    reject(fn()=>OAuth::authorizationRequest(array_replace($request,$bad)),'Invalid authorization request');
}
foreach(['https://claude.ai.evil.example/api/mcp/auth_callback','https://evil@claude.ai/api/mcp/auth_callback','https://claude.ai/api/mcp/auth_callback#fragment','http://192.168.1.1:1455/callback','file:///callback'] as $bad) {
    reject(fn()=>OAuth::registrationMetadata(['redirect_uris'=>[$bad]]),'Unsafe callback rejected');
}
check(OAuth::validRedirect('furniture-chatgpt','https://chatgpt.com/connector/oauth/callback/abcdefghijk'),'ChatGPT callback from CRM');
check(OAuth::validRedirect('furniture-claude','https://app.claude.ai/api/mcp/auth_callback/'),'Claude callback from Globy');
check(OAuth::validRedirect('furniture-grok','https://grok.com/connectors-oauth-exchange-code/'),'Exact Grok callback is accepted');
check(!OAuth::validRedirect('furniture-grok','https://grok.com/connectors-oauth-exchange-code'),'Grok callback without trailing slash is rejected');
check(!OAuth::validRedirect('furniture-grok','https://grok.com.evil.example/connectors-oauth-exchange-code/'),'Grok lookalike host is rejected');
check(OAuth::validRedirect('furniture-codex','http://localhost:1455/oauth/callback'),'Native loopback callback from CRM');
check(!OAuth::validRedirect('furniture-codex','http://localhost:0/callback'),'Invalid loopback port');
$code=$oauth->createCode(1,$request);
$bad=['client_id'=>'furniture-claude','grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>$request['redirect_uri'],'resource'=>OAuth::resource(),'code_verifier'=>str_repeat('x',64)];
reject(fn()=>$oauth->exchange($bad),'Wrong PKCE');
$bad['code_verifier']=str_repeat('v',64);$bad['redirect_uri']='https://app.claude.ai/api/mcp/auth_callback';
reject(fn()=>$oauth->exchange($bad),'Exact redirect is bound to code');
check($oauth->principal('Bearer oa1.1.'.str_repeat('v',43))===null,'Converter token prefix not accepted');
$reconnectStore=new OAuthFixtureStorage();$reconnect=new OAuth($reconnectStore);
for($i=0;$i<20;$i++) {
    [$connection]=mint($reconnect);
    $reconnect->revokeToken($connection['access_token'],'furniture-claude');
}
[$connection]=mint($reconnect);
check($reconnect->principal('Bearer '.$connection['access_token'])!==null,'Revoked connections do not exhaust active slots on reconnect');
$evictStore=new OAuthFixtureStorage();$evict=new OAuth($evictStore);
[$oldest]=mint($evict);
for($i=0;$i<15;$i++)mint($evict);
[$newest]=mint($evict,1,'furniture-chatgpt');
check($evict->principal('Bearer '.$oldest['access_token'])===null && $evict->principal('Bearer '.$newest['access_token'])!==null,'17th login evicts the oldest connection instead of failing');
$envOrigin=$_ENV['MCP_PUBLIC_ORIGIN'];unset($_ENV['MCP_PUBLIC_ORIGIN']);
$_SERVER['MCP_PUBLIC_ORIGIN']='https://furniture.apache-fixture.example';
check(OAuth::origin()==='https://furniture.apache-fixture.example','Trusted Apache SetEnv public origin');
unset($_SERVER['MCP_PUBLIC_ORIGIN']);$_SERVER['REDIRECT_MCP_PUBLIC_ORIGIN']='https://furniture.redirect-fixture.example';
check(OAuth::origin()==='https://furniture.redirect-fixture.example','Internal Apache rewrite preserves public origin');
$_ENV['MCP_PUBLIC_ORIGIN']=$envOrigin;
check(OAuth::origin()===$envOrigin,'Explicit project configuration retains precedence');
unset($_SERVER['REDIRECT_MCP_PUBLIC_ORIGIN']);
$_SESSION=[];
check(OAuth::loginReturn(null)==='/' && OAuth::loginReturn('')==='/', 'Ordinary login remains homepage');
$loginOne=OAuth::beginLogin(authRequest());$otherRequest=authRequest('furniture-chatgpt');$otherRequest['state']='other-tab-state';$loginTwo=OAuth::beginLogin($otherRequest);
check($loginOne!==$loginTwo && OAuth::loginReturn($loginOne)==='/mcp/oauth/authorize/?mcp_login='.$loginOne, 'Per-tab login continuation uses only internal route');
check(OAuth::takeLoginRequest($loginOne)['client_id']==='furniture-claude', 'First tab request retained');
reject(fn()=>OAuth::takeLoginRequest($loginOne), 'Login continuation single use');
check(OAuth::takeLoginRequest($loginTwo)['state']==='other-tab-state', 'Other tab request not overwritten');
foreach(['https://evil.example','//evil.example','../login',[], 'olr_'.str_repeat('a',43)] as $bad)reject(fn()=>OAuth::loginReturn($bad), 'Untrusted or foreign login return rejected');
$expired=OAuth::beginLogin(authRequest());$_SESSION['mcp_oauth_logins'][$expired]['expires_at']=time()-1;
reject(fn()=>OAuth::takeLoginRequest($expired), 'Expired continuation cannot resume');
for($i=0;$i<12;$i++)OAuth::beginLogin(authRequest());
check(count($_SESSION['mcp_oauth_logins'])===8, 'Pending login state bounded');

echo json_encode(['ok'=>true,'assertions'=>$checks]).PHP_EOL;
