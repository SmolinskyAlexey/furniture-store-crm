<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/Services/Mcp/OAuthStorage.php';

/** Test-only state; optional locked file supports separate local HTTP workers. */
final class OAuthFixtureStorage implements \Services\Mcp\OAuthStorage
{
    public array $users = [
        1=>['id'=>1,'user_login'=>'fixture-owner','warehouse_id'=>0,'isRootAdmin'=>1,'isWarehouseAdmin'=>0,'auth_version'=>'fixture-password-version','mcp_oauth_state'=>null],
        2=>['id'=>2,'user_login'=>'fixture-seller','warehouse_id'=>8,'isRootAdmin'=>0,'isWarehouseAdmin'=>0,'auth_version'=>'fixture-other-version','mcp_oauth_state'=>null],
    ];
    public bool $allowed=true;public int $apiId=2;
    private bool $transaction=false;private array $before=[];private mixed $lock=null;
    public function __construct(private ?string $path=null) { $this->reload(); }
    private function reload(): void {
        if($this->path && is_file($this->path)) {
            $data=json_decode(file_get_contents($this->path),true,32,JSON_THROW_ON_ERROR);
            $this->users=$data['users'];$this->allowed=$data['allowed'];$this->apiId=$data['apiId'];
        }
    }
    public function user(int $id,bool $lock=false): array {
        if($lock && !$this->transaction)throw new RuntimeException('Missing row lock');
        if(!$this->transaction)$this->reload();return $this->users[$id]??[];
    }
    public function grant(): array { if(!$this->transaction)$this->reload();return $this->allowed?['id'=>$this->apiId,'tech_name'=>'AgentAI','can_get_list'=>1]:[]; }
    public function begin(): void {
        if($this->transaction)throw new RuntimeException('Nested transaction');
        if($this->path) { $this->lock=fopen($this->path.'.lock','c+b');flock($this->lock,LOCK_EX);$this->reload(); }
        $this->before=$this->users;$this->transaction=true;
    }
    public function save(int $id,string $state): void {
        if(!$this->transaction || !isset($this->users[$id]))throw new RuntimeException('Unscoped write');
        $this->users[$id]['mcp_oauth_state']=$state;
    }
    public function commit(): void {
        if($this->path)file_put_contents($this->path,json_encode(['users'=>$this->users,'allowed'=>$this->allowed,'apiId'=>$this->apiId],JSON_THROW_ON_ERROR));
        $this->transaction=false;$this->unlock();
    }
    public function rollback(): void { if($this->transaction)$this->users=$this->before;$this->transaction=false;$this->unlock(); }
    private function unlock(): void { if(is_resource($this->lock)) { flock($this->lock,LOCK_UN);fclose($this->lock); }$this->lock=null; }
}
