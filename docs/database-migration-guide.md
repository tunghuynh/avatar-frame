# Database Migration Guide - PHP to Next.js

**Project:** Avatar Frame Creator Migration
**Created:** 2026-01-03
**Database:** MySQL/PostgreSQL
**Status:** Ready for Review

---

## Migration Principles

### Core Rules (CRITICAL)
1. **NO DESTRUCTIVE CHANGES:** Never delete or rename existing tables/columns
2. **BACKWARD COMPATIBILITY:** Existing data must remain accessible
3. **ADDITIVE ONLY:** Only add new tables and columns
4. **PRESERVE CONSTRAINTS:** Maintain all existing foreign keys and indexes
5. **DEFAULT VALUES:** All new columns must have sensible defaults

---

## Current Database Schema (PHP)

### Table: `avatar_frames`
```sql
CREATE TABLE avatar_frames (
  uuid VARCHAR(32) PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  description VARCHAR(255) NOT NULL,
  author VARCHAR(100) NOT NULL,
  created_at INT NOT NULL,                    -- UNIX timestamp
  expire_date INT NOT NULL,                   -- UNIX timestamp
  image VARCHAR(255) NOT NULL,                -- File path
  ip VARCHAR(45) NULL,                        -- IPv4/IPv6
  pass_delete VARCHAR(32) NOT NULL            -- MD5 hash
);

-- Indexes (recommended if not existing)
CREATE INDEX idx_created_at ON avatar_frames(created_at);
CREATE INDEX idx_expire_date ON avatar_frames(expire_date);
```

### Table: `avatar_history`
```sql
CREATE TABLE avatar_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  uuid VARCHAR(32) NOT NULL,
  event_time DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  user_agent TEXT NULL,
  latitude DECIMAL(10,8) NULL,
  longitude DECIMAL(11,8) NULL,
  FOREIGN KEY (uuid) REFERENCES avatar_frames(uuid) ON DELETE CASCADE
);

-- Indexes (recommended if not existing)
CREATE INDEX idx_uuid ON avatar_history(uuid);
CREATE INDEX idx_event_time ON avatar_history(event_time);
CREATE INDEX idx_uuid_event ON avatar_history(uuid, event_time);
```

---

## Migration Scripts

### Migration 001: Add User Authentication Tables

**File:** `001_add_user_authentication.sql`

