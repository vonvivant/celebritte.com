<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Exact column contract of 001 and its ledger, plus required nonunique index shapes. */
final class SchemaColumns
{
    // [COLUMN_TYPE, nullable, default literal, charset, collation]. Null means no literal default.
    private const ID=['binary(16)',false,null,null,null];
    private const DIGEST=['binary(32)',false,null,null,null];
    private const TIME=['datetime(6)',false,null,null,null];
    private const OPTIONAL_TIME=['datetime(6)',true,null,null,null];
    private const BOOL=['tinyint(1)',false,'0',null,null];
    private const MEMBERSHIP_STATE=["enum('ACTIVE','REVOKED')",false,"'ACTIVE'",'utf8mb4','utf8mb4_unicode_ci'];
    private const COLUMNS=[
        'users'=>[
            'id'=>self::ID,'email_key'=>['varbinary(254)',false,null,null,null],
            'password_hash'=>['varchar(255)',true,null,'ascii','ascii_bin'],'email_verified_at'=>self::OPTIONAL_TIME,
            'state'=>["enum('ACTIVE','SUSPENDED','DELETED')",false,"'ACTIVE'",'utf8mb4','utf8mb4_unicode_ci'],
            'locale'=>["enum('es','en','pt')",false,"'es'",'utf8mb4','utf8mb4_unicode_ci'],'created_at'=>self::TIME,
        ],
        'identities'=>['user_id'=>self::ID,'issuer'=>['varbinary(255)',false,null,null,null],'subject'=>['varbinary(255)',false,null,null,null],'created_at'=>self::TIME],
        'workspaces'=>['id'=>self::ID,'created_at'=>self::TIME],
        'memberships'=>['workspace_id'=>self::ID,'user_id'=>self::ID,'role'=>["enum('OWNER','COLLABORATOR')",false,null,'utf8mb4','utf8mb4_unicode_ci'],'state'=>self::MEMBERSHIP_STATE,'created_at'=>self::TIME],
        'profiles'=>['user_id'=>self::ID,'workspace_id'=>self::ID,'slug'=>['varchar(30)',false,null,'ascii','ascii_bin'],'public_opt_in'=>self::BOOL,'created_at'=>self::TIME],
        'events'=>[
            'id'=>self::ID,'workspace_id'=>self::ID,'owner_user_id'=>self::ID,'slug'=>['varchar(80)',false,null,'ascii','ascii_bin'],
            'title'=>['varchar(200)',false,null,'utf8mb4','utf8mb4_unicode_ci'],
            'lifecycle'=>["enum('DRAFT','PUBLISHED','UNPUBLISHED','ARCHIVED','SUSPENDED')",false,"'DRAFT'",'utf8mb4','utf8mb4_unicode_ci'],
            'visibility'=>["enum('PUBLIC','PRIVATE','INVITE_ONLY')",false,"'PRIVATE'",'utf8mb4','utf8mb4_unicode_ci'],
            'index_opt_in'=>self::BOOL,'policy_version'=>['bigint(20) unsigned',false,'1',null,null],'created_at'=>self::TIME,
        ],
        'event_members'=>['workspace_id'=>self::ID,'event_id'=>self::ID,'user_id'=>self::ID,'role'=>["enum('EDITOR','GUEST_MANAGER','CHECKIN')",false,null,'utf8mb4','utf8mb4_unicode_ci'],'state'=>self::MEMBERSHIP_STATE],
        'sessions'=>['token_digest'=>self::DIGEST,'user_id'=>self::ID,'created_at'=>self::TIME,'expires_at'=>self::TIME,'revoked_at'=>self::OPTIONAL_TIME],
        'identity_tokens'=>['token_digest'=>self::DIGEST,'user_id'=>self::ID,'purpose'=>["enum('VERIFY_EMAIL','RESET_PASSWORD')",false,null,'utf8mb4','utf8mb4_unicode_ci'],'created_at'=>self::TIME,'expires_at'=>self::TIME,'consumed_at'=>self::OPTIONAL_TIME,'revoked_at'=>self::OPTIONAL_TIME],
        // Ledger state inherits the database default; resolve its charset/collation from TABLES.
        'celebritte_schema_ledger'=>['name'=>['varchar(128)',false,null,'ascii','ascii_bin'],'sha256'=>['char(64)',false,null,'ascii','ascii_bin'],'state'=>["enum('APPLYING','APPLIED','FAILED')",false,null,'@ledger','@ledger'],'started_at'=>self::TIME,'finished_at'=>self::OPTIONAL_TIME],
    ];
    private const SECONDARY=[
        'identities'=>['user_id'], 'memberships'=>['user_id'], 'events'=>['workspace_id,owner_user_id'],
        'event_members'=>['workspace_id,user_id'], 'sessions'=>['user_id,expires_at'], 'identity_tokens'=>['user_id,purpose,expires_at'],
    ];

