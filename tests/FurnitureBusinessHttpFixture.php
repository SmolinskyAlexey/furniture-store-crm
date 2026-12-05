<?php
declare(strict_types=1);
// Included only by the localhost HTTP fixture, never deployed.
final class FixtureBusinessDb
{
    public function query(string $sql):bool { return true; }
    public function commit():bool { return true; }
    public function rollback():bool { return true; }
    public function prepare(string $sql):object { return new FixtureBusinessStatement($sql); }
}
final class FixtureBusinessStatement
{
    private array $params=[];
    public function __construct(private string $sql){}
    public function execute(array $params):bool { $this->params=$params;return true; }
    public function close():void{}
    public function get_result():object { return new FixtureBusinessResult($this->sql,$this->params); }
}
final class FixtureBusinessResult
{
    public function __construct(private string $sql,private array $params){}
    public function fetch_all(int $mode):array
    {
        if(str_contains($this->sql,'NOW()'))return [['as_of'=>'2026-10-18 12:00:00']];
        if(str_contains($this->sql,'SELECT o.id,o.order_number')) {
            if(($this->params[0]??0)!==724 || str_contains($this->sql,'o.warehouse_id=8'))return [];
            return [[
                'id'=>724,'order_number'=>'724','warehouse_id'=>1,'manager_id'=>1,'shift_id'=>1,'status_id'=>3,'status_name'=>'Finished','status'=>'finished','created_at'=>'2026-10-16 10:00:00','updated_at'=>'2026-10-16 10:00:00','date_of_delivery'=>null,'date_of_delivery_by'=>null,'date_finished'=>null,'delivery_method_id'=>0,'total_amount_to_client'=>'0.30','total_amount_debt'=>'0.10','total_amount_serv'=>'0.05','prepay'=>'0.20','prepay_date'=>null,'payment_method_id'=>8,'prepay_2'=>null,'postpay'=>null,'postpay2'=>null,'services_pay'=>'0.05'
            ]];
        }
        if(str_contains($this->sql,'COUNT(*) AS row_count'))return [['row_count'=>'0','balance'=>'0.00']];
        return [];
    }
}
$GLOBALS['SQL']=(object)['SQLi'=>new FixtureBusinessDb()];