```sql
-- ============================================================================
-- Migration 001: Add User Authentication Tables
-- Description: Create tables for user authentication and session management
-- Author: Avatar Frame Creator Team
-- Date: 2026-01-03
-- ============================================================================

-- Create users table
CREATE TABLE users (
  id VARCHAR(32) PRIMARY KEY COMMENT 'User UUID',
  email VARCHAR(255) UNIQUE NOT NULL COMMENT 'User email address',
  name VARCHAR(100) NULL COMMENT 'User display name',
  avatar_url VARCHAR(500) NULL COMMENT 'Profile picture URL',
  provider VARCHAR(50) NOT NULL DEFAULT 'email' COMMENT 'Auth provider: google, email',
  provider_id VARCHAR(255) NULL COMMENT 'External provider user ID',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Account creation timestamp',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
  last_login TIMESTAMP NULL COMMENT 'Last login timestamp',
  is_active BOOLEAN DEFAULT TRUE COMMENT 'Account active status',
  role VARCHAR(20) DEFAULT 'user' COMMENT 'User role: user, admin'
);

-- Create indexes for users table
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_provider ON users(provider, provider_id);
CREATE INDEX idx_users_created_at ON users(created_at);

-- Create sessions table for Better Auth
CREATE TABLE sessions (
  id VARCHAR(255) PRIMARY KEY COMMENT 'Session ID',
  user_id VARCHAR(32) NOT NULL COMMENT 'User UUID',
  expires_at TIMESTAMP NOT NULL COMMENT 'Session expiration timestamp',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Session creation timestamp',
  ip_address VARCHAR(45) NULL COMMENT 'IP address of session',
  user_agent TEXT NULL COMMENT 'User agent string',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for sessions table
CREATE INDEX idx_sessions_user_id ON sessions(user_id);
CREATE INDEX idx_sessions_expires_at ON sessions(expires_at);

-- Create accounts table for OAuth providers (Better Auth requirement)
CREATE TABLE accounts (
  id VARCHAR(255) PRIMARY KEY COMMENT 'Account ID',
  user_id VARCHAR(32) NOT NULL COMMENT 'User UUID',
  provider VARCHAR(50) NOT NULL COMMENT 'OAuth provider name',
  provider_account_id VARCHAR(255) NOT NULL COMMENT 'Provider user ID',
  access_token TEXT NULL COMMENT 'OAuth access token',
  refresh_token TEXT NULL COMMENT 'OAuth refresh token',
  expires_at TIMESTAMP NULL COMMENT 'Token expiration',
  token_type VARCHAR(50) NULL COMMENT 'Token type',
  scope TEXT NULL COMMENT 'OAuth scope',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_provider_account (provider, provider_account_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for accounts table
CREATE INDEX idx_accounts_user_id ON accounts(user_id);
CREATE INDEX idx_accounts_provider ON accounts(provider);

-- ============================================================================
-- Verification queries
-- ============================================================================

-- Verify tables created
SELECT TABLE_NAME, TABLE_ROWS, CREATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('users', 'sessions', 'accounts');

-- Verify indexes created
SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('users', 'sessions', 'accounts')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

---

### Migration 002: Extend Avatar Frames for User Ownership

**File:** `002_extend_avatar_frames.sql`

```sql
-- ============================================================================
-- Migration 002: Extend Avatar Frames for User Ownership
-- Description: Add new columns to avatar_frames for Next.js features
-- Author: Avatar Frame Creator Team
-- Date: 2026-01-03
-- ============================================================================

-- IMPORTANT: This migration ONLY ADDS columns, never removes or renames

-- Add user_id column for ownership (nullable for legacy frames)
ALTER TABLE avatar_frames
ADD COLUMN user_id VARCHAR(32) NULL COMMENT 'Owner user UUID (NULL for legacy frames)';

-- Add publish status column
ALTER TABLE avatar_frames
ADD COLUMN is_published BOOLEAN DEFAULT TRUE COMMENT 'Visibility: TRUE = public, FALSE = private';

-- Add animation support columns
ALTER TABLE avatar_frames
ADD COLUMN is_animated BOOLEAN DEFAULT FALSE COMMENT 'TRUE if frame is animated (WebP)';

ALTER TABLE avatar_frames
ADD COLUMN frame_type VARCHAR(20) DEFAULT 'static' COMMENT 'Frame type: static, webp';

-- Add view counter column
ALTER TABLE avatar_frames
ADD COLUMN view_count INT DEFAULT 0 COMMENT 'Number of times frame was viewed';

-- Add updated_at timestamp
ALTER TABLE avatar_frames
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp';

-- Add foreign key constraint to users table
ALTER TABLE avatar_frames
ADD CONSTRAINT fk_avatar_frames_user_id
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Create indexes for new columns
CREATE INDEX idx_avatar_frames_user_id ON avatar_frames(user_id);
CREATE INDEX idx_avatar_frames_is_published ON avatar_frames(is_published);
CREATE INDEX idx_avatar_frames_frame_type ON avatar_frames(frame_type);

-- ============================================================================
-- Data Migration: Convert INT timestamps to TIMESTAMP (Optional)
-- ============================================================================

-- If migrating to PostgreSQL or prefer TIMESTAMP over INT:
-- 1. Add new TIMESTAMP columns
ALTER TABLE avatar_frames
ADD COLUMN created_at_ts TIMESTAMP NULL COMMENT 'Timestamp version of created_at';

ALTER TABLE avatar_frames
ADD COLUMN expire_date_ts TIMESTAMP NULL COMMENT 'Timestamp version of expire_date';

