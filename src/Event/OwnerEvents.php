<?php
declare(strict_types=1);
namespace Celebritte\Event;

interface OwnerEventBackend
{
    public function listEvents(#[\SensitiveParameter] string $digest,string $workspace): ?array;
    public function createEvent(#[\SensitiveParameter] string $digest,string $workspace,string $slug,string $title): array;
    public function editDraft(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $op,int $version,array $fields): string;
}

/** Draft management, including restoration to private DRAFT; never publication, grants or entitlement acquisition. */
final class OwnerEvents
{
    public const MAX_VERSION=999999999999999999;
    public const LIMIT=500;
    public static function values(array $fields): array
    {
        if (count($fields)!==2 || !is_string($fields['slug']??null) || !is_string($fields['title']??null)) throw new \InvalidArgumentException('Invalid event fields');
        $slug=$fields['slug']; $title=$fields['title'];
        if (!preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\z/D',$slug) || str_contains($slug,'--')) throw new \InvalidArgumentException('Invalid event slug');
        if (strlen($title)>800 || preg_match('//u',$title)!==1 || preg_match('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u',$title) || !preg_match('/[^\p{Z}\s]/u',$title) || preg_match_all('/./us',$title)>200) throw new \InvalidArgumentException('Invalid event title');
        return [$slug,$title];
    }
    public static function id(string $id): string
    {
        if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid event scope');
        return hex2bin($id);
    }
    public static function version(mixed $value): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$value)) throw new \RuntimeException('Invalid event version');
        return (int)$value;
    }
    public static function project(array $row): array
    {
        self::id($row['id']); [$slug,$title]=self::values(['slug'=>$row['slug'],'title'=>$row['title']]);
        if (!in_array($row['lifecycle'],['DRAFT','PUBLISHED','UNPUBLISHED','ARCHIVED','SUSPENDED'],true) || !in_array($row['visibility'],['PUBLIC','PRIVATE','INVITE_ONLY'],true)) throw new \RuntimeException('Invalid event state');
        return ['id'=>$row['id'],'slug'=>$slug,'title'=>$title,'lifecycle'=>$row['lifecycle'],'visibility'=>$row['visibility'],'version'=>(string)self::version($row['version'])];
    }
}
