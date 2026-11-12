---
name: seeder-builder
description: Use when creating database seeders, seed data, status types, categories, or any idempotent data insertion. Ensures SafeSeederTrait usage, proper upsert patterns, and migration wrapper creation.
---

# Seeder Builder

## Overview

Guide creation of Laravel seeders following GEOP project conventions. Every seeder MUST use `SafeSeederTrait` for idempotent operations that can be re-run safely.

## The Iron Law

```
NO SEEDER WITHOUT SafeSeederTrait
```

Never create a seeder without `use SafeSeederTrait;`. No exceptions.

## Checklist

### Step 1: Create the Seeder Class

Location: `modules/[Module]/Database/Seeders/[ClassName]Seeder.php`

```php
<?php

namespace Modules\[Module]\Database\Seeders;

use Database\Seeders\Traits\SafeSeederTrait;
use Illuminate\Database\Seeder;

class [ClassName]Seeder extends Seeder
{
    use SafeSeederTrait;

    protected string $tableName = '[module]_[entity]';

    public function run(): void
    {
        $this->info('Seeding [description]...');

        $rows = [
            [
                '[module]_[entity]_name' => 'Valor em Português',
                '[module]_[entity]_active' => '1',
            ],
        ];

        $this->upsertBatchSafe(
            $this->tableName,
            $rows,
            '[module]_[entity]_name' // unique key column
        );

        $this->logSummary();
    }
}
```

### Step 2: Choose the Right Upsert Method

| Method | When to Use |
|--------|-------------|
| `upsertSafe($table, $uniqueKeys, $data)` | Single record insert/update |
| `upsertBatchSafe($table, $rows, $uniqueCol)` | Multiple records, loop-based |
| `insertIfNotExists($table, $uniqueKeys, $data)` | Insert only, never update existing |
| `withinTransaction($callback, $name)` | Wrap complex operations in transaction |

### Step 3: Track and Log Operations

SafeSeederTrait auto-tracks:
- `$this->recordsInserted` - new records created
- `$this->recordsUpdated` - existing records updated
- `$this->recordsSkipped` - records that already match
- `$this->recordsFailed` - records that failed

Always call `$this->logSummary()` at end for operation feedback.

### Step 4: Create Migration Wrapper

Every seeder needs a migration wrapper for automatic deployment:

File: `modules/[Module]/Database/Migrations/YYYY_MM_DD_HHMMSS_seed_[description].php`

```php
<?php

use Database\Migrations\Traits\SafeMigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Modules\[Module]\Database\Seeders\[ClassName]Seeder;

return new class extends Migration
{
    use SafeMigrationTrait;

    public function up(): void
    {
        $this->info('Running [ClassName]Seeder...');
        (new [ClassName]Seeder())->run();
    }

    public function down(): void
    {
        // Seeders are additive - no rollback needed
    }
};
```

### Step 5: Portuguese Content Rules

All user-facing seed data MUST use proper Portuguese accentuation:

| Wrong | Correct |
|-------|---------|
| `Acao` | `Ação` |
| `Servico` | `Serviço` |
| `Informacoes` | `Informações` |
| `Visualizacao` | `Visualização` |
| `Remuneracao` | `Remuneração` |
| `Ferias` | `Férias` |

## SafeSeederTrait Methods Reference

| Method | Purpose |
|--------|---------|
| `tableExists($name)` | Check if table exists (falls back to `$this->tableName`) |
| `upsertSafe($table, $unique, $data)` | Single record upsert, returns 'inserted'/'updated'/'failed' |
| `upsertBatchSafe($table, $rows, $uniqueCol)` | Batch upsert with tracking |
| `insertIfNotExists($table, $unique, $data)` | Insert only if not exists |
| `withinTransaction($cb, $name)` | Transaction wrapper with auto-rollback |
| `resetCounters()` | Zero out operation counts |
| `logSummary($table)` | Output Inserted/Updated/Skipped/Failed counts |
| `logSeederRun($status, $error)` | Track execution in `core_seeder_run` table |

## Common Mistakes

| Mistake | Fix |
|---------|-----|
| Using `DB::table()->insert()` directly | Use `upsertSafe()` or `upsertBatchSafe()` for idempotency |
| Missing migration wrapper | Always create a migration that calls the seeder |
| Portuguese text without accents | Always use proper accentuation |
| Missing `logSummary()` | Always call at end for feedback |
| Not setting `$tableName` property | Set it so `tableExists()` works without arguments |

## Reference Files

- Trait: `database/seeders/Traits/SafeSeederTrait.php`
- Example: `modules/ClRh/Database/Seeders/ClRhPermissionsSeeder.php`
