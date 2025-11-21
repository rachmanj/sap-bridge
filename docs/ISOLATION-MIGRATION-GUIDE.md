# Multi-App Isolation - Migration Guide

**Date**: 2025-11-21  
**Purpose**: Step-by-step guide to implement app isolation after setting environment variables

## ✅ Prerequisites

Before running migrations, ensure your `.env` file has these settings:

```env
# Session Isolation
SESSION_TABLE=sap_bridge_sessions
SESSION_COOKIE=sap_bridge_session

# Cache Isolation
DB_CACHE_TABLE=sap_bridge_cache
DB_CACHE_LOCK_TABLE=sap_bridge_cache_locks
CACHE_PREFIX=sap_bridge_cache_

# Queue Isolation (Optional but Recommended)
DB_QUEUE_TABLE=sap_bridge_jobs
DB_QUEUE_BATCH_TABLE=sap_bridge_job_batches
DB_QUEUE_FAILED_TABLE=sap_bridge_failed_jobs
DB_QUEUE=sap_bridge_default
```

---

## 📋 Step-by-Step Migration

### Step 1: Clear Configuration Cache

Run this command to ensure Laravel reads the new `.env` values:

```bash
php artisan config:clear
```

**Why**: Laravel caches configuration. Clearing ensures it reads your new table names from `.env`.

---

### Step 2: Run Migrations

Run the migrations to create the isolated tables:

```bash
php artisan migrate
```

This will create:
- ✅ `sap_bridge_sessions` table
- ✅ `sap_bridge_cache` table
- ✅ `sap_bridge_cache_locks` table
- ✅ `sap_bridge_jobs` table (if using queue)
- ✅ `sap_bridge_job_batches` table (if using queue)
- ✅ `sap_bridge_failed_jobs` table (if using queue)

---

### Step 3: Clear Application Cache

After migrations, clear the cache to ensure everything uses the new tables:

```bash
php artisan cache:clear
```

**Note**: Existing cached data in the old `cache` table won't be migrated. This is expected - the app will rebuild cache as needed.

---

### Step 4: Verify Table Creation

Verify the tables were created successfully:

**Option 1: Using MySQL Command Line**
```sql
USE sap_bridge;
SHOW TABLES LIKE 'sap_bridge%';
```

**Option 2: Using Laravel Tinker**
```bash
php artisan tinker
```
```php
Schema::hasTable('sap_bridge_sessions');
Schema::hasTable('sap_bridge_cache');
Schema::hasTable('sap_bridge_cache_locks');
```

---

### Step 5: Test Application

1. **Test Login**: Try logging in to verify sessions work
2. **Test Cache**: Perform actions that use cache (dashboard, reports, etc.)
3. **Test Queue** (if applicable): Dispatch a test job to verify queue tables work

---

## 🔍 Verification Checklist

After migration, verify:

- [ ] `sap_bridge_sessions` table exists
- [ ] `sap_bridge_cache` table exists
- [ ] `sap_bridge_cache_locks` table exists
- [ ] Users can log in successfully
- [ ] Sessions persist across requests
- [ ] Cache operations work correctly
- [ ] No more accidental logouts
- [ ] Other apps on the server remain unaffected

---

## ⚠️ Important Notes

### Existing Sessions
- **Users will be logged out** when you switch to the new sessions table
- This is expected - each app now has its own isolated sessions
- Users need to log in again after migration

### Existing Cache
- Cache data in the old `cache` table won't be migrated
- The app will rebuild cache automatically as needed
- No data loss - cache is meant to be temporary

### Old Tables
- The old `sessions`, `cache`, `cache_locks` tables can remain
- They won't be used by this app anymore
- You can delete them later after verifying everything works
- **Keep them temporarily** in case you need to rollback

---

## 🔄 Rollback Plan

If something goes wrong, you can rollback:

### Step 1: Revert .env Changes
Remove or comment out the isolation settings:
```env
# SESSION_TABLE=sap_bridge_sessions
# DB_CACHE_TABLE=sap_bridge_cache
# etc.
```

### Step 2: Clear Config Cache
```bash
php artisan config:clear
php artisan cache:clear
```

### Step 3: Rollback Migrations (if needed)
```bash
php artisan migrate:rollback --step=3
```

This will drop the isolated tables and revert to using default table names.

---

## 🐛 Troubleshooting

### Error: "Table doesn't exist"
**Cause**: Migration hasn't run yet or table name mismatch in `.env`  
**Solution**: 
1. Check `.env` has correct table names
2. Run `php artisan config:clear`
3. Run `php artisan migrate`

### Error: "Base table or view not found"
**Cause**: Table name in `.env` doesn't match migration  
**Solution**: 
1. Verify `.env` table names match migration names
2. Ensure migration has run successfully
3. Check database connection is correct

### Users Still Getting Logged Out
**Cause**: Cookie name conflicts or cookie path issues  
**Solution**:
1. Verify `SESSION_COOKIE` is unique in `.env`
2. Set `SESSION_PATH` to app-specific path
3. Clear browser cookies and test again

### Cache Not Working
**Cause**: Cache table name mismatch  
**Solution**:
1. Verify `DB_CACHE_TABLE` and `DB_CACHE_LOCK_TABLE` in `.env`
2. Run `php artisan cache:clear`
3. Check `config/cache.php` is using env variables correctly

---

## 📊 Expected Migration Output

When you run `php artisan migrate`, you should see:

```
Migrating: 2025_11_21_150705_create_sap_bridge_sessions_table
Migrated:  2025_11_21_150705_create_sap_bridge_sessions_table (XX.XXms)

Migrating: 2025_11_21_150712_create_sap_bridge_cache_tables
Migrated:  2025_11_21_150712_create_sap_bridge_cache_tables (XX.XXms)

Migrating: 2025_11_21_150717_create_sap_bridge_queue_tables
Migrated:  2025_11_21_150717_create_sap_bridge_queue_tables (XX.XXms)
```

---

## ✅ Success Indicators

After successful migration:
- ✅ No more "Table doesn't exist" errors
- ✅ Users can log in and stay logged in
- ✅ Cache operations complete successfully
- ✅ No interference with other apps on the server
- ✅ Sessions table shows entries when users log in

---

## 📚 Related Documentation

- `docs/PRODUCTION-MULTI-APP-ISSUE-ANALYSIS.md` - Full analysis of the multi-app issue
- `MEMORY.md` - Project memory entry [0009] documenting this issue

---

**Next Steps**: After migration, monitor the application for 24-48 hours to ensure stability across all apps on the server.

