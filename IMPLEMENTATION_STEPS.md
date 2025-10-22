# Database Schema Implementation Guide

## 📋 Quick Start

This guide will help you safely migrate from the old database structure to the new enhanced schema.

---

## ⚠️ IMPORTANT: Before You Begin

### 1. **BACKUP YOUR DATABASE**
```bash
# Windows (PowerShell)
cd C:\xampp\mysql\bin
.\mysqldump -u root -p db123locations > "C:\backups\db123locations_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"

# Or using MySQL Workbench: Server > Data Export
```

### 2. **Test Environment First**
- **DO NOT** run this on production without testing first
- Create a test database and run the migration there
- Verify all data before applying to production

---

## 🚀 Implementation Steps

### Step 1: Review Current Data (5 minutes)

```sql
USE db123locations;

-- Check current data counts
SELECT 'Projects' as table_name, COUNT(*) as count FROM dict_projects
UNION ALL
SELECT 'Provinces', COUNT(*) FROM provinces
UNION ALL
SELECT 'Municipalities', COUNT(*) FROM municipalities
UNION ALL
SELECT 'Implementations', COUNT(*) FROM implementation
UNION ALL
SELECT 'Users', COUNT(*) FROM users;

-- Save this output for comparison after migration
```

---

### Step 2: Run New Schema Creation (10 minutes)

Open the SQL file in your MySQL client (phpMyAdmin, MySQL Workbench, or command line):

```bash
# Command Line
mysql -u root -p db123locations < database_schema_new.sql

# Or in MySQL Workbench:
# File > Open SQL Script > Select database_schema_new.sql > Execute
```

**What this does:**
- Creates 16 new tables
- Sets up all relationships and constraints
- Adds default roles and system settings
- **Does NOT modify** existing tables

---

### Step 3: Run Data Migration (15-30 minutes depending on data size)

```bash
mysql -u root -p db123locations < migrate_legacy_to_new.sql
```

**What this does:**
- Migrates `dict_projects` → `projects` (with new `project_code`)
- Creates sites from implementation locations
- Migrates `implementation` → `implementations` (with new relationships)
- Maps old IDs to new IDs
- Keeps temporary mapping tables for reference

---

### Step 4: Verification (10 minutes)

Run these verification queries:

```sql
USE db123locations;

-- 1. Check project migration
SELECT 
    'Old Projects' as source,
    COUNT(*) as count 
FROM dict_projects
UNION ALL
SELECT 
    'New Projects',
    COUNT(*) 
FROM projects;

-- 2. Check implementation migration
SELECT 
    'Old Implementations' as source,
    COUNT(*) as count 
FROM implementation
UNION ALL
SELECT 
    'New Implementations',
    COUNT(*) 
FROM implementations;

-- 3. Check site creation
SELECT COUNT(*) as total_sites FROM implementation_sites;

-- 4. Verify relationships
SELECT 
    p.project_name,
    COUNT(i.implementation_id) as impl_count
FROM projects p
LEFT JOIN implementations i ON i.project_id = p.project_id
GROUP BY p.project_id
ORDER BY p.project_name;

-- 5. Check for any orphaned records (should be 0)
SELECT COUNT(*) as orphaned_implementations
FROM implementations i
WHERE i.project_id NOT IN (SELECT project_id FROM projects)
   OR i.site_id NOT IN (SELECT site_id FROM implementation_sites);
```

**Expected Results:**
- Project counts should match
- Implementation counts should match
- No orphaned records
- All relationships properly established

---

### Step 5: Update Application Code (Variable time)

Now you need to update your PHP files to use the new table names and structure.

#### Key Changes Needed:

1. **Table name changes:**
   - `dict_projects` → `projects`
   - `implementation` → `implementations`
   
2. **New join required for implementations:**
   ```php
   // OLD WAY
   SELECT i.*, m.municipality_name, p.project_name
   FROM implementation i
   JOIN municipalities m ON m.municipality_id = i.municipality_id
   JOIN dict_projects p ON p.project_id = i.project_id;
   
   // NEW WAY
   SELECT i.*, s.site_name, s.latitude, s.longitude, 
          m.municipality_name, p.project_name
   FROM implementations i
   JOIN implementation_sites s ON s.site_id = i.site_id
   JOIN municipalities m ON m.municipality_id = s.municipality_id
   JOIN projects p ON p.project_id = i.project_id;
   ```

3. **New fields to utilize:**
   - `implementation_code` instead of relying on remarks
   - `progress_percentage` for tracking
   - `site_id` for location reference

#### Files to Update:
- `index.php` - Dashboard queries
- `implementations.php` - List view
- `add_implementation.php` - Insert logic
- `edit_implementation.php` - Update logic
- `api/get_municipalities.php` - If needed
- Any other files that query these tables

---

### Step 6: Optional Enhancements (After migration works)

