<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdminTheme;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Axn\UserNotifications\Models\UserNotificationPreference;
use Axn\UsersAccess\Models\Collections\PermissionsCollection;
use Axn\UsersAccess\Models\Collections\RolesCollection;
use Axn\UsersAccess\Models\Permission;
use Axn\UsersAccess\Models\Role;
use Axn\UsersAccess\Models\User as BaseModel;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property string $username
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $firstname
 * @property string|null $lastname
 * @property string|null $avatar
 * @property string|null $gravatar
 * @property string|null $admin_theme
 * @property bool $must_change_password
 * @property bool $is_super_admin
 * @property string|null $remember_token
 * @property bool $two_factor_mail_enabled
 * @property string|null $two_factor_mail_code
 * @property Carbon|null $two_factor_mail_expires_at
 * @property string|null $two_factor_totp_secret
 * @property array<array-key, mixed>|null $two_factor_totp_recovery_codes
 * @property Carbon|null $two_factor_totp_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, AuthenticationLog> $authentications
 * @property-read int|null $authentications_count
 * @property-read string $avatar_url
 * @property-read AuthenticationLog|null $latestAuthentication
 * @property-read string $name
 * @property-read Collection<int, UserNotificationPreference> $notificationPreferences
 * @property-read int|null $notification_preferences_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read PermissionsCollection<int, Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read RolesCollection<int, Role> $roles
 * @property-read int|null $roles_count
 * @property-read PermissionsCollection<int, Permission> $teams
 * @property-read int|null $teams_count
 * @property-read PersonalAccessToken|null $token
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User notSuperAdmin()
 * @method static Builder<static>|User onlyTrashed()
 * @method static Builder<static>|User ordered()
 * @method static Builder<static>|User permission($permissions, bool $without = false)
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User role($roles, ?string $guard = null, bool $without = false)
 * @method static Builder<static>|User superAdmin()
 * @method static Builder<static>|User team($teams, bool $without = false)
 * @method static Builder<static>|User whereAdminTheme($value)
 * @method static Builder<static>|User whereAvatar($value)
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereDeletedAt($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereEmailVerifiedAt($value)
 * @method static Builder<static>|User whereFirstname($value)
 * @method static Builder<static>|User whereGravatar($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereIsSuperAdmin($value)
 * @method static Builder<static>|User whereLastname($value)
 * @method static Builder<static>|User whereMustChangePassword($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User wherePrefersNotification(string $notification, ?string $variant = null, string $channel = 'database')
 * @method static Builder<static>|User whereRememberToken($value)
 * @method static Builder<static>|User whereTwoFactorMailCode($value)
 * @method static Builder<static>|User whereTwoFactorMailEnabled($value)
 * @method static Builder<static>|User whereTwoFactorMailExpiresAt($value)
 * @method static Builder<static>|User whereTwoFactorTotpConfirmedAt($value)
 * @method static Builder<static>|User whereTwoFactorTotpRecoveryCodes($value)
 * @method static Builder<static>|User whereTwoFactorTotpSecret($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 * @method static Builder<static>|User whereUsername($value)
 * @method static Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|User withoutPermission($permissions)
 * @method static Builder<static>|User withoutRole($roles, ?string $guard = null)
 * @method static Builder<static>|User withoutTeam($teams)
 * @method static Builder<static>|User withoutTrashed()
 * @method static Builder<static>|User withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperUser
 */
class User extends BaseModel
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * Thème d'interface du back-office (Horizon si aucun choix ou valeur inconnue).
     *
     * Pas de cast d'enum sur `admin_theme` : voir {@see AdminTheme}.
     * N'est pas nommée `adminTheme()` pour ne pas être prise par Eloquent
     * pour un accesseur de la colonne.
     */
    public function adminThemeEnum(): AdminTheme
    {
        return AdminTheme::forUser($this);
    }
}
