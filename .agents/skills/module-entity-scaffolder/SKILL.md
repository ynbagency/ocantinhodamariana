---
name: module-entity-scaffolder
description: Use when creating a new entity in a module - the full CRUD lifecycle from migration through model, service, controller, policy, routes, and views. Orchestrates migration-builder, seeder-builder, permission-builder, and policy-generator skills.
---

# Module Entity Scaffolder

## Overview

Orchestrate the full CRUD entity creation lifecycle for a GEOP module. This is the master skill that coordinates the foundational skills (migration-builder, seeder-builder, permission-builder, policy-generator) into a complete implementation workflow.

## The Iron Law

```
NO ENTITY WITHOUT ALL LAYERS: Migration → Model → Service → Controller → Policy → Routes
```

Skipping layers creates technical debt. Every entity gets the full stack.

## Checklist

Complete each step in order. Mark each done before proceeding.

### Step 1: Migration

Invoke the `migration-builder` skill checklist:
- Table: `[module]_[entity]`
- PK: `id_[module]_[entity]`
- Standard columns: active, timestamps, soft delete, company FK
- FK types: `integer()` for core tables, `unsignedBigInteger()` for new tables
- Indexes and foreign keys via `addForeignKeySafe()`

Run: `php artisan migrate`

### Step 2: Model

Generate with: `php artisan code:models`

Then customize the generated model:
- Verify `$table`, `$primaryKey`, `$keyType` are correct
- Add relationships (`belongsTo`, `hasMany`, etc.)
- Set `$timestamps = false` (project uses custom timestamp columns)
- Add scope methods if needed (e.g., `scopeActive`, `scopeForCompany`)
- Ensure proper `use` statements (never inline FQCN)

### Step 3: Service Class

File: `app/Services/[Module]/[Entity]Service.php` or `modules/[Module]/Services/[Entity]Service.php`

```php
<?php

namespace App\Services\[Module];

use Modules\[Module]\Models\[Entity];
use Illuminate\Support\Collection;

class [Entity]Service
{
    public function getAll(int $companyId): Collection
    {
        return [Entity]::where('id_core_company', $companyId)
            ->whereNull('[module]_[entity]_deleted_at')
            ->where('[module]_[entity]_active', '1')
            ->orderBy('[module]_[entity]_updated_at', 'DESC')
            ->get();
    }

    public function create(array $data): [Entity]
    {
        return [Entity]::create($data);
    }

    public function update([Entity] $entity, array $data): [Entity]
    {
        $entity->update($data);
        return $entity->fresh();
    }

    public function delete([Entity] $entity): bool
    {
        $entity->[module]_[entity]_deleted_at = now();
        return $entity->save();
    }
}
```

**Key rules:**
- Services NEVER manage transactions (controllers do)
- Always apply multi-tenant scoping: `where('id_core_company', $companyId)`
- Always filter soft deletes: `whereNull('[module]_[entity]_deleted_at')`
- Always filter active: `where('[module]_[entity]_active', '1')`
- Always order by: `orderBy('[module]_[entity]_updated_at', 'DESC')`

### Step 4: FormRequest

File: `modules/[Module]/Http/Requests/[Entity]Request.php`

Server-side validation only. Never use Bootstrap's `needs-validation` class.

### Step 5: Controller

File: `modules/[Module]/Http/Controllers/[Entity]Controller.php`

```php
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

public function store([Entity]Request $request)
{
    DB::beginTransaction();
    try {
        $this->authorize('create', [Entity]::class);
        $entity = $this->service->create($request->validated());
        DB::commit();
        return redirect()->back()->with('success', 'Registo criado com sucesso.');
    } catch (Exception $e) {
        DB::rollBack();
        Log::error('[Entity] creation failed', ['error' => $e->getMessage()]);
        return redirect()->back()->with('error', 'Erro ao criar registo.');
    }
}
```

**Key rules:**
- Controllers own transaction boundaries (`DB::beginTransaction/commit/rollBack`)
- Always call `$this->authorize()` before operations
- Use Portuguese flash messages with proper accents
- Use `use` statements for DB, Log, etc.

