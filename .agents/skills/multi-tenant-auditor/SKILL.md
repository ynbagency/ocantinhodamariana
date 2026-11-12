---
name: multi-tenant-auditor
description: Use when auditing queries for multi-tenant safety, verifying company scoping, checking soft delete filters, or reviewing code for data leakage between tenants. Use after implementing features or during security reviews.
---

# Multi-Tenant Auditor

## Overview

Audit code for multi-tenant data isolation. GEOP uses explicit company scoping (no global scopes) — every query MUST filter by `id_core_company`. Missing scoping = cross-tenant data leakage.

## The Iron Law

```
NO QUERY WITHOUT id_core_company SCOPING
```

Every `->get()`, `->first()`, `->paginate()`, `->count()` on a tenant-scoped table MUST have `where('id_core_company', $companyId)`.

**Exception:** Tables without `id_core_company` column (lookup tables, system tables).

## Audit Checklist

### Step 1: Identify Target Files

Search the module for query-containing files:
- `modules/[Module]/Http/Controllers/*.php`
- `app/Services/[Module]/*.php` or `modules/[Module]/Services/*.php`
- `modules/[Module]/Models/*.php` (scopes, relationships)
- `modules/[Module]/Resources/views/**/*.blade.php` (inline queries)

### Step 2: Audit Company Scoping

For every query, verify the three mandatory filters:

```php
// ALL THREE required on read queries:
->where('id_core_company', $companyId)         // 1. Company scope
->whereNull('[module]_[entity]_deleted_at')     // 2. Soft delete
->where('[module]_[entity]_active', '1')        // 3. Active filter (if column exists)
```

**Search patterns to grep:**
```
->get()
->first()
->firstOrFail()
->paginate(
->count()
->sum(
->avg(
->pluck(
DB::table(
DB::select(
```

For each match, verify `id_core_company` appears in the query chain.

### Step 3: Audit List Ordering

All list queries MUST include:
```php
->orderBy('[module]_[entity]_updated_at', 'DESC')
```

### Step 4: Audit ID=0 Convention

Check that code handles the ID=0 universal access convention:

| Column | Value 0 Means |
|--------|---------------|
| `id_core_company` = 0 | Access to ALL companies |
| `id_core_company_department` = 0 | Access to ALL departments |

Queries filtering data should allow ID=0 records to pass through.

### Step 5: Audit Controller Company Source

Controllers must get company from authenticated user, never from request:

```php
use Illuminate\Support\Facades\Auth;

// CORRECT:
$companyId = Auth::user()->getActiveCompanyId();
$companyId = $request->user()->id_core_company;

// WRONG (user-controllable):
$companyId = $request->input('company_id');  // INSECURE
$companyId = $request->get('id_core_company'); // INSECURE

// WRONG (helper instead of facade):
$companyId = auth()->user()->getActiveCompanyId(); // Use Auth::user()
```

### Step 6: Audit Policy Company Access

Verify policies check company access:
```php
// In policy:
$modelCompanyId = $this->getModelCompanyId($model);
if (!$this->hasCompanyAccess($user, $modelCompanyId)) return false;
```

### Step 7: Audit Blade Views

Check views don't leak data:
- No raw `DB::` queries in Blade
- No unscoped model access in Blade
- `@hasModulePermission` protects pages
- Select dropdowns only show company-scoped options

### Step 8: Audit Relationships

Check eager-loaded relationships don't bypass scoping:
```php
// RISKY - loads ALL related records regardless of company:
$entity->load('relatedItems');

// SAFE - scope the relationship:
$entity->load(['relatedItems' => function ($q) use ($companyId) {
    $q->where('id_core_company', $companyId);
}]);
```

### Step 9: Audit Left Menu Permissions

Check module `Config/menu.php` for missing permission keys:

```bash
# Find menu items without 'permission' key
grep -n "'label'" modules/[Module]/Config/menu.php | head -20
grep -n "'permission'" modules/[Module]/Config/menu.php | head -20
```

Compare counts — every item with a `'label'` should have a corresponding `'permission'` (except dividers).

**Verify:**
- [ ] Top-level module has `'permission'` key
- [ ] Every child item has `'permission'` key (string or array)
- [ ] Every sub-child has `'permission'` key
- [ ] Permission slugs match `core_modules_slug` records in `core_modules` table
- [ ] No menu items visible without proper authorization

**Reference:** Rule 15 in `essential-rules.md`, `app/Services/MenuService.php`

## Red Flags - STOP and Fix Immediately

If you find ANY of these, they are critical security issues:

- Query without `id_core_company` on a tenant-scoped table
- Company ID sourced from user request input
- `DB::table()` without company filter
- Missing `whereNull('*_deleted_at')` showing deleted records
- Blade view with inline unscoped query
- Relationship loaded without company filter

## Audit Report Format

```markdown
## Multi-Tenant Audit: [Module]

### Files Audited: X
### Issues Found: Y

| File | Line | Issue | Severity |
|------|------|-------|----------|
| Controller.php | 42 | Missing id_core_company filter | CRITICAL |
| Service.php | 78 | Missing soft delete check | HIGH |
| index.blade.php | 15 | Missing orderBy | LOW |

### Recommendations:
1. ...
```

## Reference

- Authorization System: `docs/core/authorization-system.md`
- Multi-Tenant Plan: `docs/core/multi-tenant-access-control-plan.md`
- Auth Service: `app/Services/AuthorizationService.php`
