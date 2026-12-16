<?php
declare(strict_types=1);
require __DIR__.'/../src/oidc-runtime.php';
use Celebritte\Identity\{OidcIdentity,PdoFederatedAccounts,Credentials};
$n=0;
function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
final class FederationPdo extends PDO{
    public bool $active=false;public array $steps=[],$log=[];
    public function __construct(array $steps){$this->steps=$steps;}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->active=false;$this->log[]='commit';return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function query(string $sql,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->next($sql);}
    public function prepare(string $sql,array $options=[]):PDOStatement|false{return $this->next($sql);}
    public function next(string $sql):PDOStatement{
        if(!$this->steps)throw new RuntimeException('Unexpected statement');
        [$match,$value]=array_shift($this->steps);if(!str_starts_with($sql,$match))throw new RuntimeException('Unexpected SQL');
        $this->log[]=$match;
        return new class($value) extends PDOStatement{
            public function __construct(private mixed $value){}
            public function execute(?array $params=null):bool{return true;}
            public function fetchColumn(int $column=0):mixed{return $this->value;}
            public function rowCount():int{return (int)$this->value;}
        };
    }
}
$now=1800000000;$id=new OidcIdentity('https://accounts.google.com','fixture-sub','sample@example.invalid',true,$now+10);$u=random_bytes(16);$base=random_bytes(32);
$auto=['SELECT @@autocommit',1];$clock=['SELECT UNIX_TIMESTAMP()',$now];$expired=['SELECT UNIX_TIMESTAMP()',$now+10];
$candidate=['SELECT user_id FROM identities',$u];$owner=['SELECT id FROM users',$u];$admin=['SELECT user_id FROM admin_principals',false];$session=['INSERT INTO sessions',1];
foreach([[$expired,'DENIED','rollback'],[$clock,'AUTHENTICATED','commit']] as [$end,$result,$last]){
    $pdo=new FederationPdo([$auto,$clock,$candidate,$owner,$candidate,$admin,$clock,$session,$end]);
    $r=(new PdoFederatedAccounts($pdo))->authenticate($id,'login',null,'es',null);
    ck($r['result']===$result&&(!$pdo->steps)&&end($pdo->log)===$last);
    ck(isset($r['token'])===($result==='AUTHENTICATED'));
}
$signup=[$auto,$clock,['SELECT user_id FROM identities',false],['SELECT id FROM users',false],['SELECT user_id FROM profiles',false],$clock,['INSERT INTO users',1],['INSERT INTO identities',1],['INSERT INTO workspaces',1],['INSERT INTO memberships',1],['INSERT INTO profiles',1],$session,$expired];
$pdo=new FederationPdo($signup);ck((new PdoFederatedAccounts($pdo))->authenticate($id,'signup','fixture-slug','es',null)===['result'=>'DENIED']&&!$pdo->steps&&end($pdo->log)==='rollback');
$link=[$auto,$clock,['SELECT user_id FROM identities',false],['SELECT u.id FROM users',$u],$admin,['SELECT user_id FROM identities',false],$clock,['INSERT INTO identities',1]];
$pdo=new FederationPdo([...$link,['SELECT u.id FROM users',false]]);ck((new PdoFederatedAccounts($pdo))->authenticate($id,'link',null,'es',$base)===['result'=>'DENIED']&&!$pdo->steps&&end($pdo->log)==='rollback');
$pdo=new FederationPdo([...$link,['SELECT u.id FROM users',$u],['UPDATE sessions',1],$expired]);ck((new PdoFederatedAccounts($pdo))->authenticate($id,'link',null,'es',$base)===['result'=>'DENIED']&&!$pdo->steps&&end($pdo->log)==='rollback');
$pdo=new FederationPdo([['SELECT @@autocommit',0]]);ck(!(new PdoFederatedAccounts($pdo))->permitsLink($base,'password')&&!$pdo->steps);
$password='synthetic long password';$hash=Credentials::hashPassword($password);
foreach([[$hash,true],[false,false],['different',false]] as [$fresh,$expected]){
    $pdo=new FederationPdo([$auto,['SELECT u.password_hash',$hash],['SELECT u.password_hash',$fresh]]);
    ck((new PdoFederatedAccounts($pdo))->permitsLink($base,$password)===$expected&&!$pdo->steps);
}
// A repeat link must not merely clear browser cookies while leaving other server sessions alive.
$repeat=[$auto,$clock,$candidate,['SELECT u.id FROM users',$u],$admin,$candidate,$clock];
$pdo=new FederationPdo([...$repeat,['SELECT u.id FROM users',$u],['UPDATE sessions',2],$clock]);
ck((new PdoFederatedAccounts($pdo))->authenticate($id,'link',null,'es',$base)===['result'=>'ALREADY_LINKED']&&!$pdo->steps&&end($pdo->log)==='commit');
$pdo=new FederationPdo([...$repeat,['SELECT u.id FROM users',false]]);
ck((new PdoFederatedAccounts($pdo))->authenticate($id,'link',null,'es',$base)===['result'=>'DENIED']&&!$pdo->steps&&end($pdo->log)==='rollback');
$pdo=new FederationPdo([...$repeat,['SELECT u.id FROM users',$u],['UPDATE sessions',2],$expired]);
ck((new PdoFederatedAccounts($pdo))->authenticate($id,'link',null,'es',$base)===['result'=>'DENIED']&&!$pdo->steps&&end($pdo->log)==='rollback');
echo "$n federated account fence checks passed\n";
