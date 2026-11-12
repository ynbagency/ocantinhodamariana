---
name: module-extension-planner
description: Use when planning new features or extensions for an existing module, before writing any code. Analyzes the module structure, identifies required changes, and generates a design document following project conventions.
---

# Module Extension Planner

## Overview

Plan feature extensions for existing GEOP modules. Produces a structured design document at `docs/plans/YYYY-MM-DD-[topic]-design.md` that covers all layers: database, backend, frontend, authorization, and deployment.

## The Iron Law

```
NO FEATURE IMPLEMENTATION WITHOUT A DESIGN DOCUMENT FIRST
```

Every module extension must be planned before code is written. The design document captures scope, dependencies, and verification criteria.

## Planning Checklist

### Step 1: Understand the Module

Before planning anything, gather this information:

- [ ] Read the module's service provider (`modules/[Module]/Providers/`)
- [ ] List existing models (`modules/[Module]/Models/`)
- [ ] List existing controllers (`modules/[Module]/Http/Controllers/`)
- [ ] List existing policies (`modules/[Module]/Policies/`)
- [ ] List existing migrations (`modules/[Module]/Database/Migrations/`)
- [ ] Check if permissions exist (`[Module]PermissionConstants` class?)
- [ ] Check `$checkGranularPermissions` flag in base policy
- [ ] List existing routes (check route files)
- [ ] Identify cross-module dependencies (ClAdmin, Core, etc.)

### Step 2: Define Feature Scope

Answer these questions:

1. **What entities are needed?** (new tables, or extend existing?)
2. **What CRUD operations?** (full CRUD, or subset?)
3. **What workflow actions?** (approve, reject, cancel, etc.)
4. **What authorization level?** (role-only, or granular permissions?)
5. **What UI pages?** (list, form, detail, dashboard?)
6. **What API endpoints?** (internal only, or external integration?)
7. **Cross-module dependencies?** (does it need ClAdmin modules, Core models?)
8. **File uploads?** (needs ClamAV `scan_result`/`scanned_at` columns + scanning logic — Rule 14)
9. **Background processing?** (needs module schedule in `modules/[Module]/Config/schedule.php` — Rule 10)
10. **Custom JavaScript?** (must be in `modules/[Module]/Resources/js/`, published via ServiceProvider — Rule 12)
11. **Left menu items?** (new menu items need `'permission'` keys in `Config/menu.php` — Rule 15)

### Step 3: Plan Database Layer

For each new entity:
- Table name: `[module]_[entity]`
- Columns with types (follow FK type rules from `migration-builder`)
- Indexes and foreign keys
- Seeder data (statuses, types, categories)

For existing table modifications:
- New columns via `addColumnSafe()`
- New indexes via `addIndexSafe()`
- New FKs via `addForeignKeySafe()`

### Step 4: Plan Authorization Layer

| Scenario | Action |
|----------|--------|
| Module has no base policy | Create base policy + entity policies (invoke `policy-generator`) |
| Module has base policy, new entity | Create entity policy extending base |
| Module has `$checkGranularPermissions = false` | Decide if granular enforcement needed |
| New workflow actions needed | Add to permission constants (invoke `permission-builder`) |

### Step 5: Plan Backend Layer

For each entity:
- Service class with multi-tenant scoping
- Controller with transaction boundaries
- FormRequest for validation
- Job classes (if async processing needed)

### Step 6: Plan Frontend Layer

For each entity:
- List view (Phoenix DataTable component)
- Create/Edit form (Phoenix form components)
- Show/Detail view (if needed)
- Dashboard widgets (if needed)

All views MUST use Phoenix v1.24.0 components only.
All views MUST be protected with `@hasModulePermission`.

Register new menu items in `modules/[Module]/Config/menu.php`:
- Every item MUST have `'permission'` key (string or array) — Rule 15
- Permission slugs must exist in `core_modules` table

### Step 7: Plan Deployment

- [ ] Migrations ordered correctly (tables before FKs, FKs before seeders)
- [ ] Migration wrappers for all seeders
- [ ] Permission seeders run after table creation
- [ ] Module mapping seeders (if new ClAdmin modules needed)
- [ ] Cache clear after deployment

### Step 8: Write Design Document

Save to: `docs/plans/YYYY-MM-DD-[topic]-design.md`

```markdown
# [Feature Name] - Design Document

## Context
Why this feature is needed. What problem it solves.

## Scope
- New entities: [list]
- Modified entities: [list]
- New permissions: [count]
- New routes: [count]
- New views: [count]

## Database Changes
### New Tables
| Table | Columns | FKs |
|-------|---------|-----|

### Modified Tables
| Table | Change | Migration |
|-------|--------|-----------|

## Authorization
- Base policy: [existing/new]
- Entity policies: [list]
- Granular permissions: [yes/no]
- Permission count: [N entities x 9 + M custom]

## Implementation Plan
1. [Step] - [description]
2. ...

## Verification
- [ ] All migrations idempotent (SafeMigrationTrait)
- [ ] All migrations inside module's `Database/Migrations/` folder
- [ ] Multi-tenant scoping on all queries
- [ ] Portuguese accentuation correct
- [ ] Phoenix components only (no custom CSS)
- [ ] Permissions seeded and enforced
- [ ] Transaction boundaries in controllers
- [ ] Auth facade used (`Auth::user()`, never `auth()->user()`)
- [ ] All `use` statements present (no inline FQCN)
- [ ] ClamAV scanning for file uploads (if applicable)
- [ ] Module `schedule.php` for background tasks (if applicable)
- [ ] JS assets in `modules/[Module]/Resources/js/` (if applicable)
- [ ] Menu items in `Config/menu.php` have `'permission'` keys (Rule 15)

## Dependencies
- Cross-module: [list]
- Existing services reused: [list]
```

## Quick Reference: Module Locations

| Component | Path Pattern |
|-----------|-------------|
| Service Provider | `modules/[Module]/Providers/[Module]ServiceProvider.php` |
| Models | `modules/[Module]/Models/` |
| Controllers | `modules/[Module]/Http/Controllers/` |
| Requests | `modules/[Module]/Http/Requests/` |
| Policies | `modules/[Module]/Policies/` |
| Migrations | `modules/[Module]/Database/Migrations/` |
| Seeders | `modules/[Module]/Database/Seeders/` |
| Views | `modules/[Module]/Resources/views/` |
| Routes | `modules/[Module]/Routes/` or `routes/` |
| Constants | `modules/[Module]/Constants/` |

## Reference Files

- Architecture: `docs/architecture.md`
- Development Guide: `docs/development.md`
- Module Standard: `.Codex/includes/core/module-standard/`
- Recent plans: `docs/plans/` (for examples of design documents)
