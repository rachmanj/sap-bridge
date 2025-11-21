# Production Multi-App Stability Issue - Analysis & Recommendations

**Date**: 2025-11-18  
**Issue**: When this app runs on production server (XAMPP) alongside other Laravel apps, all apps become unstable - users get logged out frequently.

## Root Cause Analysis

After comprehensive codebase analysis, the following **critical conflicts** have been identified that cause session instability across multiple Laravel applications sharing the same server/database:

---

## 🔴 CRITICAL ISSUES

### 1. **Shared Sessions Table Without Isolation** ⚠️ HIGHEST PRIORITY

**Problem**:
- Default session driver: `database`
- Default session table: `sessions` (no prefix)
- Default session cookie: `${APP_NAME}-session` (based on `APP_NAME` env var)

**Impact**: If multiple Laravel apps use the same database and have similar `APP_NAME` values, they will:
- Share the same `sessions` table
- Have cookie name conflicts
- Garbage collection from one app can delete sessions from other apps
- Session lottery cleanup (2% chance per request) interferes across apps

**Evidence**:
```89:89:config/session.php
'table' => env('SESSION_TABLE', 'sessions'),
```

```130:133:config/session.php
'cookie' => env(
    'SESSION_COOKIE',
    Str::slug((string) env('APP_NAME', 'laravel')).'-session'
),
```

---

### 2. **Shared Cache Tables Without Isolation** ⚠️ HIGH PRIORITY

**Problem**:
- Default cache store: `database`
- Default cache table: `cache` (no prefix)
- Cache prefix: `${APP_NAME}-cache-` (can still conflict if APP_NAME is similar)

**Impact**: 
- Multiple apps sharing the same `cache` table will overwrite each other's cache
- Cache locks (`cache_locks` table) can conflict
- One app clearing cache affects all apps

**Evidence**:
```45:45:config/cache.php
'table' => env('DB_CACHE_TABLE', 'cache'),
```

```115:115:config/cache.php
'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),
```

---

### 3. **Shared Queue Tables** ⚠️ MEDIUM PRIORITY

**Problem**:
- Default queue connection: `database`
- Default queue tables: `jobs`, `failed_jobs`, `job_batches` (no prefix)

**Impact**:
- Queue jobs from different apps can interfere
- Failed jobs table shared
- Job batching conflicts

**Evidence**:
```41:42:config/queue.php
'table' => env('DB_QUEUE_TABLE', 'jobs'),
'queue' => env('DB_QUEUE', 'default'),
```

---

### 4. **Cookie Domain/Path Conflicts** ⚠️ MEDIUM PRIORITY

**Problem**:
- Cookie path: `/` (root - shared across all apps)
- Cookie domain: Not explicitly set (defaults to current domain)

**Impact**: If apps share the same domain/subdomain, cookies might be accessible across apps depending on browser behavior.

**Evidence**:
```146:159:config/session.php
'path' => env('SESSION_PATH', '/'),

'domain' => env('SESSION_DOMAIN'),
```

---

### 5. **Resource-Intensive Operations** ⚠️ MEDIUM PRIORITY

**Problem**:
- SAP SQL Server connections during sync operations
- Large SQL queries executed during sync
- Potential database connection pool exhaustion

**Impact**: Heavy sync operations might consume database connections/resources, affecting other apps' ability to maintain sessions.

**Evidence**: 
- `SapJournalSyncService` executes complex SQL queries on `sap_sql` connection
- Sync operations can be long-running

---

### 6. **Redis/Shared Cache Stores** ⚠️ LOW-MEDIUM PRIORITY

**Problem**:
- Redis prefix: `${APP_NAME}-database-` (can conflict)
- If Redis is shared, apps might use same keyspace

**Evidence**:
```166:166:config/database.php
'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
```

---

## 🔧 RECOMMENDED SOLUTIONS

### Solution 1: **Isolate Sessions Table** (MUST FIX)

**Action**: Use unique session table name per app

**Implementation**:
1. Set in `.env`:
```env
SESSION_TABLE=sap_bridge_sessions
SESSION_COOKIE=sap_bridge_session
```

2. Verify `APP_NAME` is unique:
```env
APP_NAME=SAP-Bridge
```

**Why**: Each app needs its own sessions table to prevent cross-app session deletion.

---

### Solution 2: **Isolate Cache Tables** (MUST FIX)

**Action**: Use unique cache table names per app

**Implementation**:
1. Set in `.env`:
```env
DB_CACHE_TABLE=sap_bridge_cache
CACHE_PREFIX=sap_bridge_cache_
```

**Why**: Prevents cache conflicts and cache lock interference between apps.

---

### Solution 3: **Isolate Queue Tables** (SHOULD FIX)

**Action**: Use unique queue table names per app

**Implementation**:
1. Set in `.env`:
```env
DB_QUEUE_TABLE=sap_bridge_jobs
DB_QUEUE=sap_bridge_default
```

**Why**: Prevents queue job conflicts between apps.

---

### Solution 4: **Scope Cookie Path** (SHOULD FIX)

**Action**: Set cookie path to app's specific subdirectory

**Implementation**:
1. If app is in subdirectory (e.g., `/sap-bridge/`), set in `.env`:
```env
SESSION_PATH=/sap-bridge
```

2. Or use unique cookie domain if apps are on different subdomains:
```env
SESSION_DOMAIN=sap-bridge.yourdomain.com
```

