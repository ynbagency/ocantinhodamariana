---
name: permission-builder
description: Use when creating permissions, permission packages, role assignments, or authorization infrastructure for a module. Guides the full permission lifecycle from constants to role assignment.
---

# Permission Builder

## Overview

Guide creation of complete permission systems for GEOP modules. Follows the pattern established by ClRh (227 permissions, 11 packages). Covers the full lifecycle: constants class, permission seeder, package seeder, role assignment seeder, and migration wrappers.

## Checklist

### Step 0: Verify Module Registration in `core_modules`

**BEFORE creating any permissions**, verify that the module's slugs exist in the `core_modules` table. If they don't, create a seeder to register them.

File: `modules/[Module]/Database/Seeders/[Module]ModulesSeeder.php`

```php
// Each route group / Blade @hasModulePermission() needs a matching core_modules record
$modules = [
    ['core_modules_name' => '[Module] - Feature Name', 'core_modules_slug' => 'my-module-feature', 'core_modules_type' => 'module'],
    ['core_modules_name' => '[Module] - Sub Feature', 'core_modules_slug' => 'my-module-sub-feature', 'core_modules_type' => 'menu'],
];

foreach ($modules as $module) {
    DB::table('core_modules')->updateOrInsert(
        ['core_modules_slug' => $module['core_modules_slug']],
        array_merge($module, [
            'core_modules_active' => '1',
            'core_modules_created_at' => now(),
        ])
    );
}
```

**Then assign modules to admin roles** in `core_role_has_company_and_departments`:

```php
// Role 1 (master) and Role 2 (admin) MUST have access — use id_core_company=0 for ALL companies
$adminRoles = [1, 2];
foreach ($adminRoles as $roleId) {
    foreach ($moduleIds as $moduleId) {
        DB::table('core_role_has_company_and_departments')->updateOrInsert(
            ['id_core_role' => $roleId, 'id_core_modules' => $moduleId, 'id_core_company' => 0, 'id_core_company_department' => 0, 'id_core_company_department_location' => 0],
            ['core_role_has_company_and_departments_created_at' => now()]
        );
    }
}
```

**Migration wrapper**: `YYYY_MM_DD_050000_seed_[module]_modules.php` (runs BEFORE permission seeders)

Missing this step causes 403 errors for ALL users including master (role 1). This is non-negotiable.

**Menu Integration (Rule 15):** Ensure permission slugs registered here match the `'permission'` keys in `modules/[Module]/Config/menu.php`. Every menu item must reference a valid `core_modules_slug` — otherwise the menu item shows but the page returns 403.

### Step 1: Create Permission Constants Class

File: `modules/[Module]/Constants/[Module]PermissionConstants.php`

```php
<?php

namespace Modules\[Module]\Constants;

class [Module]PermissionConstants
{
    // 9 standard CRUD actions
    public const ACTION_VIEW = 'view';
    public const ACTION_VIEW_ANY = 'view_any';
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_RESTORE = 'restore';
    public const ACTION_FORCE_DELETE = 'force_delete';
    public const ACTION_EXPORT = 'export';
    public const ACTION_IMPORT = 'import';

    // Custom workflow actions (module-specific)
    // public const ACTION_APPROVE = 'approve';
    // public const ACTION_REJECT = 'reject';

    // Entity list (each generates 9 CRUD permissions)
    private const ENTITIES = [
        'entity_name' => 'Nome da Entidade',
    ];

    public static function all(): array
    {
        $permissions = [];
        $actions = [
            self::ACTION_VIEW => 'Visualizar',
            self::ACTION_VIEW_ANY => 'Listar',
            self::ACTION_CREATE => 'Criar',
            self::ACTION_UPDATE => 'Editar',
            self::ACTION_DELETE => 'Eliminar',
            self::ACTION_RESTORE => 'Restaurar',
            self::ACTION_FORCE_DELETE => 'Eliminar Permanente',
            self::ACTION_EXPORT => 'Exportar',
            self::ACTION_IMPORT => 'Importar',
        ];

        foreach (self::ENTITIES as $entity => $label) {
            foreach ($actions as $action => $actionLabel) {
                $permissions[] = [
                    'name' => '[module].' . $entity . '.' . $action,
                    'display_name' => $actionLabel . ' ' . $label,
                ];
            }
        }

        return $permissions;
    }
}
```

**Naming pattern:** `[module].[entity].[action]` (e.g., `rh.vacation_request.view`)

### Step 2: Create Permission Seeder

File: `modules/[Module]/Database/Seeders/[Module]PermissionsSeeder.php`

Uses SafeSeederTrait + `upsertBatchSafe()` to seed `core_permissions` table.
Always set `core_permissions_active` to `'1'`.
Unique key: `core_permissions_name`.

### Step 3: Create Permission Packages Seeder

File: `modules/[Module]/Database/Seeders/[Module]PermissionPackagesSeeder.php`

Group permissions into functional packages:

```php
$packages = [
    ['name' => '[Module] Completo', 'pattern' => '[module].%', 'desc' => 'Acesso completo'],
    ['name' => '[Module] Visualização', 'pattern' => '[module].%.view', 'desc' => 'Apenas visualização'],
    // Functional groups
    ['name' => '[Module] Entidade', 'pattern' => '[module].entity_name.%', 'desc' => 'Gestão de entidade'],
];
```

Seed into `core_permission_package` table.
Link permissions to packages via `core_permission_package_has_permissions` table.

### Step 4: Create Role Assignment Seeder

File: `modules/[Module]/Database/Seeders/[Module]RolePermissionsSeeder.php`

Assign permission packages to roles:

| Role | Typical Package |
|------|-----------------|
| Admin (Role 1) | `[Module] Completo` (full access) |
| Manager (Role 4) | `[Module] Completo` (full access) |
| User (Role 5) | `[Module] Visualização` (view-only) |

### Step 5: Create Migration Wrappers

Create one migration per seeder for automatic deployment:

```
YYYY_MM_DD_100000_seed_[module]_permissions.php       → calls PermissionsSeeder
YYYY_MM_DD_200000_seed_[module]_permission_packages.php → calls PackagesSeeder
YYYY_MM_DD_300000_seed_[module]_role_permissions.php    → calls RolePermissionsSeeder
```

### Step 6: Enable Granular Permission Checking

In the module's base policy, set:
```php
protected bool $checkGranularPermissions = true;
```

This activates enforcement of the permissions seeded in Steps 2-4.

## Permission Count Formula

`(number of entities) x 9 standard actions + custom workflow actions = total permissions`

Example: 23 entities x 9 = 207 + 20 custom = 227 total (ClRh)

## Quick Reference

| Component | Table | Unique Key |
|-----------|-------|------------|
| Permissions | `core_permissions` | `core_permissions_name` |
| Packages | `core_permission_package` | `name` |
| Package→Permissions | `core_permission_package_has_permissions` | composite |
| Role→Permissions | `core_role_has_permissions` | composite |

## Reference Files

- Constants: `modules/ClRh/Constants/ClRhPermissionConstants.php`
- Permission Seeder: `modules/ClRh/Database/Seeders/ClRhPermissionsSeeder.php`
- Package Seeder: `modules/ClRh/Database/Seeders/ClRhPermissionPackagesSeeder.php`
- Role Seeder: `modules/ClRh/Database/Seeders/ClRhRolePermissionsSeeder.php`
