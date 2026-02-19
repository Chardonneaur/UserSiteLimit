# UserSiteLimit

Allows superadmins to set a maximum number of websites each non-superadmin user can be assigned to.

> **Warning**
>
> This plugin is experimental and was coded using [Claude Code](https://claude.ai).
> It is provided without any warranty regarding quality, stability, or performance.
> This is a community project and is not officially supported by Matomo.

## Description

UserSiteLimit addresses the need described in [matomo-org/matomo#22084](https://github.com/matomo-org/matomo/issues/22084) — shared Matomo instances where server costs are distributed per website per user.

It allows superadmins to:
- Set a **global default** maximum number of websites per user (0 = unlimited)
- Override the limit **per individual user** (−1 = use global default)
- View each user's **current site count** alongside their configured limit

Limits are enforced at the API level: any call to `UsersManager.setUserAccess` that would push a user over their limit is blocked with a clear error message.

## Requirements

- Matomo >= 5.0.0
- PHP >= 8.1

## Installation

### Manual Installation
1. Download the latest release from GitHub
2. Extract to your `matomo/plugins/` directory as `UserSiteLimit`
3. Activate the plugin in **Administration → Plugins**

## Configuration

1. Go to **Administration → General Settings → UserSiteLimit**
2. Set the **Default site limit per user** (0 = unlimited)
3. Go to **Administration → System → User Site Limits** to set per-user overrides

### Limit values
| Value | Meaning |
|---|---|
| `-1` | Use the global default |
| `0` | Unlimited |
| `N` | Hard cap at N websites |

## License

GPL v3+. See [LICENSE](LICENSE) for details.
