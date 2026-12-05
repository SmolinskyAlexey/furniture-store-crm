<?php
declare(strict_types=1);
require dirname(__DIR__).'/Services/Mcp/OAuthStorage.php';
require dirname(__DIR__).'/Services/Mcp/MysqliOAuthStorage.php';
class StorageStatementFixture {
    public array $parameters=[];
    public function __construct(public object $db,public string $sql) {}
    public function bind_param($types,&...$parameters) { $this->parameters=$parameters;$this->db->types[]=$types;return true; }
    public function execute() { if($this->db->fail)throw new RuntimeException('Fixture execute failure');return true; }
    public function get_result() { return new class { public function fetch_all($mode) { return [['id'=>1,'can_get_list'=>1,'tech_name'=>'AgentAI']]; } }; }
    public function close() { $this->db->closed++; }
}
$connection=new class {
    public array $sql=[],$types=[];public int $closed=0;public bool $fail=false;public array $events=[];
    public function prepare($sql) { $this->sql[]=$sql;return new StorageStatementFixture($this,$sql); }
    public function begin_transaction() { $this->events[]='begin';return true; }
    public function commit() { $this->events[]='commit';return true; }
    public function rollback() { $this->events[]='rollback';return true; }
};
$store=new \Services\Mcp\MysqliOAuthStorage($connection);$checks=0;
function check($ok,$why) { global $checks;if(!$ok)throw new RuntimeException($why);++$checks; }
try{$store->user(1,true);throw new RuntimeException('Expected missing transaction');}catch(RuntimeException $e){check($e->getMessage()==='OAuth row lock requires transaction','Row locking requires transaction');}
$store->begin();$user=$store->user(1,true);$store->grant();$store->save(1,'{"version":1}');$store->commit();
check(str_contains($connection->sql[0],'WHERE id = ? LIMIT 1 FOR UPDATE'),'Exact user row lock');
check(str_contains($connection->sql[0],'SHA2(user_pass,256) AS auth_version'),'Password version uses one-way fingerprint');
check($connection->sql[1]==="SELECT id,tech_name,can_get_list FROM api_keys WHERE tech_name = 'AgentAI' AND can_get_list = 1 LIMIT 2",'Global grant selected without API key secret');
check($connection->sql[2]==='UPDATE cp_users SET mcp_oauth_state = ? WHERE id = ?','Only one scoped JSON field changes');
check($connection->types===['i','si'],'Prepared binding of IDs and JSON');
check($connection->events===['begin','commit'],'Real mysqli transaction API');
$store->begin();$connection->fail=true;
try{$store->save(1,'{}');}catch(RuntimeException){$store->rollback();}
check(end($connection->events)==='rollback' && $connection->closed===4,'Failure rolls back and closes statement');
echo json_encode(['ok'=>true,'assertions'=>$checks]).PHP_EOL;
