<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** Internal persistence contract: either all four account rows commit, or no successful result. */
interface RegistrationStore
{
    public function create(string $userId, string $workspaceId, #[\SensitiveParameter] string $emailKey,
        #[\SensitiveParameter] string $passwordHash, string $slug, string $locale): void;
}

final class EmailKey
{
    /** Initial policy: ASCII mailbox, case-insensitive account key, no alias rewriting. */
    public static function normalize(#[\SensitiveParameter] string $email): string
    {
        if (strlen($email) > 254 || preg_match('/\A[\x21-\x7e]+\z/D', $email) !== 1
            || str_contains($email, '"') || str_contains($email, '\\')
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Invalid email');
        }
        return strtolower($email);
    }
}

/** Internal account provisioning only. No login, session, verification email or publication. */
final class Registration
{
    public function __construct(private readonly RegistrationStore $store) {}

    /** @return array{userId:string,workspaceId:string,slug:string} Hex IDs are not bearer credentials. */
    public function register(#[\SensitiveParameter] string $email, #[\SensitiveParameter] string $password,
        string $slug, string $locale): array
    {
        $emailKey = EmailKey::normalize($email);
        $slug = ProfileSlug::validate($slug);
        if (!in_array($locale, ['es','en','pt'], true)) {
            throw new \InvalidArgumentException('Invalid locale');
        }
        // Validate before hashing; the public caller will need quotas and rate limits before this method.
        $hash = Credentials::hashPassword($password);
        $userId = bin2hex(random_bytes(16));
        $workspaceId = bin2hex(random_bytes(16));
        // A store failure or ambiguous commit must not yield a successful account or automatic retry.
        $this->store->create($userId, $workspaceId, $emailKey, $hash, $slug, $locale);
        return ['userId'=>$userId, 'workspaceId'=>$workspaceId, 'slug'=>$slug];
    }
}