-- 2. Convert existing INT timestamps to TIMESTAMP
UPDATE avatar_frames
SET created_at_ts = FROM_UNIXTIME(created_at),
    expire_date_ts = FROM_UNIXTIME(expire_date);

-- 3. Verify conversion
SELECT uuid, created_at, created_at_ts, expire_date, expire_date_ts
FROM avatar_frames
LIMIT 10;

-- 4. (Optional) After verification, can set created_at_ts as NOT NULL
-- ALTER TABLE avatar_frames MODIFY created_at_ts TIMESTAMP NOT NULL;
-- ALTER TABLE avatar_frames MODIFY expire_date_ts TIMESTAMP NOT NULL;

-- 5. (Optional) Add indexes for timestamp columns
CREATE INDEX idx_avatar_frames_created_at_ts ON avatar_frames(created_at_ts);
CREATE INDEX idx_avatar_frames_expire_date_ts ON avatar_frames(expire_date_ts);

-- ============================================================================
-- Verification queries
-- ============================================================================

-- Verify new columns added
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_COMMENT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'avatar_frames'
  AND COLUMN_NAME IN ('user_id', 'is_published', 'is_animated', 'frame_type', 'view_count', 'updated_at');

-- Check data integrity
SELECT
  COUNT(*) as total_frames,
  COUNT(user_id) as frames_with_owner,
  COUNT(*) - COUNT(user_id) as legacy_frames,
  COUNT(CASE WHEN is_published = TRUE THEN 1 END) as published_frames,
  COUNT(CASE WHEN is_published = FALSE THEN 1 END) as unpublished_frames
FROM avatar_frames;
```

---

### Migration 003: Add Analytics Enhancements

**File:** `003_add_analytics_enhancements.sql`

```sql
-- ============================================================================
-- Migration 003: Add Analytics Enhancements
-- Description: Extend analytics tracking with additional metrics
-- Author: Avatar Frame Creator Team
-- Date: 2026-01-03
-- ============================================================================

-- Add event_type column to distinguish different types of events
ALTER TABLE avatar_history
ADD COLUMN event_type VARCHAR(20) DEFAULT 'download' COMMENT 'Event type: download, view, share';

-- Add session_id for tracking user sessions
ALTER TABLE avatar_history
ADD COLUMN session_id VARCHAR(255) NULL COMMENT 'User session identifier';

-- Add referrer information
ALTER TABLE avatar_history
ADD COLUMN referrer VARCHAR(500) NULL COMMENT 'HTTP referrer URL';

-- Add device information
ALTER TABLE avatar_history
ADD COLUMN device_type VARCHAR(50) NULL COMMENT 'Device type: mobile, tablet, desktop';

-- Create index for new columns
CREATE INDEX idx_avatar_history_event_type ON avatar_history(event_type);
CREATE INDEX idx_avatar_history_session_id ON avatar_history(session_id);

-- ============================================================================
-- Create materialized view for analytics (Optional, for performance)
-- ============================================================================

-- Note: MySQL doesn't support materialized views natively
-- If using PostgreSQL, can create:
/*
CREATE MATERIALIZED VIEW frame_analytics_summary AS
SELECT
  f.uuid,
  f.title,
  f.author,
  COUNT(h.id) as total_events,
  COUNT(DISTINCT h.ip) as unique_visitors,
  COUNT(DISTINCT DATE(h.event_time)) as active_days,
  COUNT(CASE WHEN h.event_type = 'download' THEN 1 END) as downloads,
  COUNT(CASE WHEN h.event_type = 'view' THEN 1 END) as views,
  MAX(h.event_time) as last_activity
FROM avatar_frames f
LEFT JOIN avatar_history h ON f.uuid = h.uuid
GROUP BY f.uuid, f.title, f.author;

-- Create index on materialized view
CREATE INDEX idx_frame_analytics_summary_uuid ON frame_analytics_summary(uuid);

-- Refresh materialized view (run periodically)
REFRESH MATERIALIZED VIEW frame_analytics_summary;
*/

