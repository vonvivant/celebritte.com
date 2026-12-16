<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Narrow contracts for the initial schema and the dedicated login/logout account. */
final class SchemaSecurity
{
    public static function objects(array $counts): void
    {
        // Visibility of metadata is a separate operator prerequisite, not inferred from zeros.
        if (array_keys($counts)!==['triggers','routines','events','views']) { throw new \RuntimeException('Incomplete object inventory'); }
        foreach ($counts as $count) {
            if (!in_array($count,[0,'0'],true)) { throw new \RuntimeException('Unexpected schema object'); }
        }
    }

    public static function session(array $checks): void
    {
        if (array_keys($checks)!==['foreign_keys','checks','unique_keys']) { throw new \RuntimeException('Incomplete session checks'); }
        foreach ($checks as $check) {
            if (!in_array($check,[1,'1'],true)) { throw new \RuntimeException('Constraint checks disabled'); }
        }
    }

    /** Strict subset of MariaDB SHOW GRANTS, with no roles or broad/column-level grants. */
    public static function loginGrants(string $database,string $account,mixed $role,#[\SensitiveParameter] array $grants): void
    {
        if (preg_match('/\A[A-Za-z0-9_]{1,64}\z/D',$database)!==1
            || preg_match('/\A([A-Za-z0-9_]{1,80})@(localhost|127\.0\.0\.1)\z/D',$account,$m)!==1
            || $role!==null || !array_is_list($grants) || count($grants)<2 || count($grants)>3) {
            throw new \RuntimeException('Login account contract differs');
        }
        $principal='`'.$m[1].'`@`'.$m[2].'`';
        $suffix=' TO '.$principal;
        $expected=['sessions'=>['INSERT','SELECT','UPDATE'],'users'=>['SELECT']];
        $actual=[]; $usage=false;
        foreach ($grants as $grant) {
            if (!is_string($grant) || strlen($grant)>1024 || preg_match('/[\x00-\x1f\x7f]/',$grant)!==0) { throw new \RuntimeException('Unexpected grant metadata'); }
            // MariaDB can include a native-password verifier in USAGE. Never retain or log it.
            $base='GRANT USAGE ON *.*'.$suffix;
            if ($grant===$base || preg_match('/\A'.preg_quote($base,'/')." IDENTIFIED BY PASSWORD '\\*[0-9A-F]{40}'\z/D",$grant)===1) {
                if ($usage) { throw new \RuntimeException('Duplicate usage grant'); }
                $usage=true; continue;
            }
            if (!str_ends_with($grant,$suffix)) { throw new \RuntimeException('Unexpected grant principal or options'); }
            $body=substr($grant,0,-strlen($suffix));
            $pattern='/\AGRANT ([A-Z]+(?:, [A-Z]+)*) ON `'.preg_quote($database,'/').'`\.`(users|sessions)`\z/D';
            if (preg_match($pattern,$body,$parts)!==1 || isset($actual[$parts[2]])) { throw new \RuntimeException('Unexpected grant scope'); }
            $privileges=explode(', ',$parts[1]); sort($privileges,SORT_STRING);
            $actual[$parts[2]]=$privileges;
        }
        ksort($actual,SORT_STRING);
        if ($actual!==$expected) { throw new \RuntimeException('Login account grants differ'); }
    }

    /** Explicit, direct column privileges, not RLS. No wildcard, delegation or extra roles; explicit table DELETE is separately allowlisted. */
    private const COLUMN_ROLES=[
        'identity_mail_signup'=>[
            'users'=>['INSERT'=>['id','email_key','locale','created_at']],
            'workspaces'=>['INSERT'=>['id','created_at']],
            'memberships'=>['INSERT'=>['workspace_id','user_id','role','created_at']],
            'profiles'=>['INSERT'=>['user_id','workspace_id','slug','created_at']],
            'identity_tokens'=>['INSERT'=>['token_digest','user_id','purpose','created_at','expires_at']],
            'identity_mail_outbox'=>['INSERT'=>['token_digest','email_digest','locale','envelope','available_at','created_at']],
        ],
        'identity_mail_activate'=>[
            'users'=>['SELECT'=>['id','email_key','state','email_verified_at'],'UPDATE'=>['password_hash','email_verified_at']],
            'identity_tokens'=>['SELECT'=>['token_digest','user_id','purpose','consumed_at','revoked_at','expires_at'],'UPDATE'=>['consumed_at','revoked_at']],
            'identity_mail_outbox'=>['SELECT'=>['token_digest','email_digest']],
        ],
        'identity_mail_request'=>[
            'users'=>['SELECT'=>['id','email_key','state','email_verified_at','password_hash','locale']],
            'identity_tokens'=>['SELECT'=>['user_id','purpose','consumed_at','revoked_at','created_at'],'INSERT'=>['token_digest','user_id','purpose','created_at','expires_at'],'UPDATE'=>['revoked_at']],
            'identity_mail_outbox'=>['INSERT'=>['token_digest','email_digest','locale','envelope','available_at','created_at']],
        ],
        'identity_mail_worker'=>[
            'users'=>['SELECT'=>['id','email_key','state','email_verified_at','password_hash']],
            'identity_tokens'=>['SELECT'=>['token_digest','user_id','purpose','consumed_at','revoked_at','expires_at']],
            'identity_mail_outbox'=>['SELECT'=>['token_digest','email_digest','locale','envelope','state','attempts','available_at','lease_until'],'UPDATE'=>['state','attempts','available_at','lease_until','envelope']],
        ],
        'oidc_unlink'=>[
            'users'=>['SELECT'=>['id','password_hash','state','email_verified_at']],
            'sessions'=>['SELECT'=>['user_id','token_digest','revoked_at','expires_at','created_at'],'UPDATE'=>['revoked_at']],
            'admin_principals'=>['SELECT'=>['user_id']],
            'identities'=>['SELECT'=>['user_id','issuer'],'DELETE'=>[]],
        ],
        'identity_login'=>[
            'users'=>['SELECT'=>['id','email_key','password_hash','state','email_verified_at']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at'],'INSERT'=>['token_digest','user_id','created_at','expires_at'],'UPDATE'=>['revoked_at']],
        ],
        'billing_owner_read'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_price_versions'=>['SELECT'=>['id','plan_code','market','currency','base_minor','tax_bps','duration_days','valid_from','valid_until','enabled']],
            'billing_price_addons'=>['SELECT'=>['price_version_id','code','unit_minor','max_quantity']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','owner_user_id','merchant','environment','currency','state','total_minor','quote_expires_at','created_at']],
            'billing_entitlements'=>['SELECT'=>['order_id','workspace_id','event_id','granted_at','expires_at','revoked_at']],
        ],
        'billing_checkout'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_price_versions'=>['SELECT'=>['id','plan_code','market','currency','base_minor','tax_bps','duration_days','valid_from','valid_until','enabled','free_allowed']],
            'billing_price_addons'=>['SELECT'=>['price_version_id','code','unit_minor','max_quantity']],
            'billing_coupons'=>['SELECT'=>['price_version_id','id','kind','discount_value','expires_at','max_uses','used_slots','enabled'],'UPDATE'=>['used_slots']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','owner_user_id','request_key','request_hash','quote_json','quote_hash','state','price_version_id','coupon_id','merchant','environment','currency'],'INSERT'=>['id','workspace_id','event_id','owner_user_id','request_key','request_hash','price_version_id','coupon_id','merchant','environment','currency','total_minor','quote_json','quote_hash','state','created_at','quote_expires_at'],'UPDATE'=>['state']],
            'billing_free_switch'=>['SELECT'=>['id','enabled']],
            'billing_free_policies'=>['SELECT'=>['id','price_version_id','enabled','valid_from','valid_until','max_grants','max_per_workspace','used_slots']],
            'billing_free_grants'=>['SELECT'=>['order_id','policy_id','workspace_id']],
        ],
        'billing_free_grant'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','owner_user_id','merchant','environment','currency','state','total_minor','quote_expires_at','price_version_id','coupon_id','quote_json','quote_hash','created_at'],'UPDATE'=>['state']],
            'billing_price_versions'=>['SELECT'=>['id','market','currency','enabled','free_allowed']],
            'billing_free_switch'=>['SELECT'=>['id','enabled']],
            'billing_free_policies'=>['SELECT'=>['id','price_version_id','enabled','valid_from','valid_until','max_grants','max_per_workspace','used_slots'],'UPDATE'=>['used_slots']],
            'billing_free_grants'=>['SELECT'=>['order_id','policy_id','workspace_id','event_id'],'INSERT'=>['order_id','policy_id','workspace_id','event_id','owner_user_id','granted_at']],
            'billing_entitlements'=>['SELECT'=>['order_id','workspace_id','event_id'],'INSERT'=>['order_id','workspace_id','event_id','granted_at','expires_at','revoked_at']],
        ],
        'billing_dispatch'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','owner_user_id','merchant','environment','currency','state','total_minor','quote_expires_at','price_version_id','coupon_id','quote_json','quote_hash','created_at'],'UPDATE'=>['state']],
        ],
        'billing_preference'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','owner_user_id','merchant','environment','currency','state','total_minor','quote_expires_at']],
            'billing_provider_preferences'=>['SELECT'=>['order_id','merchant','environment','preference_id','checkout_url'],'INSERT'=>['order_id','merchant','environment','preference_id','checkout_url','recorded_at']],
        ],
        'public_timing'=>[
            'profiles'=>['SELECT'=>['user_id','workspace_id','slug']],
            'users'=>['SELECT'=>['id','state','email_verified_at','locale']],
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','slug','lifecycle','visibility','index_opt_in','policy_version']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','schema_version','payload_json','payload_hash']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','expires_at','revoked_at','granted_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_published_timing'=>['SELECT'=>['workspace_id','event_id','version','policy_version','revision_id','timing_version','changed_at']],
            'organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','ends_at','time_zone']],
        ],
        'guest_reader_timing'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','schema_version','payload_json','payload_hash']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at']],
            'event_published_timing'=>['SELECT'=>['workspace_id','event_id','version','policy_version','revision_id','timing_version','changed_at']],
            'organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','ends_at','time_zone']],
        ],
        'owner_timing'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'event_published_timing'=>['SELECT'=>['workspace_id','event_id','version','policy_version','revision_id','timing_version','changed_at'],'INSERT'=>['workspace_id','event_id','version','policy_version','revision_id','timing_version','changed_at'],'UPDATE'=>['version','policy_version','revision_id','timing_version','changed_at']],
            'organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','ends_at','time_zone']],
        ],
        'guest_mail_consent'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at','email_key']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','token_digest','scope','policy_version','expires_at','redeemed_at','revoked_at']],
            'guest_invitation_recipient_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','version','enabled','email_digest','verified_at','policy_version','expires_at','changed_at'],'INSERT'=>['workspace_id','event_id','recipient_id','version','enabled','email_digest','verified_at','policy_version','expires_at','changed_at'],'UPDATE'=>['version','enabled','email_digest','verified_at','policy_version','expires_at','changed_at']],
        ],
        'invitation_consent_reader'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at','email_key']],
            'events'=>['SELECT'=>['workspace_id','id','lifecycle','visibility','policy_version']],
            'guest_invitation_recipient_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','enabled','email_digest','verified_at','policy_version','expires_at']],
        ],
        'invitation_suppression'=>[
            'organizer_mail_suppression'=>['SELECT'=>['email_digest','reason','blocked','version']],
        ],
        'owner_invitation_mail'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','id','token_digest','scope','policy_version','expires_at','redeemed_at','revoked_at']],
            'guest_invitation_mail_attempts'=>['SELECT'=>['workspace_id','event_id','grant_id','claim_id','reserved_at','status','finished_at'],'INSERT'=>['workspace_id','event_id','grant_id','claim_id','reserved_at','status'],'UPDATE'=>['status','finished_at']],
        ],
        'owner_drafts'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','payload_json','payload_hash','created_at'],'INSERT'=>['id','workspace_id','event_id','author_user_id','schema_version','payload_json','payload_hash','created_at']],
            'event_drafts'=>['SELECT'=>['workspace_id','event_id','revision_id','version'],'INSERT'=>['workspace_id','event_id','revision_id','version','updated_at'],'UPDATE'=>['revision_id','version','updated_at']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
        ],
        'owner_publication'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version'],'UPDATE'=>['lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_drafts'=>['SELECT'=>['workspace_id','event_id','revision_id','version']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','payload_json','payload_hash']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id'],'INSERT'=>['workspace_id','event_id','revision_id','published_at'],'UPDATE'=>['revision_id','published_at'],'DELETE'=>[]],
        ],
        'owner_guest_grants'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'organizer_invitations'=>['SELECT'=>['workspace_id','event_id','id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','id','invitation_id','scope','policy_version','issued_at','expires_at','redeemed_at','session_expires_at','revoked_at'],'INSERT'=>['workspace_id','event_id','id','invitation_id','scope','policy_version','token_digest','issued_at','expires_at'],'UPDATE'=>['revoked_at']],
        ],
        'admin_elevation'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at','password_hash']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'admin_principals'=>['SELECT'=>['user_id','role','enabled','generation','seed_envelope','last_counter'],'UPDATE'=>['last_counter']],
            'admin_sessions'=>['SELECT'=>['user_id','token_digest','base_digest','revoked_at'],'INSERT'=>['token_digest','user_id','base_digest','generation','issued_at','expires_at','mfa_at'],'UPDATE'=>['revoked_at']],
            'admin_audit'=>['INSERT'=>['id','actor_id','operation','subject_id','reason','detail_json','created_at']],
        ],
        'admin_prices'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'admin_principals'=>['SELECT'=>['user_id','role','enabled','generation']],
            'admin_sessions'=>['SELECT'=>['token_digest','user_id','base_digest','generation','issued_at','expires_at','mfa_at','revoked_at']],
            'admin_audit'=>['INSERT'=>['id','actor_id','operation','subject_id','reason','detail_json','created_at']],
            'admin_catalog_mutex'=>['SELECT'=>['id']],
            'billing_price_versions'=>['SELECT'=>['id','plan_code','market','currency','base_minor','tax_bps','duration_days','valid_from','valid_until','enabled','free_allowed','admin_version'],'INSERT'=>['id','plan_code','market','currency','base_minor','tax_bps','duration_days','valid_from','valid_until','enabled','free_allowed'],'UPDATE'=>['enabled','admin_version']],
            'billing_price_addons'=>['SELECT'=>['price_version_id','code','unit_minor','max_quantity'],'INSERT'=>['price_version_id','code','unit_minor','max_quantity']],
        ],
        'admin_offers'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'admin_principals'=>['SELECT'=>['user_id','role','enabled','generation']],
            'admin_sessions'=>['SELECT'=>['token_digest','user_id','base_digest','generation','issued_at','expires_at','mfa_at','revoked_at']],
            'admin_audit'=>['INSERT'=>['id','actor_id','operation','subject_id','reason','detail_json','created_at']],
            'admin_catalog_mutex'=>['SELECT'=>['id']],
            'billing_price_versions'=>['SELECT'=>['id','market','currency','valid_from','valid_until','free_allowed']],
            'billing_coupons'=>['SELECT'=>['price_version_id','id','kind','discount_value','expires_at','max_uses','used_slots','enabled','admin_version'],'INSERT'=>['price_version_id','id','kind','discount_value','expires_at','max_uses'],'UPDATE'=>['enabled','admin_version']],
            'billing_free_policies'=>['SELECT'=>['id','price_version_id','valid_from','valid_until','max_grants','max_per_workspace','used_slots','enabled','admin_version'],'INSERT'=>['id','price_version_id','valid_from','valid_until','max_grants','max_per_workspace'],'UPDATE'=>['enabled','admin_version']],
            'billing_free_switch'=>['SELECT'=>['id','enabled','admin_version'],'UPDATE'=>['enabled','admin_version']],
        ],
        'admin_moderation'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at','locale','created_at'],'UPDATE'=>['state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at'],'UPDATE'=>['revoked_at']],
            'admin_principals'=>['SELECT'=>['user_id','role','enabled','generation']],
            'admin_sessions'=>['SELECT'=>['token_digest','user_id','base_digest','generation','issued_at','expires_at','mfa_at','revoked_at']],
            'admin_audit'=>['SELECT'=>['id','actor_id','operation','subject_id','created_at'],'INSERT'=>['id','actor_id','operation','subject_id','reason','detail_json','created_at']],
            'identity_tokens'=>['SELECT'=>['user_id','consumed_at','revoked_at'],'UPDATE'=>['revoked_at']],
            'admin_user_versions'=>['SELECT'=>['user_id','version'],'INSERT'=>['user_id','version'],'UPDATE'=>['version']],
            'events'=>['SELECT'=>['id','workspace_id','owner_user_id','lifecycle','visibility','policy_version','created_at'],'UPDATE'=>['lifecycle','index_opt_in','policy_version']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id'],'DELETE'=>[]],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','revoked_at'],'UPDATE'=>['revoked_at']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at'],'UPDATE'=>['revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','currency','state','total_minor','owner_user_id']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id','policy_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
        ],
        'oidc_attempts'=>[
            'oidc_attempts'=>['SELECT'=>['state_digest','browser_digest','provider','client_scope','secret_envelope','mode','slug','locale','base_digest','expires_at'],'INSERT'=>['state_digest','browser_digest','provider','client_scope','secret_envelope','mode','slug','locale','base_digest','created_at','expires_at'],'DELETE'=>[]],
        ],
        'oidc_link_proof'=>[
            'users'=>['SELECT'=>['id','password_hash','state','email_verified_at']],
            'sessions'=>['SELECT'=>['user_id','token_digest','revoked_at','expires_at','created_at']],
            'admin_principals'=>['SELECT'=>['user_id']],
        ],
        'oidc_accounts'=>[
            'users'=>['SELECT'=>['id','email_key','state','email_verified_at'],'INSERT'=>['id','email_key','email_verified_at','locale','created_at']],
            'sessions'=>['SELECT'=>['user_id','token_digest','revoked_at','expires_at','created_at'],'INSERT'=>['token_digest','user_id','created_at','expires_at'],'UPDATE'=>['revoked_at']],
            'admin_principals'=>['SELECT'=>['user_id']],
            'identities'=>['SELECT'=>['user_id','issuer','subject'],'INSERT'=>['user_id','issuer','subject','created_at']],
            'workspaces'=>['INSERT'=>['id','created_at']],
            'memberships'=>['INSERT'=>['workspace_id','user_id','role','created_at']],
            'profiles'=>['SELECT'=>['user_id','slug'],'INSERT'=>['user_id','workspace_id','slug','created_at']],
        ],
        'guest_session'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at','id','token_digest'],'UPDATE'=>['redeemed_at','session_digest','session_expires_at','revoked_at']],
        ],
        'guest_reader'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','schema_version','payload_json','payload_hash']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at']],
        ],
        'guest_rsvp'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at','locale']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at','invitation_id']],
            'organizer_invitations'=>['SELECT'=>['workspace_id','event_id','id','capacity','confirmed','status','version'],'UPDATE'=>['status','confirmed','version']],
            'organizer_outbox'=>['INSERT'=>['dedupe_key','workspace_id','event_id','occurrence_id','recipient_id','kind','locale','state','available_at','created_at']],
        ],
        'guest_inbox'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at','locale']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at','id']],
            'organizer_settings'=>['SELECT'=>['workspace_id','event_id','share_wishes']],
            'organizer_inbox'=>['SELECT'=>['workspace_id','event_id','id','kind','body','moderation','archived','created_at'],'INSERT'=>['workspace_id','event_id','id','kind','body','moderation','is_read','archived','created_at','version']],
            'guest_inbox_receipts'=>['SELECT'=>['workspace_id','event_id','grant_id','request_id','payload_hash'],'INSERT'=>['workspace_id','event_id','grant_id','request_id','message_id','payload_hash']],
            'organizer_outbox'=>['INSERT'=>['dedupe_key','workspace_id','event_id','occurrence_id','recipient_id','kind','locale','state','available_at','created_at']],
        ],
        'guest_details'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
            'event_guest_grants'=>['SELECT'=>['workspace_id','event_id','scope','policy_version','expires_at','session_expires_at','session_digest','redeemed_at','revoked_at']],
            'organizer_schedule'=>['SELECT'=>['workspace_id','event_id','id','title','starts_at','ends_at','visibility']],
            'organizer_wishlist'=>['SELECT'=>['workspace_id','event_id','id','title','description','quantity','priority','status','visibility','link']],
        ],
        'organizer_read_0'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','title']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'organizer_settings'=>['SELECT'=>['workspace_id','event_id','guest_target','share_wishes','version']],
            'organizer_invitations'=>['SELECT'=>['workspace_id','event_id','id','capacity','confirmed','status','version']],
            'organizer_schedule'=>['SELECT'=>['workspace_id','event_id','id','title','starts_at','ends_at','visibility','version']],
            'organizer_wishlist'=>['SELECT'=>['workspace_id','event_id','id','title','description','quantity','priority','status','visibility','link','version']],
            'organizer_inbox'=>['SELECT'=>['workspace_id','event_id','id','kind','body','moderation','is_read','archived','created_at','version']],
        ],
        'organizer_content_0'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'organizer_settings'=>['SELECT'=>['workspace_id','event_id','version'],'INSERT'=>['workspace_id','event_id','guest_target','share_wishes','version'],'UPDATE'=>['guest_target','share_wishes','version']],
            'organizer_invitations'=>['SELECT'=>['workspace_id','event_id','id','version','capacity','confirmed','status'],'INSERT'=>['workspace_id','event_id','id','capacity','version'],'UPDATE'=>['capacity','version'],'DELETE'=>[]],
            'organizer_schedule'=>['SELECT'=>['workspace_id','event_id','id','version'],'INSERT'=>['workspace_id','event_id','id','title','starts_at','ends_at','visibility','version'],'UPDATE'=>['title','starts_at','ends_at','visibility','version'],'DELETE'=>[]],
            'organizer_wishlist'=>['SELECT'=>['workspace_id','event_id','id','version'],'INSERT'=>['workspace_id','event_id','id','title','description','quantity','priority','status','visibility','link','version'],'UPDATE'=>['title','description','quantity','priority','status','visibility','link','version'],'DELETE'=>[]],
            'organizer_inbox'=>['SELECT'=>['workspace_id','event_id','id','version'],'UPDATE'=>['moderation','is_read','archived','version']],
        ],
        'organizer_rsvp'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','state','email_verified_at','locale']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'organizer_invitations'=>['SELECT'=>['workspace_id','event_id','id','capacity','confirmed','status','version'],'UPDATE'=>['confirmed','status','version']],
            'organizer_outbox'=>['INSERT'=>['dedupe_key','workspace_id','event_id','occurrence_id','recipient_id','kind','locale','state','available_at','created_at']],
        ],
        'owner_events'=>[
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','slug','title','visibility','policy_version','created_at','index_opt_in'],'INSERT'=>['id','workspace_id','owner_user_id','slug','title','lifecycle','visibility','index_opt_in','policy_version','created_at'],'UPDATE'=>['slug','title','lifecycle','policy_version']],
            'users'=>['SELECT'=>['id','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'sessions'=>['SELECT'=>['token_digest','user_id','revoked_at','expires_at']],
            'workspaces'=>['SELECT'=>['id']],
        ],
        'remember_delivery'=>[
            'organizer_remember_delivery'=>['SELECT'=>['occurrence_id','dedupe_key','merchant','environment','locale','state','attempts','lease_generation','available_at','lease_until','created_at'],'INSERT'=>['occurrence_id','dedupe_key','merchant','environment','locale','state','available_at','created_at'],'UPDATE'=>['state','attempts','lease_generation','available_at','lease_until']],
            'organizer_remember_occurrences'=>['SELECT'=>['workspace_id','event_id','rule_id','ordinal','occurrence_id','rule_version','recipient_id','consent_version','planned_at','anchor_at','created_at']],
            'organizer_remember_rule_revisions'=>['SELECT'=>['workspace_id','event_id','rule_id','version','rule_json','created_at']],
            'organizer_mail_suppression'=>['SELECT'=>['email_digest','reason','blocked','version','changed_at']],
            'organizer_remember_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','version','enabled','enabled_at','email_digest','verified_at']],
            'organizer_schedule'=>['SELECT'=>['workspace_id','event_id','id','starts_at','remember_changed_at']],
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','lifecycle','visibility','index_opt_in','policy_version']],
            'users'=>['SELECT'=>['id','email_key','locale','state','email_verified_at']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id','published_at']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','granted_at','expires_at','revoked_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
        ],
        'remember_scan'=>[
            'organizer_remember_scan'=>['SELECT'=>['merchant','environment','last_workspace_id','last_event_id','version'],'INSERT'=>['merchant','environment','last_workspace_id','last_event_id','version','updated_at'],'UPDATE'=>['last_workspace_id','last_event_id','version','updated_at']],
            'organizer_remember_consent'=>['SELECT'=>['workspace_id','event_id','enabled']],
            'events'=>['SELECT'=>['workspace_id','id','lifecycle']],
            'organizer_remember_occurrences'=>['SELECT'=>['workspace_id','event_id','occurrence_id']],
            'organizer_remember_delivery'=>['SELECT'=>['occurrence_id','merchant','environment','state']],
        ],
        'remember_materialize'=>[
            'events'=>['SELECT'=>['id','workspace_id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','email_key','email_verified_at','state']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'organizer_remember_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','enabled_at','version']],
            'organizer_remember_rule_revisions'=>['SELECT'=>['workspace_id','event_id','rule_id','version','rule_json','created_at']],
            'organizer_remember_occurrences'=>['SELECT'=>['workspace_id','event_id','rule_id','ordinal','occurrence_id','rule_version','recipient_id','consent_version','planned_at','anchor_at','created_at'],'INSERT'=>['workspace_id','event_id','rule_id','ordinal','occurrence_id','rule_version','recipient_id','consent_version','planned_at','anchor_at','created_at']],
            'organizer_schedule'=>['SELECT'=>['workspace_id','event_id','id','starts_at']],
        ],
        'mp_webhook'=>[
            'billing_provider_inbox'=>['SELECT'=>['merchant','environment','receipt_key','payment_id'],'INSERT'=>['merchant','environment','receipt_key','payment_id','received_at','available_at']],
        ],
        'mp_reconcile'=>[
            'billing_provider_inbox'=>['SELECT'=>['merchant','environment','receipt_key','payment_id','state','attempts','available_at','lease_until','outcome'],'UPDATE'=>['state','attempts','available_at','lease_until','outcome']],
            'events'=>['SELECT'=>['workspace_id','id','lifecycle','index_opt_in','policy_version'],'UPDATE'=>['lifecycle','index_opt_in','policy_version']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','currency','state','price_version_id','coupon_id','total_minor','quote_json','quote_hash','created_at','quote_expires_at'],'UPDATE'=>['state']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','payment_id','observed_at','observed_status','refunded_minor'],'INSERT'=>['order_id','merchant','environment','payment_id','observed_at','observed_status','refunded_minor'],'UPDATE'=>['observed_at','observed_status','refunded_minor']],
            'billing_payment_ledger'=>['SELECT'=>['order_id','observation_hash','payment_id','observed_at','decision'],'INSERT'=>['order_id','observation_hash','payment_id','observed_at','observed_status','total_minor','refunded_minor','decision','received_at']],
            'billing_entitlements'=>['SELECT'=>['order_id','workspace_id','event_id','granted_at','expires_at','revoked_at'],'INSERT'=>['order_id','workspace_id','event_id','granted_at','expires_at','revoked_at'],'UPDATE'=>['revoked_at']],
        ],
        'public'=>[
            'profiles'=>['SELECT'=>['user_id','workspace_id','slug']],
            'users'=>['SELECT'=>['id','state','email_verified_at','locale']],
            'events'=>['SELECT'=>['workspace_id','id','owner_user_id','slug','lifecycle','visibility','index_opt_in','policy_version']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'event_publications'=>['SELECT'=>['workspace_id','event_id','revision_id']],
            'event_revisions'=>['SELECT'=>['workspace_id','event_id','id','schema_version','payload_json','payload_hash']],
            'billing_entitlements'=>['SELECT'=>['workspace_id','event_id','order_id','expires_at','revoked_at','granted_at']],
            'billing_orders'=>['SELECT'=>['id','workspace_id','event_id','merchant','environment','state','total_minor','owner_user_id']],
            'billing_payment_bindings'=>['SELECT'=>['order_id','merchant','environment','observed_status','refunded_minor']],
            'billing_free_grants'=>['SELECT'=>['order_id','workspace_id','event_id','owner_user_id']],
        ],
        'signup'=>[
            'users'=>['INSERT'=>['id','email_key','password_hash','locale','created_at']],
            'workspaces'=>['INSERT'=>['id','created_at']],
            'memberships'=>['INSERT'=>['workspace_id','user_id','role','state','created_at']],
            'profiles'=>['INSERT'=>['user_id','workspace_id','slug','created_at']],
        ],
        'verify'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at'],'UPDATE'=>['email_verified_at']],
            'identity_tokens'=>['SELECT'=>['token_digest','user_id','purpose','consumed_at','revoked_at','expires_at'],'INSERT'=>['token_digest','user_id','purpose','created_at','expires_at'],'UPDATE'=>['consumed_at','revoked_at']],
        ],
        'reset'=>[
            'users'=>['SELECT'=>['id','state','email_verified_at','password_hash'],'UPDATE'=>['password_hash']],
            'identity_tokens'=>['SELECT'=>['token_digest','user_id','purpose','consumed_at','revoked_at','expires_at'],'INSERT'=>['token_digest','user_id','purpose','created_at','expires_at'],'UPDATE'=>['consumed_at','revoked_at']],
            'sessions'=>['SELECT'=>['user_id','revoked_at'],'UPDATE'=>['revoked_at']],
        ],
        'organizer_mail'=>[
            'organizer_outbox'=>['SELECT'=>['dedupe_key','workspace_id','event_id','occurrence_id','recipient_id','kind','locale','state','attempts','lease_generation','lease_until','available_at','created_at'],'UPDATE'=>['state','attempts','lease_generation','lease_until','available_at']],
            'events'=>['SELECT'=>['id','workspace_id','owner_user_id','lifecycle']],
            'users'=>['SELECT'=>['id','email_key','email_verified_at','state']],
            'memberships'=>['SELECT'=>['workspace_id','user_id','role','state']],
            'organizer_notification_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','enabled_at','version']],
            'organizer_mail_suppression'=>['SELECT'=>['email_digest','reason','blocked','version','changed_at']],
        ],
    ];


    /** Stable feature-mask names; optional drafts never grant unrelated columns. */
    public static function organizerReadRole(bool $notifications,bool $moneyGoals,bool $eventTiming,bool $rememberRules,bool $rememberConsent,bool $rememberHistory,bool $mailSuppression):string
    {return 'organizer_read_'.self::featureMask([$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent,$rememberHistory,$mailSuppression]);}
    public static function organizerContentRole(bool $notifications,bool $moneyGoals,bool $eventTiming,bool $rememberRules,bool $rememberConsent):string
    {return 'organizer_content_'.self::featureMask([$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent]);}
    private static function featureMask(array $flags):int
    {$mask=0;foreach($flags as $i=>$flag)if($flag)$mask|=1<<$i;return $mask;}

    private static function organizerRole(string $service):?array
    {
        if(!preg_match('/\\Aorganizer_(read|content)_(0|[1-9][0-9]{0,2})\\z/D',$service,$m))return null;
        $mask=(int)$m[2];$read=$m[1]==='read';
        if($mask>($read?127:31))return null;
        $expected=self::COLUMN_ROLES['organizer_'.$m[1].'_0'];
        $features=$read?[
            1=>[
            'users'=>['SELECT'=>['email_key']],
            'organizer_notification_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','version']],
            ],
            2=>[
            'organizer_money_goal_revisions'=>['SELECT'=>['workspace_id','event_id','version','currency','fund_target','fund_declared','card_unit','card_quantity','card_declared','card_basis']],
            ],
            4=>[
            'organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','ends_at','time_zone']],
            ],
            8=>[
            'organizer_remember_rule_revisions'=>['SELECT'=>['workspace_id','event_id','rule_id','version','rule_json']],
            ],
            16=>[
            'users'=>['SELECT'=>['email_key']],
            'organizer_remember_consent'=>['SELECT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','version']],
            ],
            32=>[
            'organizer_remember_occurrences'=>['SELECT'=>['workspace_id','event_id','recipient_id','occurrence_id','rule_id','ordinal','rule_version','planned_at']],
            'organizer_remember_rule_revisions'=>['SELECT'=>['workspace_id','event_id','rule_id','version','rule_json']],
            'organizer_remember_delivery'=>['SELECT'=>['occurrence_id','state','attempts']],
            ],
            64=>[
            'users'=>['SELECT'=>['email_key']],
            'organizer_mail_suppression'=>['SELECT'=>['email_digest','blocked']],
            ],
        ]:[
            1=>[
            'users'=>['SELECT'=>['email_key']],
            'organizer_notification_consent'=>['SELECT'=>['workspace_id','event_id','version'],'INSERT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','enabled_at','version'],'UPDATE'=>['recipient_id','email_digest','verified_at','enabled','enabled_at','version']],
            ],
            2=>[
            'organizer_money_goal_revisions'=>['SELECT'=>['workspace_id','event_id','version','currency'],'INSERT'=>['workspace_id','event_id','version','actor_id','currency','fund_target','fund_declared','card_unit','card_quantity','card_declared','card_basis','created_at']],
            ],
            4=>[
            'organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version'],'INSERT'=>['workspace_id','event_id','version','actor_id','starts_at','ends_at','time_zone','created_at']],
            ],
            8=>[
            'organizer_remember_rule_revisions'=>['SELECT'=>['workspace_id','event_id','rule_id','version','rule_json'],'INSERT'=>['workspace_id','event_id','rule_id','version','actor_id','rule_json','created_at']],
            'organizer_schedule'=>['SELECT'=>['starts_at']],
            ],
            16=>[
            'users'=>['SELECT'=>['email_key']],
            'organizer_remember_consent'=>['SELECT'=>['workspace_id','event_id','version'],'INSERT'=>['workspace_id','event_id','recipient_id','email_digest','verified_at','enabled','enabled_at','version'],'UPDATE'=>['recipient_id','email_digest','verified_at','enabled','enabled_at','version']],
            ],
        ];
        foreach($features as $bit=>$tables)if(($mask&$bit)!==0)foreach($tables as $table=>$privileges)foreach($privileges as $privilege=>$columns)
            $expected[$table][$privilege]=array_values(array_unique([...( $expected[$table][$privilege]??[]),...$columns]));
        // A relative Remember rule can inspect a main-date anchor only when both features are enabled.
        if(!$read&&($mask&12)===12)$expected['organizer_event_timing_revisions']['SELECT'][]='starts_at';
        if(!$read&&($mask&12)===12)$expected['organizer_event_timing_revisions']['SELECT'][]='time_zone';
        return $expected;
    }

    public static function publicationReaderGrants(string $database,string $account,mixed $role,#[\SensitiveParameter] array $grants):void
    {
        self::columnGrants('public',$database,$account,$role,$grants);
    }

    /** Strict parser for MariaDB's column-list syntax; unknown representations fail closed. */
    public static function columnGrants(string $service,string $database,string $account,mixed $role,#[\SensitiveParameter] array $grants):void
    {
        $link=['organizer_mail_unsubscribe_tokens'=>['SELECT'=>['token_digest','email_digest','issued_at','expires_at'],'INSERT'=>['token_digest','email_digest','issued_at','expires_at']]];
        $timing=['organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','time_zone','created_at']]];
        $expected=match($service){
            'organizer_mail_links'=>self::COLUMN_ROLES['organizer_mail']+$link,
            'remember_materialize_timing'=>self::COLUMN_ROLES['remember_materialize']+['organizer_event_timing_revisions'=>['SELECT'=>['workspace_id','event_id','version','starts_at','time_zone']]],
            'remember_delivery_timing'=>self::COLUMN_ROLES['remember_delivery']+$timing,
            'remember_delivery_links'=>self::COLUMN_ROLES['remember_delivery']+$link,
            'remember_delivery_timing_links'=>self::COLUMN_ROLES['remember_delivery']+$timing+$link,
            default=>self::COLUMN_ROLES[$service]??self::organizerRole($service),
        };
        if($expected===null||!preg_match('/\A[A-Za-z0-9_]{1,64}\z/D',$database)||!preg_match('/\A([A-Za-z0-9_]{1,80})@(localhost|127\.0\.0\.1)\z/D',$account,$m)||$role!==null||!array_is_list($grants)||count($grants)!==count($expected)+1)throw new \RuntimeException('Column grant contract differs');
        $suffix=' TO '.chr(96).$m[1].chr(96).'@'.chr(96).$m[2].chr(96);
        $base='GRANT USAGE ON *.*'.$suffix;$usage=false;$actual=[];
        foreach($grants as $grant){
            if(!is_string($grant)||strlen($grant)>4096||preg_match('/[\x00-\x1f\x7f]/',$grant))throw new \RuntimeException('Unexpected grant metadata');
            if($grant===$base||preg_match('/\A'.preg_quote($base,'/')." IDENTIFIED BY PASSWORD '\\*[0-9A-F]{40}'\z/D",$grant)){
                if($usage)throw new \RuntimeException('Duplicate usage');$usage=true;continue;
            }
            if(!str_ends_with($grant,$suffix))throw new \RuntimeException('Unexpected principal');
            $body=substr($grant,0,-strlen($suffix));
            if(!preg_match('/\AGRANT (.+) ON '.preg_quote(chr(96).$database.chr(96).'.','/').'\x60([a-z_]+)\x60\z/D',$body,$p)||!isset($expected[$p[2]])||isset($actual[$p[2]]))throw new \RuntimeException('Unexpected grant scope');
            $privileges=[];
            // DELETE is table-level only, represented by an empty list and accepted only
            // on the exact allowlisted tables for each service. Column lists still reject unknown operations.
            $parts=preg_split('/, (?=(?:SELECT|INSERT|UPDATE) \(|DELETE(?:, |\z))/D',$p[1]);
            foreach($parts as $part){
                if($part==='DELETE'){
                    if(isset($privileges['DELETE']))throw new \RuntimeException('Duplicate delete privilege');
                    $privileges['DELETE']=[];continue;
                }
                if(!preg_match('/\A(SELECT|INSERT|UPDATE) \(([^()]+)\)\z/D',$part,$v)||isset($privileges[$v[1]]))throw new \RuntimeException('Unexpected column privilege');
                $cols=[];
                foreach(explode(', ',$v[2]) as $column){
                    if(!preg_match('/\A(?:\x60([a-z_]+)\x60|([a-z_]+))\z/D',$column,$c))throw new \RuntimeException('Unexpected column name');
                    $cols[]=$c[1]!==''?$c[1]:$c[2];
                }
                sort($cols,SORT_STRING);$privileges[$v[1]]=$cols;
            }
            ksort($privileges,SORT_STRING);$actual[$p[2]]=$privileges;
        }
        foreach($expected as &$privileges){foreach($privileges as &$cols)sort($cols,SORT_STRING);unset($cols);ksort($privileges,SORT_STRING);}unset($privileges);
        ksort($expected,SORT_STRING);ksort($actual,SORT_STRING);
        if(!$usage||$actual!==$expected)throw new \RuntimeException('Column grants differ');
    }
}