**Why**: Prevents cookie sharing between apps on same domain.

---

### Solution 5: **Use Separate Databases** (RECOMMENDED)

**Action**: Give each app its own database

**Implementation**:
1. Create dedicated database: `sap_bridge_production`
2. Set in `.env`:
```env
DB_DATABASE=sap_bridge_production
```

**Why**: Complete isolation - no table conflicts whatsoever.

---

### Solution 6: **Optimize Sync Operations** (SHOULD FIX)

**Action**: Add connection pooling limits and optimize sync queries

**Implementation**:
1. Add database connection limits in `config/database.php`
2. Consider moving heavy sync operations to background queues
3. Add database connection timeout settings

**Why**: Prevents resource exhaustion affecting other apps.

---

### Solution 7: **Redis Isolation** (IF USING REDIS)

**Action**: Use unique Redis database or prefix per app

**Implementation**:
1. Set in `.env`:
```env
REDIS_DB=2
REDIS_PREFIX=sap_bridge_
REDIS_CACHE_DB=3
```

**Why**: Prevents Redis key conflicts if Redis is shared.

---

## 📋 IMMEDIATE ACTION CHECKLIST

### Critical (Do First):
- [ ] Set unique `SESSION_TABLE` in `.env`
- [ ] Set unique `SESSION_COOKIE` in `.env`
- [ ] Verify `APP_NAME` is unique
- [ ] Set unique `DB_CACHE_TABLE` in `.env`
- [ ] Set unique `CACHE_PREFIX` in `.env`

### Important (Do Second):
- [ ] Set unique `DB_QUEUE_TABLE` in `.env`
- [ ] Set `SESSION_PATH` to app-specific path (if using subdirectory)
- [ ] Review and update other apps' configurations to use unique values

### Recommended (Do Third):
- [ ] Move app to separate database
- [ ] Optimize sync operations with connection pooling
- [ ] Test in staging environment before applying to production

---

## 🔍 VERIFICATION STEPS

After implementing fixes:

1. **Check Session Isolation**:
   ```sql
   -- Run on production database
   SHOW TABLES LIKE '%session%';
   -- Should see separate tables: sessions (old), sap_bridge_sessions (new)
   ```

2. **Check Cache Isolation**:
   ```sql
   SHOW TABLES LIKE '%cache%';
   -- Should see separate tables: cache (old), sap_bridge_cache (new)
   ```

3. **Monitor Session Logouts**:
   - Test users staying logged in across apps
   - Monitor session table activity during sync operations
   - Check for session garbage collection interference

4. **Check Cookie Names**:
   - Use browser dev tools to inspect cookies
   - Verify each app has unique session cookie name
   - Verify cookie paths don't overlap

---

## 🚨 MIGRATION NOTES

**Important**: After changing session table name:
1. Users will be logged out (new table = fresh start)
2. Old sessions table can be archived/deleted after verification
3. Cache table change requires cache clear: `php artisan cache:clear`
4. Queue table change requires queue restart

**Rollback Plan**:
- Keep old tables temporarily
- Can revert `.env` changes if issues occur
- Document old table names before migration

---

## 📝 CONFIGURATION TEMPLATE

Add to `.env` file:

```env
# Application Identity (MUST BE UNIQUE)
APP_NAME=SAP-Bridge

# Session Isolation (CRITICAL)
SESSION_DRIVER=database
SESSION_TABLE=sap_bridge_sessions
SESSION_COOKIE=sap_bridge_session
SESSION_PATH=/sap-bridge
# SESSION_DOMAIN=sap-bridge.yourdomain.com  # If using subdomain

# Cache Isolation (CRITICAL)
CACHE_STORE=database
DB_CACHE_TABLE=sap_bridge_cache
CACHE_PREFIX=sap_bridge_cache_

# Queue Isolation (RECOMMENDED)
DB_QUEUE_TABLE=sap_bridge_jobs
DB_QUEUE=sap_bridge_default

# Database (RECOMMENDED: Use separate database)
DB_DATABASE=sap_bridge_production

# Redis Isolation (IF USING REDIS)
# REDIS_DB=2
# REDIS_PREFIX=sap_bridge_
# REDIS_CACHE_DB=3
```

---

## 🎯 EXPECTED OUTCOME

After implementing all critical fixes:
- ✅ No more accidental logouts across apps
- ✅ Sessions properly isolated per app
- ✅ Cache operations don't interfere between apps
- ✅ Sync operations don't affect other apps' stability
- ✅ Each app maintains independent state

---

## 📚 ADDITIONAL RECOMMENDATIONS

1. **Document Other Apps' Config**: Ensure all apps on the server have unique:
   - `APP_NAME`
   - `SESSION_TABLE`
   - `SESSION_COOKIE`
   - `DB_CACHE_TABLE`
   - `CACHE_PREFIX`

2. **Database Connection Pooling**: Configure MySQL connection limits in XAMPP/my.ini to prevent exhaustion

3. **Session Lifetime Review**: Consider increasing `SESSION_LIFETIME` if users complain about frequent logouts (currently 120 minutes)

4. **Monitoring**: Add logging to track session cleanup operations and identify patterns

5. **Load Testing**: Test with multiple users across all apps to verify stability

---

**Next Steps**: Implement Solution 1-4 immediately, then consider Solution 5 for long-term stability.