-- For MySQL, create a regular view instead
CREATE OR REPLACE VIEW frame_analytics_summary AS
SELECT
  f.uuid,
  f.title,
  f.author,
  f.created_at,
  f.is_published,
  f.view_count,
  COUNT(h.id) as total_events,
  COUNT(DISTINCT h.ip) as unique_visitors,
  COUNT(DISTINCT DATE(h.event_time)) as active_days,
  COUNT(CASE WHEN h.event_type = 'download' THEN 1 END) as downloads,
  COUNT(CASE WHEN h.event_type = 'view' THEN 1 END) as views,
  MAX(h.event_time) as last_activity
FROM avatar_frames f
LEFT JOIN avatar_history h ON f.uuid = h.uuid
GROUP BY f.uuid, f.title, f.author, f.created_at, f.is_published, f.view_count;

-- ============================================================================
-- Verification queries
-- ============================================================================

-- Test analytics view
SELECT * FROM frame_analytics_summary LIMIT 10;

-- Check event type distribution
SELECT event_type, COUNT(*) as count
FROM avatar_history
GROUP BY event_type;
```

---

## Migration Execution Guide

### Step 1: Pre-Migration Checklist

```bash
# 1. Backup existing database (CRITICAL)
mysqldump -u username -p avatar_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Or for PostgreSQL:
pg_dump -U username avatar_db > backup_$(date +%Y%m%d_%H%M%S).sql

# 2. Verify backup integrity
# Restore to a test database and verify data

# 3. Create test environment
# Clone production database to test environment

# 4. Document current schema
mysqldump -u username -p --no-data avatar_db > schema_before_migration.sql
```

### Step 2: Execute Migrations (Test Environment First)

```bash
# Execute migrations in order
mysql -u username -p avatar_db < 001_add_user_authentication.sql
mysql -u username -p avatar_db < 002_extend_avatar_frames.sql
mysql -u username -p avatar_db < 003_add_analytics_enhancements.sql

# Or for PostgreSQL:
psql -U username -d avatar_db -f 001_add_user_authentication.sql
psql -U username -d avatar_db -f 002_extend_avatar_frames.sql
psql -U username -d avatar_db -f 003_add_analytics_enhancements.sql
```

### Step 3: Verification

```sql
-- 1. Verify all tables exist
SHOW TABLES;

-- 2. Verify avatar_frames structure
DESCRIBE avatar_frames;

-- 3. Check data integrity
SELECT
  COUNT(*) as total_frames,
  COUNT(DISTINCT uuid) as unique_uuids,
  MIN(created_at) as oldest_frame,
  MAX(created_at) as newest_frame
FROM avatar_frames;

-- 4. Verify foreign key constraints
SELECT
  TABLE_NAME,
  CONSTRAINT_NAME,
  REFERENCED_TABLE_NAME,
  REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND REFERENCED_TABLE_NAME IS NOT NULL;

-- 5. Test a sample query
SELECT
  f.uuid,
  f.title,
  f.author,
  u.name as owner_name,
  COUNT(h.id) as download_count
FROM avatar_frames f
LEFT JOIN users u ON f.user_id = u.id
LEFT JOIN avatar_history h ON f.uuid = h.uuid
GROUP BY f.uuid, f.title, f.author, u.name
LIMIT 10;
```

### Step 4: Production Migration

```bash
# 1. Schedule maintenance window
# 2. Enable maintenance mode (block writes)

# 3. Final backup
mysqldump -u username -p avatar_db > final_backup_before_migration.sql

# 4. Execute migrations
mysql -u username -p avatar_db < 001_add_user_authentication.sql
mysql -u username -p avatar_db < 002_extend_avatar_frames.sql
mysql -u username -p avatar_db < 003_add_analytics_enhancements.sql

# 5. Verify migration success
# Run verification queries from Step 3