### Step 6: Policy

Invoke the `policy-generator` skill checklist:
- Create entity policy extending the module's base policy
- Implement 4 abstract methods
- Register in service provider with `Gate::policy()`

### Step 7: Routes

Add to module's routes file:

```php
Route::middleware(['web', 'auth'])->prefix('[module]')->group(function () {
    Route::resource('[entity]', [Entity]Controller::class);
});
```

For API endpoints use `['api']` middleware with API key authentication.

### Step 8: Blade Views

Create using Phoenix v1.24.0 components ONLY:
- `index.blade.php` - List with DataTable
- `create.blade.php` - Form
- `edit.blade.php` - Form (reuse create partial)
- `show.blade.php` - Detail view

Protect with `@hasModulePermission('[module]-[entity]')` in layout.

### Step 8b: Left Menu Registration

Add the entity's menu item to `modules/[Module]/Config/menu.php`:

```php
// As a child of the module's children array:
[
    'label' => '[module]::page.title_entity',
    'icon' => 'icon-name',
    'route' => '[module-prefix].[entity].index',
    'route_pattern' => '[module-prefix].[entity].*',
    'permission' => '[module]-[entity]',  // ← MANDATORY (Rule 15)
],
```

**Rules:**
- Every menu item MUST have a `'permission'` key (string or array)
- Permission slugs must match `core_modules_slug` in `core_modules` table
- Parent items with children can use array permissions: `'permission' => ['perm-a', 'perm-b']`
- Register the slug in `core_modules` if it doesn't exist (see `permission-builder` Step 0)

### Step 9: Permissions

Invoke the `permission-builder` skill checklist:
- Create permission constants
- Create permission seeder
- Create permission packages
- Create migration wrappers

### Step 10: Verification

- [ ] Migration ran without errors
- [ ] Model generates correctly with relationships
- [ ] Service applies multi-tenant scoping on ALL queries
- [ ] Controller uses transaction boundaries
- [ ] Policy checks are enforced on all routes
- [ ] Views use Phoenix components
- [ ] Portuguese text has proper accents
- [ ] All `use` statements present (no inline FQCN)
- [ ] No `needs-validation` class on forms
- [ ] Auth facade used (`Auth::user()`, never `auth()->user()`) (Rule 9)
- [ ] FA icons NOT using `d-block` on `<span>` elements (Rule 9)
- [ ] File sizes within limits: Services 300, Controllers 250, JS 300, Blade 500, Models 400 lines (Rule 9)
- [ ] If entity uses file uploads: ClamAV columns (`scan_result`, `scanned_at`) + scanning logic (Rule 14)
- [ ] If entity needs background processing: Module schedule created in `modules/[Module]/Config/schedule.php` (Rule 10)
- [ ] If entity has JS files: stored in `modules/[Module]/Resources/js/`, published via ServiceProvider (Rule 12)
- [ ] Migrations placed inside `modules/[Module]/Database/Migrations/`, NOT in root `database/migrations/` (Golden Rule 9)
- [ ] Menu item added to `modules/[Module]/Config/menu.php` with `'permission'` key (Rule 15)
- [ ] Menu permission slug registered in `core_modules` table

## Quick Reference

| Layer | Location | Naming |
|-------|----------|--------|
| Migration | `modules/[Module]/Database/Migrations/` | `YYYY_MM_DD_create_[module]_[entity]_table.php` |
| Model | `modules/[Module]/Models/` | `[Entity].php` |
| Service | `app/Services/[Module]/` | `[Entity]Service.php` |
| Controller | `modules/[Module]/Http/Controllers/` | `[Entity]Controller.php` |
| FormRequest | `modules/[Module]/Http/Requests/` | `[Entity]Request.php` |
| Policy | `modules/[Module]/Policies/` | `[Entity]Policy.php` |
| Views | `modules/[Module]/Resources/views/` | `[entity]/index.blade.php` |

## Reference Files

- Architecture: `docs/architecture.md`
- Development Guide: `docs/development.md`
- Module Standard: `.Codex/includes/core/module-standard/`