    public static function verify(array $rows,array $indexes,string $ledgerCharset,string $ledgerCollation): void
    {
        if (preg_match('/\A[a-z0-9_]{1,64}\z/D',$ledgerCharset)!==1 || preg_match('/\A[a-z0-9_]{1,64}\z/D',$ledgerCollation)!==1) { throw new \RuntimeException('Invalid ledger collation metadata'); }
        $seen=[];
        foreach ($rows as $r) {
            $t=$r['table_name']??null; $c=$r['column_name']??null;
            if (!is_string($t)||!is_string($c)||!isset(self::COLUMNS[$t][$c])||isset($seen[$t][$c])) { throw new \RuntimeException('Unexpected column'); }
            [$type,$nullable,$default,$charset,$collation]=self::COLUMNS[$t][$c];
            if ($charset==='@ledger') { $charset=$ledgerCharset; $collation=$ledgerCollation; }
            foreach (['column_default','charset','collation','extra','generation'] as $key) { if (!array_key_exists($key,$r)) { throw new \RuntimeException('Incomplete column metadata'); } }
            $actual=$r['column_default'];
            // MariaDB reports SQL NULL on nullable columns as NULL or the unquoted string NULL.
            if ($nullable && $actual==='NULL') { $actual=null; }
            if (($r['column_type']??null)!==$type || ($r['nullable']??null)!==($nullable?'YES':'NO') || $actual!==$default
                || $r['charset']!==$charset || $r['collation']!==$collation || $r['extra']!=='' || !in_array($r['generation'],[null,''],true)) { throw new \RuntimeException('Column contract differs'); }
            $seen[$t][$c]=true;
        }
        foreach (self::COLUMNS as $t=>$cols) { if (count($seen[$t]??[])!==count($cols)) { throw new \RuntimeException('Incomplete column inventory'); } }
        $groups=[];
        foreach ($indexes as $r) {
            $t=$r['table_name']??null; $name=$r['index_name']??null; $c=$r['column_name']??null; $pos=$r['position']??null;
            if (is_string($pos)&&preg_match('/\A[1-9][0-9]?\z/D',$pos)===1) { $pos=(int)$pos; }
            if (!is_string($t)||!is_string($c)||!isset(self::COLUMNS[$t][$c])||!is_string($name)||preg_match('/\A[A-Za-z0-9_]{1,64}\z/D',$name)!==1
                || $name==='PRIMARY'||!is_int($pos)||$pos<1||$pos>64||isset($groups[$t][$name][$pos])
                || !array_key_exists('prefix_length',$r)||$r['prefix_length']!==null||($r['index_type']??null)!=='BTREE'||($r['direction']??null)!=='A') { throw new \RuntimeException('Invalid secondary index metadata'); }
            $groups[$t][$name][$pos]=$c;
        }
        $actual=[];
        foreach ($groups as $t=>$indexes) foreach ($indexes as $cols) {
            ksort($cols,SORT_NUMERIC);
            if (array_keys($cols)!==range(1,count($cols))) { throw new \RuntimeException('Incomplete secondary index'); }
            $actual[$t][]=implode(',',$cols);
        }
        $expected=self::SECONDARY;
        foreach ($actual as &$keys) { sort($keys,SORT_STRING); } unset($keys);
        ksort($actual); ksort($expected);
        if ($actual!==$expected) { throw new \RuntimeException('Secondary index contract differs'); }
    }
}
