---
name: policy-generator
description: Use when creating authorization policies, base policy classes, or entity-level access control. Guides proper RBAC policy creation with granular permissions and multi-tenant company scoping.
---

# Policy Generator

## Overview

Guide creation of Laravel authorization policies following GEOP's Pure RBAC model. Every module needs a base policy (abstract) and entity policies that extend it.

## Authorization Architecture

```
User → Roles → Company Scoping → Granular Permissions → Allow/Deny
         ↓
  core_role_has_company_and_departments (authorization source)
  core_user_has_company_and_departments (HR/profile data ONLY)
```

## Checklist

### Step 1: Create Base Policy

File: `modules/[Module]/Policies/BaseCl[Module]Policy.php`

```php
<?php

namespace Modules\[Module]\Policies;

use App\Traits\HasPermissionChecks;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

abstract class BaseCl[Module]Policy
{
    use HandlesAuthorization, HasPermissionChecks;

    protected bool $checkGranularPermissions = true;

    abstract protected function getEntityPrefix(): string;
    abstract protected function getModelCompanyId(Model $model): ?int;
    abstract protected function getDeletedAtColumn(): string;
    abstract protected function getActiveColumn(): string;

    public function viewAny(User $user): bool
    {
        if (!$this->hasActiveRoles($user)) return false;
        if (!$this->hasAnyCompanyAssignment($user)) return false;
        return $this->hasEntityPermission($user, 'view_any');
    }

    public function view(User $user, Model $model): bool
    {
        if ($this->isDeleted($model)) return false;
        if (!$this->hasEntityPermission($user, 'view')) return false;
        return $this->hasCompanyAccessForModel($user, $model);
    }

    public function create(User $user): bool
    {
        if (!$this->hasAnyCompanyAssignment($user)) return false;
        return $this->hasEntityPermission($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        if ($this->isDeleted($model)) return false;
        if (!$this->hasEntityPermission($user, 'update')) return false;
        return $this->hasCompanyAccessForModel($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        if ($this->isDeleted($model)) return false;
        if (!$this->hasEntityPermission($user, 'delete')) return false;
        return $this->hasCompanyAccessForModel($user, $model);
    }

    protected function isDeleted(Model $model): bool
    {
        $col = $this->getDeletedAtColumn();
        return $col && $model->{$col} !== null;
    }

    protected function hasCompanyAccessForModel(User $user, Model $model): bool
    {
        $companyId = $this->getModelCompanyId($model);
        if ($companyId === null || $companyId === 0) return true;
        if ($this->hasAllCompaniesAccess($user)) return true;
        return $this->hasCompanyAccess($user, $companyId);
    }

    protected function hasEntityPermission(User $user, string $action): bool
    {
        if (!$this->checkGranularPermissions) return true;
        $permission = $this->getEntityPrefix() . '.' . $action;
        return $this->getPermissionChecker()->canPerformAction($user, $permission);
    }
}
```

### Step 2: Create Entity Policies

File: `modules/[Module]/Policies/[Entity]Policy.php`

```php
<?php

namespace Modules\[Module]\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\[Module]\Models\[Entity];

class [Entity]Policy extends BaseCl[Module]Policy
{
    protected function getEntityPrefix(): string
    {
        return '[module].[entity_snake]';
    }

    protected function getModelCompanyId(Model $model): ?int
    {
        return $model->id_core_company;
    }

    protected function getDeletedAtColumn(): string
    {
        return '[module]_[entity_snake]_deleted_at';
    }

    protected function getActiveColumn(): string
    {
        return '[module]_[entity_snake]_active';
    }
}
```

### Step 3: Register Policies

In the module's service provider:

```php
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::policy([Entity]::class, [Entity]Policy::class);
}
```

### Step 4: Use in Controllers

```php
$this->authorize('viewAny', [Entity]::class);     // list
$this->authorize('view', $entity);                  // show
$this->authorize('create', [Entity]::class);        // store
$this->authorize('update', $entity);                // update
$this->authorize('delete', $entity);                // destroy
```

## Authorization Check Order

1. **Active roles** - User must have at least one active role
2. **Company assignment** - User's roles must have company scoping
3. **Granular permission** - `[module].[entity].[action]` permission check (if `$checkGranularPermissions = true`)
4. **Company access** - User's role must have access to the model's company (ID=0 = all companies)

## Quick Reference

| Flag | Value | Behavior |
|------|-------|----------|
| `$checkGranularPermissions = true` | Enforced | Checks role + company + specific permission |
| `$checkGranularPermissions = false` | Role-only | Checks role + company, skips granular permissions |

## Common Mistakes

| Mistake | Fix |
|---------|-----|
| Not checking `isDeleted()` before operations | Always check deleted_at on existing models |
| Using `core_user_has_company_and_departments` for auth | Use `core_role_has_company_and_departments` (Pure RBAC) |
| Forgetting to register policy in service provider | Add `Gate::policy()` in module's `boot()` |
| Inline FQCN in policy files | Always use `use` statements at file top |

## Reference Files

- Base Policy: `modules/ClRh/Policies/BaseClRhPolicy.php`
- Entity Policy example: `modules/ClRh/Policies/` (any entity policy)
- Auth Service: `app/Services/AuthorizationService.php`
- Permission Checks Trait: `app/Traits/HasPermissionChecks.php`