# 6. Update application configuration
# Point Next.js to migrated database

# 7. Disable maintenance mode
# 8. Monitor application logs for errors
```

---

## Rollback Procedure

### If Migration Fails

```sql
-- ============================================================================
-- ROLLBACK SCRIPT (USE WITH CAUTION)
-- ============================================================================

-- Rollback Migration 003
DROP VIEW IF EXISTS frame_analytics_summary;
ALTER TABLE avatar_history DROP COLUMN event_type;
ALTER TABLE avatar_history DROP COLUMN session_id;
ALTER TABLE avatar_history DROP COLUMN referrer;
ALTER TABLE avatar_history DROP COLUMN device_type;
DROP INDEX idx_avatar_history_event_type ON avatar_history;
DROP INDEX idx_avatar_history_session_id ON avatar_history;

-- Rollback Migration 002
ALTER TABLE avatar_frames DROP FOREIGN KEY fk_avatar_frames_user_id;
ALTER TABLE avatar_frames DROP COLUMN user_id;
ALTER TABLE avatar_frames DROP COLUMN is_published;
ALTER TABLE avatar_frames DROP COLUMN is_animated;
ALTER TABLE avatar_frames DROP COLUMN frame_type;
ALTER TABLE avatar_frames DROP COLUMN view_count;
ALTER TABLE avatar_frames DROP COLUMN updated_at;
ALTER TABLE avatar_frames DROP COLUMN created_at_ts;
ALTER TABLE avatar_frames DROP COLUMN expire_date_ts;
DROP INDEX idx_avatar_frames_user_id ON avatar_frames;
DROP INDEX idx_avatar_frames_is_published ON avatar_frames;
DROP INDEX idx_avatar_frames_frame_type ON avatar_frames;

-- Rollback Migration 001
DROP TABLE IF EXISTS accounts;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS users;

-- ============================================================================
-- Restore from backup (safest option)
-- ============================================================================

-- Option 1: Full restore
-- mysql -u username -p avatar_db < backup_YYYYMMDD_HHMMSS.sql

-- Option 2: Selective restore (restore only specific tables)
-- mysql -u username -p avatar_db < backup_YYYYMMDD_HHMMSS.sql --tables avatar_frames avatar_history
```

---

## Data Migration Scripts

### Migrate Existing Frames to Test User (Optional)

```sql
-- Create a "System" user for legacy frames
INSERT INTO users (id, email, name, provider, created_at)
VALUES (
  'legacy-system-user-000000001',
  'system@avatarframe.local',
  'System (Legacy Frames)',
  'system',
  NOW()
);

-- Option 1: Assign all legacy frames to system user
UPDATE avatar_frames
SET user_id = 'legacy-system-user-000000001'
WHERE user_id IS NULL;

-- Option 2: Leave legacy frames without owner (recommended)
-- This allows them to remain public without ownership
-- No action needed, user_id stays NULL
```

### Migrate File Paths to Cloud Storage

```sql
-- Add new column for cloud storage URLs
ALTER TABLE avatar_frames
ADD COLUMN image_url VARCHAR(500) NULL COMMENT 'Cloud storage URL (Vercel Blob/S3)';

-- Update image_url with new cloud URLs (run after uploading files)
-- Example: UPDATE avatar_frames SET image_url = CONCAT('https://storage.example.com/', image);

-- Verify migration
SELECT uuid, image, image_url FROM avatar_frames LIMIT 10;
```

---

## PostgreSQL-Specific Adjustments

If migrating to PostgreSQL instead of MySQL:

### Type Conversions

```sql
-- UUID type (instead of VARCHAR(32))
-- PostgreSQL has native UUID type
ALTER TABLE avatar_frames ALTER COLUMN uuid TYPE UUID USING uuid::UUID;
ALTER TABLE users ALTER COLUMN id TYPE UUID USING id::UUID;

