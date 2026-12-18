<?php

declare(strict_types=1);

namespace App\Shared\Application\Audit;

/**
 * Every audited action with the metadata keys it may carry (S01-B32). Keys
 * outside the list are rejected, so passwords, tokens, codes, e-mail
 * addresses or full IP addresses cannot end up in the audit log (S01-S10).
 */
enum AuditAction: string
{
    case TenantCreated = 'tenant.created';
    case LoginSucceeded = 'login.succeeded';
    case LoginFailed = 'login.failed';
    case Logout = 'logout';
    case SessionRevoked = 'session.revoked';
    case TenantSwitched = 'tenant.switched';
    case MfaEnabled = 'mfa.enabled';
    case MfaDisabled = 'mfa.disabled';
    case RecoveryCodesRegenerated = 'mfa.recovery_codes_regenerated';
    case PasswordReset = 'password.reset';
    case PasswordChanged = 'password.changed';
    case RoleCreated = 'role.created';
    case RoleChanged = 'role.changed';
    case RoleAssigned = 'role.assigned';
    case RoleRemoved = 'role.removed';
    case EntitlementChanged = 'entitlement.changed';
    case SecurityPolicyChanged = 'security_policy.changed';
    case BreakGlassStarted = 'break_glass.started';
    case BreakGlassEnded = 'break_glass.ended';
    case PlatformAccess = 'platform.access';
    case BrandingUpdated = 'branding.updated';
    case CompanyUpdated = 'company.updated';
    case LocationCreated = 'location.created';
    case LocationChanged = 'location.changed';
    case LocationDeleted = 'location.deleted';
    case DepartmentCreated = 'department.created';
    case DepartmentChanged = 'department.changed';
    case DepartmentMoved = 'department.moved';
    case DepartmentDeleted = 'department.deleted';
    case TeamCreated = 'team.created';
    case TeamChanged = 'team.changed';
    case TeamMembersChanged = 'team.members_changed';
    case TeamDeleted = 'team.deleted';
    case ProfileChanged = 'profile.changed';
    case InvitationCreated = 'invitation.created';
    case InvitationResent = 'invitation.resent';
    case InvitationRevoked = 'invitation.revoked';
    case InvitationAccepted = 'invitation.accepted';
    case InvitationCardsPrinted = 'invitation.cards_printed';
    case MembershipDeactivated = 'membership.deactivated';
    case MembershipReactivated = 'membership.reactivated';
    case StartPasswordIssued = 'start_password.issued';
    case CompanyDayAdded = 'company_day.added';
    case CompanyDayRemoved = 'company_day.removed';
    case SetupApplied = 'setup.applied';
    case ErasureExecuted = 'privacy.erasure_executed';
    case ExportRequested = 'privacy.export_requested';
    case ExportDownloaded = 'privacy.export_downloaded';

    /**
     * @return list<string>
     */
    public function allowedMetadata(): array
    {
        return match ($this) {
            self::TenantCreated => ['slug'],
            self::LoginSucceeded => ['ipPrefix', 'userAgentFamily', 'mfaPending'],
            self::LoginFailed => ['identifierHash', 'reason', 'ipPrefix'],
            self::SessionRevoked => ['count', 'scope'],
            self::TenantSwitched => ['fromTenantId'],
            self::RoleCreated => ['name', 'permissions'],
            self::RoleChanged => ['name', 'permissionsAdded', 'permissionsRemoved'],
            self::RoleAssigned, self::RoleRemoved => ['roleId', 'roleName', 'scopeType', 'scopeId'],
            self::EntitlementChanged => ['module', 'enabled'],
            self::SecurityPolicyChanged => ['sessionIdleMinutes', 'sessionAbsoluteMinutes', 'breachedPasswordCheck', 'mfaRequiredForAdmins'],
            self::BreakGlassStarted => ['grantId', 'reason', 'ticket', 'minutes'],
            self::BreakGlassEnded => ['grantId', 'endReason'],
            self::PlatformAccess => ['reason', 'tenantId'],
            self::BrandingUpdated => ['oldPreset', 'newPreset', 'oldAccentColour', 'newAccentColour', 'logoChanged'],
            self::CompanyUpdated, self::LocationChanged, self::DepartmentChanged, self::TeamChanged, self::ProfileChanged => ['changed'],
            self::LocationCreated => ['name', 'bundesland'],
            self::LocationDeleted, self::TeamCreated, self::TeamDeleted, self::DepartmentDeleted => ['name'],
            self::DepartmentCreated => ['name', 'parentId'],
            self::DepartmentMoved => ['fromParentId', 'toParentId'],
            self::TeamMembersChanged => ['added', 'removed'],
            self::InvitationCreated => ['channel', 'roleCount'],
            self::InvitationResent, self::InvitationRevoked, self::InvitationAccepted => ['channel'],
            self::InvitationCardsPrinted => ['count'],
            self::CompanyDayAdded, self::CompanyDayRemoved => ['day', 'name', 'locationId'],
            self::SetupApplied => ['locations', 'departments', 'modules', 'invitations'],
            self::ErasureExecuted => ['trigger', 'rows'],
            self::ExportRequested, self::ExportDownloaded => ['exportId'],
            default => [],
        };
    }
}