#### A. Extract Implementation Codes from Remarks
```sql
-- If your remarks field contains codes like "L4-0A0-13975\tSite Name\tLocation"
UPDATE implementations i
SET implementation_code = TRIM(SUBSTRING_INDEX(remarks, '\t', 1))
WHERE implementation_code IS NULL 
  AND remarks LIKE '%-%-%';
```

#### B. Categorize Projects
```sql
UPDATE projects 
SET project_category = 'Connectivity' 
WHERE project_name LIKE '%Wi-Fi%' OR project_name LIKE '%Broadband%';

UPDATE projects 
SET project_category = 'Infrastructure' 
WHERE project_name LIKE '%GovNet%' OR project_name LIKE '%Network%';

UPDATE projects 
SET project_category = 'E-Government' 
WHERE project_name LIKE '%eLGU%' OR project_name LIKE '%iBPLS%';
```

#### C. Parse Site Types from Names
```sql
UPDATE implementation_sites 
SET site_type = 'School' 
WHERE site_name LIKE '%School%' OR site_name LIKE '%Elementary%' OR site_name LIKE '%High School%';

UPDATE implementation_sites 
SET site_type = 'Hospital' 
WHERE site_name LIKE '%Hospital%' OR site_name LIKE '%RHU%' OR site_name LIKE '%Health%';

UPDATE implementation_sites 
SET site_type = 'Municipal Hall' 
WHERE site_name LIKE '%Municipal Hall%' OR site_name LIKE '%Town Hall%';

UPDATE implementation_sites 
SET site_type = 'Barangay Hall' 
WHERE site_name LIKE '%Barangay Hall%' OR site_name LIKE '%Brgy%';
```

---

### Step 7: Create First Admin User (5 minutes)

```sql
-- Generate a hashed password (use PHP or online bcrypt generator)
-- Example password: 'admin123' 
-- Hashed: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

INSERT INTO users (username, password, full_name, email, role_id, is_active)
VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'System Administrator',
    'admin@dict.gov.ph',
    1,  -- Super Admin role
    1
);
```

**OR generate in PHP:**
```php
<?php
$password = 'your-secure-password';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>
```

---

### Step 8: Archive Old Tables (After everything works)

**Only do this AFTER confirming the new schema works perfectly!**

```sql
-- Rename old tables (don't delete yet)
RENAME TABLE dict_projects TO _archive_dict_projects;
RENAME TABLE implementation TO _archive_implementation;

-- Keep for 30 days, then drop if everything is working
-- DROP TABLE _archive_dict_projects;
-- DROP TABLE _archive_implementation;
```

---

## 🔍 Troubleshooting

### Issue: Foreign key constraint errors
**Solution:**
```sql
-- Temporarily disable foreign key checks
SET FOREIGN_KEY_CHECKS=0;
-- Run your migration
-- Re-enable
SET FOREIGN_KEY_CHECKS=1;
```

### Issue: Duplicate key errors
**Solution:**
```sql
-- Check for duplicates before migration
SELECT municipality_id, latitude, longitude, COUNT(*)
FROM implementation
GROUP BY municipality_id, latitude, longitude
HAVING COUNT(*) > 1;
```

### Issue: NULL values in required fields
**Solution:**
```sql
-- Find NULL values
SELECT * FROM implementation WHERE municipality_id IS NULL;
-- Fix before migration
UPDATE implementation SET municipality_id = 1 WHERE municipality_id IS NULL;
```

---

## 📊 Performance Tips

1. **Add indexes after data load** (already done in schema)
2. **Analyze tables** after migration:
   ```sql
   ANALYZE TABLE projects, implementations, implementation_sites;
   ```

3. **Optimize tables**:
   ```sql
   OPTIMIZE TABLE projects, implementations, implementation_sites;
   ```

---

## 🎯 Success Checklist

- [ ] Database backed up
- [ ] New schema created successfully
- [ ] Data migrated without errors
- [ ] Verification queries show matching counts
- [ ] No orphaned records
- [ ] Application code updated to use new tables
- [ ] Site names look correct
- [ ] Admin user created and tested
- [ ] Old tables archived (not deleted yet)
- [ ] Team notified of changes

---

## 📞 Need Help?

If you encounter issues:

1. **Check the error message** - Most errors are self-explanatory
2. **Review the SQL logs** - Look for specific constraints that failed
3. **Restore from backup** - If something goes wrong
4. **Contact support** - Provide error messages and steps taken

---

## 🔄 Rollback Plan

If you need to rollback:

```sql
-- 1. Restore from backup
mysql -u root -p db123locations < backup_file.sql

-- 2. Or if tables still exist:
DROP TABLE IF EXISTS projects, implementations, implementation_sites, 
                      implementation_milestones, implementation_equipment,
                      implementation_documents, implementation_history,
                      user_roles, user_activity_log, project_targets, system_settings;

-- 3. Rename old tables back
RENAME TABLE _archive_dict_projects TO dict_projects;
RENAME TABLE _archive_implementation TO implementation;
```

---

**Good luck with the migration! Take your time and test thoroughly.**
