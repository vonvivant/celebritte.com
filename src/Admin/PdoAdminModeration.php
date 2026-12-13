<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Billing\PdoPublicationEntitlements;

/** Explicit moderation. Never reads event payloads, email addresses, secrets or guest text. */
final class PdoAdminModeration
{
    public function __construct(private readonly \PDO $pdo,private readonly PdoAdminAccess $access)
    {if(!$access->connectionIs($pdo))throw new \InvalidArgumentException('Shared transaction required');}

    public function users(string $admin,string $base,?string $after):?array
    {
        $cursor=$after===null?null:AdminModeration::id($after);
        return $this->transaction(function()use($admin,$base,$cursor):?array{
            $actor=$this->access->actorWithin($admin,$base,'users.read',false);if($actor===null)return null;
            $sql="SELECT LOWER(HEX(u.id)) AS id,u.state,u.locale,u.email_verified_at IS NOT NULL AS verified,u.created_at,COALESCE(v.version,1) AS version,a.user_id IS NOT NULL AS protected FROM users u LEFT JOIN admin_user_versions v ON v.user_id=u.id LEFT JOIN admin_principals a ON a.user_id=u.id";
            $rows=$this->q($sql.($cursor===null?'':' WHERE u.id>?').' ORDER BY u.id LIMIT 51',$cursor===null?[]:[$cursor])->fetchAll(\PDO::FETCH_ASSOC);
            $more=count($rows)>50;if($more)array_pop($rows);$out=[];
            foreach($rows as $row){
                AdminModeration::id($row['id']);
                if(!in_array($row['state'],['ACTIVE','SUSPENDED','DELETED'],true)||!in_array($row['locale'],['es','en','pt'],true))throw new \RuntimeException('Invalid account state');
                $out[]=['id'=>$row['id'],'state'=>$row['state'],'locale'=>$row['locale'],'verified'=>self::flag($row['verified']),'createdAt'=>$row['created_at'],'version'=>(string)AdminModeration::version($row['version']),'protected'=>self::flag($row['protected'])];
            }
            return ['users'=>$out,'canWrite'=>AdminPolicy::permits($actor['role'],'users.write'),'next'=>$more?end($out)['id']:null];
        });
    }

