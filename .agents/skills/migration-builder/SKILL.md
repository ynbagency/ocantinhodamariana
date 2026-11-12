---
name: migration-builder
description: Use when creating database migrations, adding tables, columns, indexes, or foreign keys. Ensures SafeMigrationTrait usage, proper FK column types, naming conventions, and idempotent operations.
---

# Migration Builder

## Overview

Guide creation of Laravel migrations following GEOP project conventions. Every migration MUST use `SafeMigrationTrait` for idempotent operations.

## The Iron Law

```
NO MIGRATION WITHOUT SafeMigrationTrait
```

Never create a migration without `use SafeMigrationTrait;`. No exceptions.

## Checklist

You MUST complete each step in order:

### Step 1: Determine Naming

- Table name: `[module]_[entity]` (e.g., `rh_expense`, `crm_deal`)
- Primary key: `id_[module]_[entity]` (e.g., `id_rh_expense`)
- Migration file: `YYYY_MM_DD_HHMMSS_create_[module]_[entity]_table.php`

### Step 2: Determine Column Types

| FK References | Column Type | Why |
|---------------|-------------|-----|
| `core_user_profile` | `$table->integer()` | Core PKs are `int(11)` signed |
| `core_company` | `$table->integer()` | Core PKs are `int(11)` signed |
| `core_company_department` | `$table->integer()` | Core PKs are `int(11)` signed |
| `core_role` | `$table->integer()` | Core PKs are `int(11)` signed |
| Any new table (created with `$table->id()`) | `$table->unsignedBigInteger()` | New PKs are `BIGINT UNSIGNED` |

### Step 3: Add Standard Columns

Every table MUST include:

```php
$table->id('id_[module]_[entity]');
$table->integer('id_core_company')->default(0);
// ... entity-specific columns ...
$table->string('[module]_[entity]_active', 1)->default('1');
$table->dateTime('[module]_[entity]_created_at')->useCurrent();
$table->dateTime('[module]_[entity]_updated_at')->useCurrent()->useCurrentOnUpdate();
$table->dateTime('[module]_[entity]_deleted_at')->nullable();
```

### Step 3b: ClamAV Columns (If Table Stores File Attachments)

If this table stores uploaded files or attachments, add antivirus scanning columns (Rule 14):

```php
$table->enum('scan_result', ['pending', 'clean', 'infected', 'error', 'skipped'])->default('pending');
$table->timestamp('scanned_at')->nullable();
```

Reference implementations: `modules/ClWebMail/Services/WebMailAttachmentService.php`, `modules/ClTicket/Services/ClTicketService.php`

### Step 4: Add Indexes

- Naming: `idx_[table]_[purpose]` (e.g., `idx_rh_expense_company`)
- Always index: `id_core_company`, FK columns, frequently filtered columns
- Compound indexes for common query patterns

### Step 5: Add Foreign Keys (AFTER table creation)

Use `addForeignKeySafe()` method — never inline `->foreign()`:

```php
$this->addForeignKeySafe(
    '[module]_[entity]',           // table
    'id_core_company',             // column
    'core_company',                // referenced table
    'id_core_company',             // referenced column
    'fk_[module]_[entity]_company', // constraint name
    'cascade',                     // onUpdate
    'cascade'                      // onDelete
);
```

### Step 6: Write the Migration

```php
<?php

use Database\Migrations\Traits\SafeMigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use SafeMigrationTrait;

    protected string $tableName = '[module]_[entity]';

    public function up(): void
    {
        if ($this->tableExists($this->tableName)) {
            $this->info("Table '{$this->tableName}' already exists. Skipping...");
            return;
        }

        Schema::create($this->tableName, function (Blueprint $table) {
            $table->id('id_' . $this->tableName);
            $table->integer('id_core_company')->default(0);
            // entity columns here
            $table->string($this->tableName . '_active', 1)->default('1');
            $table->dateTime($this->tableName . '_created_at')->useCurrent();
            $table->dateTime($this->tableName . '_updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime($this->tableName . '_deleted_at')->nullable();

            $table->index('id_core_company', 'idx_' . $this->tableName . '_company');
        });

        $this->tableCreated = true;

        // Foreign keys after table creation
        $this->addForeignKeySafe(
            $this->tableName, 'id_core_company',
            'core_company', 'id_core_company',
            'fk_' . $this->tableName . '_company',
            'cascade', 'cascade'
        );

        $this->logSummary();
    }

    public function down(): void
    {
        Schema::dropIfExists($this->tableName);
    }
};
```

### Step 7: For Column/Index Additions to Existing Tables

Use safe methods instead of creating the table:

```php
$this->addColumnSafe('table_name', 'column_name', function (Blueprint $table) {
    $table->string('column_name')->nullable();
});

$this->addIndexSafe('table_name', ['col1', 'col2'], 'idx_table_purpose');

$this->addForeignKeySafe('table', 'column', 'ref_table', 'ref_column', 'fk_name');
```

## SafeMigrationTrait Methods Reference

| Method | Purpose |
|--------|---------|
| `tableExists($name)` | Check if table exists |
| `columnExists($table, $col)` | Check if column exists |
| `indexExists($table, $idx)` | Check if index exists |
| `foreignKeyExists($table, $fk)` | Check if FK constraint exists |
| `addColumnSafe($table, $col, $cb)` | Add column with pre-check |
| `addIndexSafe($table, $cols, $name)` | Add index with pre-check |
| `addForeignKeySafe(...)` | Add FK with pre-check |
| `addStandardTimestamps($table, $prefix)` | Add created_at/updated_at/deleted_at |
| `logSummary()` | Output what was created |

## Common Mistakes

| Mistake | Fix |
|---------|-----|
| Using `unsignedBigInteger()` for `id_core_company` | Use `integer()` - core tables have `int(11)` PKs |
| Inline `->foreign()` without existence check | Use `addForeignKeySafe()` |
| Missing `$this->tableCreated = true` after `Schema::create` | Always set for rollback tracking |
| Laravel default timestamps (`$table->timestamps()`) | Use prefixed columns: `[module]_[entity]_created_at` |
| Missing `logSummary()` at end | Always call for operation feedback |

## Reference Files

- Trait: `database/migrations/Traits/SafeMigrationTrait.php`
- Example: `modules/ClRh/Database/Migrations/2026_02_27_100000_create_rh_audit_log_table.php`
