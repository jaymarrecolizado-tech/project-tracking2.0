# DICT Project Tracking System - Database Schema Documentation

**Version:** 2.0  
**Date:** 2025-10-22  
**Database:** `db123locations`

---

## 📋 Table of Contents

1. [Overview](#overview)
2. [Entity Relationship Diagram](#entity-relationship-diagram)
3. [Table Descriptions](#table-descriptions)
4. [Data Migration Guide](#data-migration-guide)
5. [Query Examples](#query-examples)
6. [Best Practices](#best-practices)

---

## Overview

The enhanced database schema provides a **normalized, scalable structure** for tracking DICT project implementations across the Philippines. Key improvements over the legacy schema:

- ✅ **Separated concerns**: Sites are now independent entities
- ✅ **Better tracking**: Milestones, equipment, and documents per implementation
- ✅ **Audit trail**: Complete history and user activity logging
- ✅ **Role-based access**: Enhanced user management
- ✅ **Analytics ready**: Target vs actual tracking

### Database Statistics

| Category | Tables | Purpose |
|----------|--------|---------|
| **Master Data** | 4 | Projects, Provinces, Municipalities, Barangays |
| **Implementation** | 5 | Sites, Implementations, Milestones, Equipment, Docs |
| **Audit & History** | 2 | Implementation history, User activity logs |
| **User Management** | 3 | Users, Roles, Activity logs |
| **Reporting** | 2 | Project targets, System settings |
| **Total** | **16 tables** | Complete tracking system |

---

## Entity Relationship Diagram

```
┌─────────────────┐
│   provinces     │
│  province_id PK │◄────┐
│  province_name  │     │
│  region_code    │     │
└─────────────────┘     │
                        │
                   FK: province_id
                        │
┌─────────────────┐     │
│ municipalities  │     │
│ municipality_id PK ◄──┤
│ municipality_name │   │
│ province_id FK  │─────┘
└─────────────────┘
         △
         │ FK: municipality_id
         │
┌─────────────────┐
│   barangays     │
│  barangay_id PK │
│  barangay_name  │
│municipality_id FK
└─────────────────┘
         △
         │ FK: barangay_id (optional)
         │
┌──────────────────────┐
│ implementation_sites │
│      site_id PK      │◄────────────┐
│      site_name       │             │
│      site_type       │             │
│   municipality_id FK │             │
│   barangay_id FK     │             │
│   latitude/longitude │             │
└──────────────────────┘             │
                                     │
┌─────────────────┐                  │
│    projects     │                  │
│   project_id PK │◄────┐            │
│   project_code  │     │            │
│   project_name  │     │            │
│   status        │     │  FK:       │
└─────────────────┘     │  project_id│ FK:
         △              │            │ site_id
         │              │            │
         └──────────────┴────────────┤
                                     │
┌─────────────────────────────────────┐
│       implementations               │
│      implementation_id PK           │
│        project_id FK                │
│         site_id FK                  │
│    implementation_code              │
│    implementation_date              │
│         status                      │
│    progress_percentage              │
└─────────────────────────────────────┘
         △  △  △
         │  │  │
         │  │  └─────────────────────────┐
         │  │                            │
         │  └────────────┐               │
         │               │               │
         │  ┌─────────────────────────┐  │
         │  │ implementation_milestones│ │
         │  │    milestone_id PK       │  │
         │  │ implementation_id FK     │  │
         │  │    milestone_type        │  │
         │  │       status             │  │
         │  └─────────────────────────┘  │
         │                               │
         │  ┌─────────────────────────┐  │
         │  │ implementation_equipment│  │
         │  │    equipment_id PK      │  │
         │  │ implementation_id FK    │  │
         │  │   equipment_type        │  │
         │  │   serial_number         │  │
         │  └─────────────────────────┘  │
         │                               │
         │  ┌─────────────────────────┐  │
         └──┤implementation_documents │  │
            │    document_id PK       │  │
            │ implementation_id FK    │◄─┘
            │   document_type         │
            │    file_path            │
            └─────────────────────────┘
            
            ┌─────────────────────────┐
            │ implementation_history  │
            │    history_id PK        │
            │ implementation_id FK    │
            │   changed_field         │
            │   old_value/new_value   │
            └─────────────────────────┘

┌─────────────────┐
│  user_roles     │
│   role_id PK    │◄────┐
│   role_name     │     │
│  permissions    │     │
└─────────────────┘     │
                   FK: role_id
┌─────────────────┐     │
│     users       │     │
│   user_id PK    │─────┘
│   username      │
│   role_id FK    │
└─────────────────┘
         △
         │ FK: user_id
         │
┌──────────────────────┐
│ user_activity_log    │
│     log_id PK        │
│    user_id FK        │
│    action_type       │
│   action_details     │
└──────────────────────┘

┌─────────────────┐
│project_targets  │
│  target_id PK   │
│ project_id FK   │◄────from projects
│  year/quarter   │
│  target_units   │
│  actual_units   │
└─────────────────┘
```

---

## Table Descriptions

### 1. Core Reference Tables

#### `projects`
Stores all DICT project definitions.

| Column | Type | Description |
|--------|------|-------------|
| `project_id` | INT PK | Auto-increment primary key |
| `project_code` | VARCHAR(20) | Unique short code (e.g., 'FW4A', 'GOVNET') |
| `project_name` | VARCHAR(200) | Full project name |
| `project_description` | TEXT | Detailed description |
| `project_category` | ENUM | Connectivity, Infrastructure, E-Government, etc. |
| `budget_allocation` | DECIMAL(15,2) | Total budget |
| `start_date` | DATE | Project start date |
| `target_completion_date` | DATE | Expected completion |
| `status` | ENUM | Active, On-Hold, Completed, Cancelled |
| `created_at` | TIMESTAMP | Record creation timestamp |
| `updated_at` | TIMESTAMP | Last update timestamp |

**Relationships:**
- One project → Many implementations
- One project → Many targets (by year/quarter)

---

#### `provinces`
Philippine provinces with regional information.

| Column | Type | Description |
|--------|------|-------------|
| `province_id` | INT PK | Auto-increment primary key |
| `province_name` | VARCHAR(100) | Province name (unique) |
| `region_code` | VARCHAR(20) | Region code (e.g., 'Region II') |
| `region_name` | VARCHAR(100) | Full region name |
| `created_at` | TIMESTAMP | Record creation timestamp |

**Relationships:**
- One province → Many municipalities

---

#### `municipalities`
Cities and municipalities per province.

| Column | Type | Description |
|--------|------|-------------|
| `municipality_id` | INT PK | Auto-increment primary key |
| `municipality_name` | VARCHAR(100) | Municipality name |
| `province_id` | INT FK | Reference to provinces |
| `municipality_type` | ENUM | City, Municipality, Component City, HUC |
| `population` | INT | Population count |
| `income_classification` | ENUM | 1st through 6th class |
| `is_active` | BOOLEAN | Active flag |
| `created_at` | TIMESTAMP | Record creation timestamp |

**Relationships:**
- Many municipalities → One province
- One municipality → Many barangays
- One municipality → Many sites

---

#### `barangays`
Barangays (smallest administrative division).

| Column | Type | Description |
|--------|------|-------------|
| `barangay_id` | INT PK | Auto-increment primary key |
| `barangay_name` | VARCHAR(100) | Barangay name |
| `municipality_id` | INT FK | Reference to municipalities |
| `population` | INT | Population count |
| `is_urban` | BOOLEAN | Urban/rural classification |
| `created_at` | TIMESTAMP | Record creation timestamp |

**Relationships:**
- Many barangays → One municipality
- One barangay → Many sites (optional)

---

### 2. Implementation Tracking Tables

#### `implementation_sites`
Physical locations where implementations are deployed.

| Column | Type | Description |
|--------|------|-------------|
| `site_id` | INT PK | Auto-increment primary key |
| `site_name` | VARCHAR(200) | Site name (e.g., "Basco Central School") |
| `site_type` | ENUM | School, Hospital, Municipal Hall, etc. |
| `barangay_id` | INT FK | Reference to barangays (optional) |
| `municipality_id` | INT FK | Reference to municipalities |
| `address` | TEXT | Full address |
| `latitude` | DECIMAL(10,8) | GPS latitude |
| `longitude` | DECIMAL(11,8) | GPS longitude |
| `elevation_meters` | DECIMAL(8,2) | Elevation above sea level |
| `contact_person` | VARCHAR(100) | Site contact person |
| `contact_number` | VARCHAR(20) | Contact phone |
| `contact_email` | VARCHAR(100) | Contact email |
| `is_active` | BOOLEAN | Active status |
| `created_at` | TIMESTAMP | Record creation timestamp |
| `updated_at` | TIMESTAMP | Last update timestamp |

**Key Feature:** Sites can be reused across multiple implementations.

**Relationships:**
- One site → Many implementations
- Many sites → One municipality
- Many sites → One barangay (optional)

---

#### `implementations`
Project deployments at specific sites.

| Column | Type | Description |
|--------|------|-------------|
| `implementation_id` | INT PK | Auto-increment primary key |
| `project_id` | INT FK | Reference to projects |
| `site_id` | INT FK | Reference to implementation_sites |
| `implementation_code` | VARCHAR(50) | Unique code (e.g., "L4-0A0-13975") |
| `implementation_date` | DATE | Deployment date |
| `target_completion_date` | DATE | Target completion |
| `actual_completion_date` | DATE | Actual completion |
| `status` | ENUM | Planned, Ongoing, Completed, Delayed, etc. |
| `progress_percentage` | DECIMAL(5,2) | 0-100% completion |
| `budget_allocated` | DECIMAL(15,2) | Budget for this implementation |
| `actual_cost` | DECIMAL(15,2) | Actual cost incurred |
| `remarks` | TEXT | Additional notes |
| `technical_specs` | JSON | Technical specifications (flexible) |
| `created_at` | TIMESTAMP | Record creation timestamp |
| `updated_at` | TIMESTAMP | Last update timestamp |
| `created_by` | INT | User who created record |
| `updated_by` | INT | User who last updated |

**Key Features:**
- Progress tracking with percentage
- Budget vs actual cost comparison
- JSON field for flexible technical data

**Relationships:**
- Many implementations → One project
- Many implementations → One site
- One implementation → Many milestones
- One implementation → Many equipment
- One implementation → Many documents

---

#### `implementation_milestones`
Track project phases/milestones.

| Column | Type | Description |
|--------|------|-------------|
| `milestone_id` | INT PK | Auto-increment primary key |
| `implementation_id` | INT FK | Reference to implementations |
| `milestone_name` | VARCHAR(200) | Milestone name |
| `milestone_type` | ENUM | Planning, Procurement, Installation, etc. |
| `planned_date` | DATE | Planned date |
| `actual_date` | DATE | Actual completion date |
| `status` | ENUM | Pending, In Progress, Completed, Delayed |
| `responsible_person` | VARCHAR(100) | Person responsible |
| `notes` | TEXT | Additional notes |

**Use Case:** Track implementation phases like procurement, installation, testing.

---

#### `implementation_equipment`
Track equipment deployed per implementation.

| Column | Type | Description |
|--------|------|-------------|
| `equipment_id` | INT PK | Auto-increment primary key |
| `implementation_id` | INT FK | Reference to implementations |
| `equipment_type` | ENUM | Access Point, Router, Switch, etc. |
| `model` | VARCHAR(100) | Equipment model |
| `serial_number` | VARCHAR(100) | Unique serial number |
| `quantity` | INT | Number of units |
| `installation_date` | DATE | Installation date |
| `warranty_expiry` | DATE | Warranty expiration |
| `status` | ENUM | Active, Inactive, Maintenance, etc. |
| `notes` | TEXT | Additional notes |

**Key Features:**
- Track warranty status
- Inventory management
- Maintenance tracking

---

#### `implementation_documents`
Attach documents/photos to implementations.

| Column | Type | Description |
|--------|------|-------------|
| `document_id` | INT PK | Auto-increment primary key |
| `implementation_id` | INT FK | Reference to implementations |
| `document_type` | ENUM | Contract, Site Photo, Report, etc. |
| `document_name` | VARCHAR(255) | File name |
| `file_path` | VARCHAR(500) | File storage path |
| `file_size_kb` | INT | File size in KB |
| `upload_date` | TIMESTAMP | Upload timestamp |
| `uploaded_by` | INT | User who uploaded |
| `description` | TEXT | Document description |

**Use Case:** Store contracts, site photos, completion certificates.

---

### 3. Audit & History Tables

#### `implementation_history`
Complete audit trail of changes.

| Column | Type | Description |
|--------|------|-------------|
| `history_id` | INT PK | Auto-increment primary key |
| `implementation_id` | INT FK | Reference to implementations |
| `changed_field` | VARCHAR(100) | Field that was changed |
| `old_value` | TEXT | Previous value |
| `new_value` | TEXT | New value |
| `changed_by` | INT | User who made change |
| `changed_at` | TIMESTAMP | Change timestamp |
| `change_reason` | VARCHAR(255) | Reason for change |

**Use Case:** Track all modifications to implementations for audit purposes.

---

#### `user_activity_log`
Log all user actions.

| Column | Type | Description |
|--------|------|-------------|
| `log_id` | INT PK | Auto-increment primary key |
| `user_id` | INT FK | Reference to users |
| `action_type` | ENUM | Login, Logout, Create, Update, Delete, etc. |
| `table_name` | VARCHAR(100) | Affected table |
| `record_id` | INT | Affected record ID |
| `action_details` | TEXT | Detailed description |
| `ip_address` | VARCHAR(45) | User's IP address |
| `user_agent` | VARCHAR(255) | Browser/client info |
| `created_at` | TIMESTAMP | Action timestamp |

**Use Case:** Security auditing, user behavior tracking.

---

### 4. User Management Tables

#### `user_roles`
Define user roles and permissions.

| Column | Type | Description |
|--------|------|-------------|
| `role_id` | INT PK | Auto-increment primary key |
| `role_name` | VARCHAR(50) | Role name (unique) |
| `description` | TEXT | Role description |
| `permissions` | JSON | Permission configuration |
| `created_at` | TIMESTAMP | Record creation timestamp |

**Default Roles:**
- Super Admin
- Administrator
- Project Manager
- Data Encoder
- Viewer

---

#### `users`
System users with enhanced features.

| Column | Type | Description |
|--------|------|-------------|
| `user_id` | INT PK | Auto-increment primary key |
| `username` | VARCHAR(50) | Unique username |
| `password` | VARCHAR(255) | Hashed password |
| `full_name` | VARCHAR(100) | Full name |
| `email` | VARCHAR(100) | Unique email |
| `phone` | VARCHAR(20) | Contact number |
| `role_id` | INT FK | Reference to user_roles |
| `is_active` | BOOLEAN | Account active status |
| `last_login` | TIMESTAMP | Last login time |
| `password_changed_at` | TIMESTAMP | Password change time |
| `created_at` | TIMESTAMP | Account creation |
| `updated_at` | TIMESTAMP | Last update |

---

### 5. Reporting & Analytics Tables

#### `project_targets`
Track targets and actuals by period.

| Column | Type | Description |
|--------|------|-------------|
| `target_id` | INT PK | Auto-increment primary key |
| `project_id` | INT FK | Reference to projects |
| `year` | INT | Target year |
| `quarter` | TINYINT | Quarter (1-4) |
| `target_units` | INT | Target implementation count |
| `target_budget` | DECIMAL(15,2) | Target budget |
| `actual_units` | INT | Actual implementations |
| `actual_budget` | DECIMAL(15,2) | Actual spending |
| `notes` | TEXT | Additional notes |

**Use Case:** Performance monitoring, variance analysis.

---

#### `system_settings`
Configurable system parameters.

| Column | Type | Description |
|--------|------|-------------|
| `setting_id` | INT PK | Auto-increment primary key |
| `setting_key` | VARCHAR(100) | Setting key (unique) |
| `setting_value` | TEXT | Setting value |
| `setting_type` | ENUM | String, Integer, Boolean, JSON |
| `description` | VARCHAR(255) | Setting description |
| `is_editable` | BOOLEAN | Can be edited via UI |
| `updated_at` | TIMESTAMP | Last update |
| `updated_by` | INT | User who updated |

**Default Settings:**
- System name
- Map defaults
- Session timeout
- Upload limits
- Date formats

---

## Data Migration Guide

### Prerequisites
1. **Backup your current database**
   ```bash
   mysqldump -u root -p db123locations > backup_$(date +%Y%m%d).sql
   ```

2. **Verify data integrity**
   ```sql
   SELECT COUNT(*) FROM dict_projects;
   SELECT COUNT(*) FROM implementation;
   ```

### Migration Steps

#### Step 1: Create New Schema
```bash
mysql -u root -p db123locations < database_schema_new.sql
```

This creates all new tables while preserving existing data.

#### Step 2: Run Migration Script
```bash
mysql -u root -p db123locations < migrate_legacy_to_new.sql
```

This transforms and migrates your existing data to the new structure.

#### Step 3: Verification
```sql
-- Check project migration
SELECT p.project_code, p.project_name, COUNT(i.implementation_id) as impl_count
FROM projects p
LEFT JOIN implementations i ON i.project_id = p.project_id
GROUP BY p.project_id;

-- Check site creation
SELECT COUNT(*) FROM implementation_sites;

-- Check implementation migration
SELECT COUNT(*) FROM implementations;
```

#### Step 4: Manual Cleanup (Optional)
- Review `implementation_sites.site_name` and update as needed
- Associate sites with barangays if barangay data is available
- Add `implementation_code` values from remarks field patterns

### Post-Migration Tasks

1. **Create admin user**
   ```sql
   INSERT INTO users (username, password, full_name, email, role_id, is_active)
   VALUES ('admin', '$2y$10$...', 'System Administrator', 'admin@dict.gov.ph', 1, 1);
   ```

2. **Update foreign key references in application code**

3. **Test all CRUD operations**

4. **Archive old tables** (after confirming migration success)
   ```sql
   RENAME TABLE dict_projects TO _old_dict_projects;
   RENAME TABLE implementation TO _old_implementation;
   ```

---

## Query Examples

### Common Queries

#### 1. Get all implementations for a project with site details
```sql
SELECT 
    p.project_name,
    i.implementation_code,
    i.implementation_date,
    i.status,
    s.site_name,
    s.site_type,
    m.municipality_name,
    pr.province_name
FROM implementations i
JOIN projects p ON p.project_id = i.project_id
JOIN implementation_sites s ON s.site_id = i.site_id
JOIN municipalities m ON m.municipality_id = s.municipality_id
JOIN provinces pr ON pr.province_id = m.province_id
WHERE p.project_code = 'P003'  -- Free Wi-Fi
ORDER BY i.implementation_date DESC;
```

#### 2. Implementation summary by province
```sql
SELECT 
    pr.province_name,
    p.project_name,
    COUNT(i.implementation_id) as total_implementations,
    SUM(CASE WHEN i.status = 'Completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN i.status = 'Ongoing' THEN 1 ELSE 0 END) as ongoing,
    SUM(i.budget_allocated) as total_budget,
    SUM(i.actual_cost) as total_cost
FROM implementations i
JOIN projects p ON p.project_id = i.project_id
JOIN implementation_sites s ON s.site_id = i.site_id
JOIN municipalities m ON m.municipality_id = s.municipality_id
JOIN provinces pr ON pr.province_id = m.province_id
GROUP BY pr.province_id, p.project_id
ORDER BY pr.province_name, p.project_name;
```

#### 3. Find implementations within radius
```sql
SELECT 
    i.implementation_id,
    s.site_name,
    s.latitude,
    s.longitude,
    (
        6371 * acos(
            cos(radians(17.6)) * cos(radians(s.latitude)) *
            cos(radians(s.longitude) - radians(121.7)) +
            sin(radians(17.6)) * sin(radians(s.latitude))
        )
    ) AS distance_km
FROM implementations i
JOIN implementation_sites s ON s.site_id = i.site_id
HAVING distance_km < 50
ORDER BY distance_km;
```

#### 4. Equipment inventory report
```sql
SELECT 
    p.project_name,
    e.equipment_type,
    COUNT(*) as total_units,
    SUM(e.quantity) as total_quantity,
    SUM(CASE WHEN e.status = 'Active' THEN e.quantity ELSE 0 END) as active,
    SUM(CASE WHEN e.warranty_expiry < CURDATE() THEN 1 ELSE 0 END) as warranty_expired
FROM implementation_equipment e
JOIN implementations i ON i.implementation_id = e.implementation_id
JOIN projects p ON p.project_id = i.project_id
GROUP BY p.project_id, e.equipment_type
ORDER BY p.project_name, e.equipment_type;
```

#### 5. Project progress dashboard
```sql
SELECT 
    p.project_code,
    p.project_name,
    COUNT(i.implementation_id) as total_sites,
    AVG(i.progress_percentage) as avg_progress,
    SUM(CASE WHEN i.status = 'Completed' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN i.status = 'Delayed' THEN 1 ELSE 0 END) as delayed_count,
    SUM(i.budget_allocated) as total_budget,
    SUM(i.actual_cost) as total_spent,
    (SUM(i.actual_cost) / NULLIF(SUM(i.budget_allocated), 0) * 100) as budget_utilization
FROM projects p
LEFT JOIN implementations i ON i.project_id = p.project_id
WHERE p.status = 'Active'
GROUP BY p.project_id
ORDER BY p.project_name;
```

---

## Best Practices

### 1. Data Entry
- Always fill `site_id` before creating implementations
- Use `implementation_code` for external reference IDs
- Update `progress_percentage` regularly
- Set `actual_completion_date` when status changes to 'Completed'

### 2. Performance
- Use indexes effectively (already created in schema)
- Limit large queries with LIMIT/OFFSET for pagination
- Use date ranges in WHERE clauses for better performance
- Consider materialized views for complex reports

### 3. Data Integrity
- Never delete sites or projects if implementations exist
- Use soft deletes (`is_active = 0`) instead of DELETE
- Always use transactions for multi-table updates
- Validate coordinates before insertion

### 4. Security
- Hash passwords using bcrypt (PHP: `password_hash()`)
- Log sensitive operations in `user_activity_log`
- Use prepared statements to prevent SQL injection
- Implement role-based access control

### 5. Maintenance
- Regular backups (daily recommended)
- Archive old data annually
- Monitor table sizes and optimize as needed
- Review and clean up orphaned records

---

## Index Strategy

All performance-critical indexes are pre-created:

- **Primary Keys**: Auto-indexed on all tables
- **Foreign Keys**: Indexed for JOIN performance
- **Status Fields**: Indexed for filtering (e.g., `implementations.status`)
- **Date Fields**: Indexed for time-based queries
- **Coordinates**: Composite index for spatial queries
- **Unique Constraints**: Enforce data integrity

---

## Backup & Recovery

### Daily Backup Script
```bash
#!/bin/bash
BACKUP_DIR="/backups/db123locations"
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u root -p db123locations | gzip > "$BACKUP_DIR/backup_$DATE.sql.gz"
# Keep only last 30 days
find "$BACKUP_DIR" -name "backup_*.sql.gz" -mtime +30 -delete
```

### Recovery
```bash
gunzip < backup_20251022_120000.sql.gz | mysql -u root -p db123locations
```

---

## Schema Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2024-01-01 | Initial legacy schema |
| 2.0 | 2025-10-22 | Complete redesign with normalization |

---

## Support & Contact

For questions or issues with the database schema:
- Email: [your-email@dict.gov.ph]
- Internal Documentation: [wiki-link]
- Technical Lead: [name]

---

**Last Updated:** October 22, 2025  
**Document Version:** 1.0