-- SERIAL vs AUTO_INCREMENT
CREATE TABLE avatar_history (
  id SERIAL PRIMARY KEY,  -- PostgreSQL equivalent of AUTO_INCREMENT
  -- ... rest of columns
);

-- TIMESTAMP vs DATETIME
-- PostgreSQL uses TIMESTAMP, not DATETIME
-- MySQL DATETIME -> PostgreSQL TIMESTAMP

-- TEXT vs VARCHAR
-- PostgreSQL TEXT has no performance penalty, can use TEXT everywhere

-- BOOLEAN vs TINYINT
-- PostgreSQL has native BOOLEAN type
-- MySQL often uses TINYINT(1), PostgreSQL uses BOOLEAN
```

### Index Syntax Differences

```sql
-- MySQL
CREATE INDEX idx_name ON table(column);

-- PostgreSQL (same syntax, but supports more options)
CREATE INDEX CONCURRENTLY idx_name ON table(column);  -- Non-blocking index creation
CREATE INDEX idx_name ON table USING GIN(column);     -- GIN index for arrays/JSONB
```

---

## Performance Tuning Post-Migration

### Add Composite Indexes for Common Queries

```sql
-- For frame gallery with user filtering
CREATE INDEX idx_frames_user_published ON avatar_frames(user_id, is_published, created_at DESC);

-- For analytics queries
CREATE INDEX idx_history_uuid_event_time ON avatar_history(uuid, event_time DESC);

-- For public frame listing
CREATE INDEX idx_frames_published_created ON avatar_frames(is_published, created_at DESC)
WHERE is_published = TRUE;  -- Partial index (PostgreSQL only)
```

### Analyze Tables (Update Statistics)

```sql
-- MySQL
ANALYZE TABLE avatar_frames, avatar_history, users;

-- PostgreSQL
ANALYZE avatar_frames;
ANALYZE avatar_history;
ANALYZE users;
```

---

## Migration Timeline

| Step | Duration | Responsible | Status |
|------|----------|-------------|--------|
| 1. Schema review | 1 day | DBA + Developer | 🔄 Pending |
| 2. Test environment setup | 0.5 day | DevOps | 🔄 Pending |
| 3. Migration script testing | 2 days | Developer | 🔄 Pending |
| 4. Data validation | 1 day | QA | 🔄 Pending |
| 5. Production migration | 2 hours | DBA | 🔄 Pending |
| 6. Verification & monitoring | 1 day | Team | 🔄 Pending |

**Total Estimated Time:** 5 days

---

## Success Criteria

- ✅ All existing data preserved (0 data loss)
- ✅ All existing queries still work
- ✅ New columns added successfully
- ✅ Foreign key constraints valid
- ✅ Indexes created and optimized
- ✅ Performance benchmarks met (queries < 100ms)
- ✅ Rollback script tested and verified
- ✅ Documentation complete

---

## Support & Troubleshooting

### Common Issues

**Issue 1: Foreign key constraint fails**
```sql
-- Check for orphaned records
SELECT uuid FROM avatar_frames WHERE user_id NOT IN (SELECT id FROM users);

-- Solution: Set user_id to NULL for orphaned records
UPDATE avatar_frames SET user_id = NULL WHERE user_id NOT IN (SELECT id FROM users);
```

**Issue 2: Timestamp conversion errors**
```sql
-- Check for invalid timestamps
SELECT uuid, created_at FROM avatar_frames WHERE created_at < 0 OR created_at > 2147483647;

-- Solution: Fix invalid timestamps
UPDATE avatar_frames SET created_at = UNIX_TIMESTAMP(NOW()) WHERE created_at < 0;
```

**Issue 3: Character encoding issues**
```sql
-- Verify encoding
SHOW VARIABLES LIKE 'character_set%';

-- Convert to UTF8MB4 if needed
ALTER TABLE avatar_frames CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

**Document Version:** 1.0
**Last Updated:** 2026-01-03
**Status:** Ready for Review
**Requires Approval:** Database Administrator, Lead Developer