    public function changeUser(string $admin,string $base,string $user,string $version,string $action,string $reason):array
    {
        $id=AdminModeration::id($user);$expected=AdminModeration::version($version);
        AdminOfferTerms::reason($reason);AdminModeration::transition('ACTIVE',$action);
        return $this->transaction(function()use($admin,$base,$user,$id,$expected,$action,$reason):array{
            $actor=$this->access->actorWithin($admin,$base,'users.write',true);
            if($actor===null||$actor['id']===$user)return ['result'=>'DENIED'];
            $state=$this->q('SELECT state FROM users WHERE id=? FOR UPDATE',[$id])->fetchColumn();
            if($state===false)return ['result'=>'NOT_FOUND'];
            // Every administrative principal, even disabled, is managed offline, never via this endpoint.
            if($this->q('SELECT user_id FROM admin_principals WHERE user_id=? FOR UPDATE',[$id])->fetchColumn()!==false)return ['result'=>'PROTECTED'];
            $v=$this->q('SELECT version FROM admin_user_versions WHERE user_id=? FOR UPDATE',[$id])->fetchColumn();
            $current=$v===false?1:AdminModeration::version($v);
            if($current!==$expected)return ['result'=>'CONFLICT'];
            if($current===AdminModeration::MAX_VERSION)return ['result'=>'LIMIT'];
            $next=AdminModeration::transition($state,$action);
            if($next===null)return ['result'=>'INVALID_STATE'];
            $withdrawn=0;
            if(in_array($action,['suspend','reactivate'],true)){
                // Account lock fences existing owner actions. Also withdraw legacy publications on reactivation.
                // A deadlock aborts the entire operation.
                $events=$this->q("SELECT id,workspace_id,policy_version FROM events WHERE owner_user_id=? AND lifecycle='PUBLISHED' ORDER BY id FOR UPDATE",[$id])->fetchAll(\PDO::FETCH_ASSOC);
                foreach($events as $event){
                    $this->withdraw($event['workspace_id'],$event['id'],AdminModeration::version($event['policy_version']));
                    ++$withdrawn;
                }
            }
            if($state!==$next)$this->one('UPDATE users SET state=? WHERE id=? AND state=?',[$next,$id,$state]);
            // On every moderation action revoke prior sessions and pending identity tokens, even on reactivation.
            $this->q('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$id]);
            $this->q('UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND consumed_at IS NULL AND revoked_at IS NULL',[$id]);
            if($v===false)$this->one('INSERT INTO admin_user_versions(user_id,version) VALUES(?,2)',[$id]);
            else $this->one('UPDATE admin_user_versions SET version=version+1 WHERE user_id=? AND version=?',[$id,$current]);
            $this->access->auditWithin(hex2bin($actor['id']),'users.'.$action,$id,$reason,['before'=>$state,'after'=>$next,'versionBefore'=>(string)$current,'versionAfter'=>(string)($current+1),'withdrawn'=>$withdrawn],$this->access->freshNow($actor));
            return ['result'=>'SAVED','id'=>$user,'state'=>$next,'version'=>(string)($current+1),'withdrawn'=>$withdrawn];
        });
    }

    public function events(string $admin,string $base,?string $after):?array
    {
        $cursor=$after===null?null:AdminModeration::id($after);
        return $this->transaction(function()use($admin,$base,$cursor):?array{
            $actor=$this->access->actorWithin($admin,$base,'events.read',false);if($actor===null)return null;
            $rows=$this->q('SELECT LOWER(HEX(id)) AS id,LOWER(HEX(workspace_id)) AS workspace,LOWER(HEX(owner_user_id)) AS owner,lifecycle,visibility,policy_version,created_at FROM events'.($cursor===null?'':' WHERE id>?').' ORDER BY id LIMIT 51',$cursor===null?[]:[$cursor])->fetchAll(\PDO::FETCH_ASSOC);
            $more=count($rows)>50;if($more)array_pop($rows);$out=[];
            foreach($rows as $row){
                foreach(['id','workspace','owner'] as $k)AdminModeration::id($row[$k]);
                if(!in_array($row['lifecycle'],['DRAFT','PUBLISHED','UNPUBLISHED','ARCHIVED','SUSPENDED'],true)||!in_array($row['visibility'],['PUBLIC','PRIVATE','INVITE_ONLY'],true))throw new \RuntimeException('Invalid event state');
                $out[]=['id'=>$row['id'],'workspace'=>$row['workspace'],'owner'=>$row['owner'],'state'=>$row['lifecycle'],'visibility'=>$row['visibility'],'version'=>(string)AdminModeration::version($row['policy_version']),'createdAt'=>$row['created_at']];
            }
            return ['events'=>$out,'canWrite'=>AdminPolicy::permits($actor['role'],'events.write'),'next'=>$more?end($out)['id']:null];
        });
    }

    public function withdrawEvent(string $admin,string $base,string $workspace,string $event,string $version,string $reason):array
    {
        $w=AdminModeration::id($workspace);$e=AdminModeration::id($event);$expected=AdminModeration::version($version);AdminOfferTerms::reason($reason);
        return $this->transaction(function()use($admin,$base,$w,$e,$event,$expected,$reason):array{
            $actor=$this->access->actorWithin($admin,$base,'events.write',true);if($actor===null)return ['result'=>'DENIED'];
            $row=$this->q('SELECT lifecycle,policy_version FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)return ['result'=>'NOT_FOUND'];
            if(AdminModeration::version($row['policy_version'])!==$expected)return ['result'=>'CONFLICT'];
            if($row['lifecycle']!=='PUBLISHED')return ['result'=>'INVALID_STATE'];
            $next=$this->withdraw($w,$e,$expected);
            $this->access->auditWithin(hex2bin($actor['id']),'events.withdraw',$e,$reason,['before'=>'PUBLISHED','after'=>'UNPUBLISHED','versionBefore'=>(string)$expected,'versionAfter'=>(string)$next],$this->access->freshNow($actor));
            return ['result'=>'SAVED','id'=>$event,'state'=>'UNPUBLISHED','version'=>(string)$next];
        });
    }

    /** Financial evidence remains immutable. Only the internal right may be revoked here. */
    public function freeRights(string $admin,string $base,string $workspace,string $event,?string $after):?array
    {
        $w=AdminModeration::id($workspace);$e=AdminModeration::id($event);$cursor=$after===null?null:AdminModeration::id($after);
        return $this->transaction(function()use($admin,$base,$w,$e,$cursor):?array{
            $actor=$this->access->actorWithin($admin,$base,'free-rights.read',false);if($actor===null)return null;
            if($this->q('SELECT id FROM events WHERE workspace_id=? AND id=?',[$w,$e])->fetchColumn()!==$e)return null;
            $rows=$this->q("SELECT LOWER(HEX(r.order_id)) AS id,LOWER(HEX(g.policy_id)) AS policy,r.granted_at,r.expires_at,r.revoked_at FROM billing_entitlements r JOIN billing_orders o ON o.id=r.order_id AND o.workspace_id=r.workspace_id AND o.event_id=r.event_id JOIN billing_free_grants g ON g.order_id=o.id AND g.workspace_id=o.workspace_id AND g.event_id=o.event_id AND g.owner_user_id=o.owner_user_id WHERE r.workspace_id=? AND r.event_id=? AND o.environment='sandbox' AND o.currency='ARS' AND o.state='FREE_GRANTED' AND o.total_minor=0".($cursor===null?'':' AND r.order_id>?').' ORDER BY r.order_id LIMIT 51',$cursor===null?[$w,$e]:[$w,$e,$cursor])->fetchAll(\PDO::FETCH_ASSOC);
            $more=count($rows)>50;if($more)array_pop($rows);$out=[];
            foreach($rows as $row){
                AdminModeration::id($row['id']);AdminModeration::id($row['policy']);
                $granted=self::timestamp($row['granted_at']);$expires=self::timestamp($row['expires_at']);$revoked=$row['revoked_at']===null?null:self::timestamp($row['revoked_at']);
                if($expires<=$granted||($revoked!==null&&$revoked<$granted))throw new \RuntimeException('Invalid right');
                $out[]=['id'=>$row['id'],'policy'=>$row['policy'],'grantedAt'=>$granted,'expiresAt'=>$expires,'revokedAt'=>$revoked];
            }
            return ['rights'=>$out,'canWrite'=>AdminPolicy::permits($actor['role'],'free-rights.revoke'),'next'=>$more?end($out)['id']:null];
        });
    }

    public function revokeFree(string $admin,string $base,string $workspace,string $event,string $order,string $reason):array
    {
        $w=AdminModeration::id($workspace);$e=AdminModeration::id($event);$o=AdminModeration::id($order);AdminOfferTerms::reason($reason);
        return $this->transaction(function()use($admin,$base,$workspace,$event,$order,$w,$e,$o,$reason):array{
            $actor=$this->access->actorWithin($admin,$base,'free-rights.revoke',true);if($actor===null)return ['result'=>'DENIED'];
            // Same event-first ordering as grant/reconciliation. No stale read view before the right check.
            $row=$this->q('SELECT lifecycle,policy_version FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)return ['result'=>'NOT_FOUND'];
            $right=$this->q("SELECT o.merchant,r.granted_at,r.revoked_at FROM billing_entitlements r JOIN billing_orders o ON o.id=r.order_id AND o.workspace_id=r.workspace_id AND o.event_id=r.event_id JOIN billing_free_grants g ON g.order_id=o.id AND g.workspace_id=o.workspace_id AND g.event_id=o.event_id AND g.owner_user_id=o.owner_user_id WHERE r.order_id=? AND r.workspace_id=? AND r.event_id=? AND o.environment='sandbox' AND o.currency='ARS' AND o.state='FREE_GRANTED' AND o.total_minor=0 FOR UPDATE",[$o,$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if($right===false)return ['result'=>'NOT_FOUND'];
            if($right['revoked_at']!==null)return ['result'=>'ALREADY_REVOKED','id'=>$order,'revokedAt'=>self::timestamp($right['revoked_at'])];
            $now=$this->access->freshNow($actor);
            if($now<self::timestamp($right['granted_at']))return ['result'=>'CONFLICT'];
            $this->one('UPDATE billing_entitlements SET revoked_at=? WHERE order_id=? AND workspace_id=? AND event_id=? AND revoked_at IS NULL',[$now,$o,$w,$e]);
            $active=(new PdoPublicationEntitlements($this->pdo,$right['merchant'],'sandbox'))->activeUntil($workspace,$event,$now);
            $version=AdminModeration::version($row['policy_version']);$next=AdminModeration::withdrawVersion($version);
            $withdrawn=$row['lifecycle']==='PUBLISHED'&&($active===null||$version===AdminModeration::MAX_VERSION);
            if($withdrawn)$this->withdraw($w,$e,$version);
            else{
                // Fence every guest credential, including when another purchased right survives.
                $this->q('UPDATE event_guest_grants SET revoked_at=? WHERE workspace_id=? AND event_id=? AND revoked_at IS NULL',[$now,$w,$e]);
                if($next!==$version)$this->one('UPDATE events SET policy_version=? WHERE workspace_id=? AND id=? AND policy_version=?',[$next,$w,$e,$version]);
            }
            $this->access->auditWithin(hex2bin($actor['id']),'free.revoke',$o,$reason,['event'=>$event,'workspace'=>$workspace,'revokedAt'=>$now,'withdrawn'=>$withdrawn,'policyVersion'=>(string)$next],$this->access->freshNow($actor));
            return ['result'=>'SAVED','id'=>$order,'revokedAt'=>$now,'withdrawn'=>$withdrawn];
        });
    }

    private static function timestamp(mixed $v):int
    {$n=AdminModeration::version($v);if($n>253402300799)throw new \RuntimeException('Invalid right clock');return $n;}

    private function withdraw(string $w,string $e,int $version):int
    {
        $next=AdminModeration::withdrawVersion($version);
        $this->q('DELETE FROM event_publications WHERE workspace_id=? AND event_id=?',[$w,$e]);
        $this->q('UPDATE event_guest_grants SET revoked_at=UNIX_TIMESTAMP() WHERE workspace_id=? AND event_id=? AND revoked_at IS NULL',[$w,$e]);
        $this->one("UPDATE events SET lifecycle='UNPUBLISHED',index_opt_in=0,policy_version=? WHERE workspace_id=? AND id=? AND lifecycle='PUBLISHED' AND policy_version=?",[$next,$w,$e,$version]);
        return $next;
    }

    /** Audit index intentionally excludes reasons and arbitrary JSON; detailed disclosure needs a separate policy. */
    public function audit(string $admin,string $base,?string $after):?array
    {
        $cursor=$after===null?null:AdminModeration::id($after);
        return $this->transaction(function()use($admin,$base,$cursor):?array{
            if($this->access->actorWithin($admin,$base,'audit.read',false)===null)return null;
            $rows=$this->q('SELECT LOWER(HEX(id)) AS id,LOWER(HEX(actor_id)) AS actor,operation,LOWER(HEX(subject_id)) AS subject,created_at FROM admin_audit'.($cursor===null?'':' WHERE id>?').' ORDER BY id LIMIT 51',$cursor===null?[]:[$cursor])->fetchAll(\PDO::FETCH_ASSOC);
            $more=count($rows)>50;if($more)array_pop($rows);$out=[];
            foreach($rows as $row){
                foreach(['id','actor','subject'] as $k)AdminModeration::id($row[$k]);
                if(!is_string($row['operation'])||!preg_match('/\A[a-z][a-z0-9.]{0,47}\z/D',$row['operation']))throw new \RuntimeException('Invalid audit operation');
                $out[]=['id'=>$row['id'],'actor'=>$row['actor'],'subject'=>$row['subject'],'operation'=>$row['operation'],'createdAt'=>AdminModeration::version($row['created_at'])];
            }
            return ['audit'=>$out,'next'=>$more?end($out)['id']:null];
        });
    }
    private static function flag(mixed $v):bool{if(!in_array($v,[0,1,'0','1'],true))throw new \RuntimeException('Invalid boolean');return (int)$v===1;}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Moderation query unconfirmed');return $s;}
    private function one(string $sql,array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Moderation write unconfirmed');}
    private function transaction(callable $fn):?array
    {
        if($this->pdo->inTransaction())throw new \LogicException('Independent moderation transaction required');
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('Moderation transaction unavailable');
            $out=$fn();if(!$this->pdo->commit())throw new \RuntimeException('Moderation commit unconfirmed');return $out;
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Moderation not confirmed; inspect state before retry');}
    }
}
