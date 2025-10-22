# Import/Export Guide for Implementation Data

## ✅ System Status
All import and export functionality is **WORKING** and updated for the new database schema.

---

## 📥 Importing Implementation Data

### Step 1: Download Template
1. Go to: `http://localhost/new-pt/import_implementations.php`
2. Click **"Download CSV Template"** button
3. Open the downloaded `implementation_template.csv` file

### Step 2: Prepare Your Data

#### CSV Format (9 columns):
```
project_name,province_name,municipality_name,implementation_date,latitude,longitude,status,remarks,site_name
```

#### Column Details:

| Column | Required | Format | Example | Notes |
|--------|----------|--------|---------|-------|
| **project_name** | ✅ Yes | Text | Free Wi-Fi for All | Must match exact project name in database |
| **province_name** | ✅ Yes | Text | Ilocos Norte | Used for reference, must match database |
| **municipality_name** | ✅ Yes | Text | Laoag City | Must match exact municipality name |
| **implementation_date** | ✅ Yes | YYYY-MM-DD | 2025-01-15 | ISO date format |
| **latitude** | ✅ Yes | Decimal | 18.1969 | Latitude coordinate |
| **longitude** | ✅ Yes | Decimal | 120.5937 | Longitude coordinate |
| **status** | ✅ Yes | Text | Ongoing | Options: Planned, Ongoing, Completed, Delayed |
| **remarks** | ❌ No | Text | Sample remarks | Optional notes/description |
| **site_name** | ❌ No | Text | Municipal Hall | Optional site name (auto-generated if empty) |

#### Sample Data:
```csv
project_name,province_name,municipality_name,implementation_date,latitude,longitude,status,remarks,site_name
Free Wi-Fi for All,Ilocos Norte,Laoag City,2025-01-15,18.1969,120.5937,Ongoing,First implementation,Municipal Hall
Digital Literacy Training,Ilocos Sur,Vigan City,2025-02-20,17.5747,120.3869,Planned,Training center,Vigan Elementary School
Tech4ED,La Union,San Fernando City,2025-03-10,16.6163,120.3170,Completed,Tech hub,City Library
```

### Step 3: Upload CSV
1. In the import page, click **"Choose File"**
2. Select your prepared CSV file
3. Click **"Import Data"** button
4. Review the results:
   - ✅ Success count
   - ❌ Error count (with details)

### Important Notes:
- **First row must be the header** (column names)
- Project and municipality names must **exactly match** database entries
- If site_name is empty, system auto-generates: `Site_[unique_id]`
- Duplicate sites (same coordinates) are automatically detected
- Invalid rows will be skipped with error messages

---

## 📤 Exporting Implementation Data

### Quick Export:
1. Go to: `http://localhost/new-pt/export_implementations.php`
2. File downloads automatically: `implementations_export_YYYY-MM-DD.csv`

### Export Contains:
- Implementation ID
- Project Name
- Province
- Municipality
- **Site Name** (new field!)
- Implementation Date
- Latitude
- Longitude
- Status
- Remarks

### Use Cases:
- **Backup** your data
- **Share** with stakeholders
- **Analyze** in Excel/Sheets
- **Re-import** after modifications
- **Generate reports**

---

## 🔄 Site Management (New Feature)

### Automatic Site Creation:
When importing implementations, the system:
1. Checks if a site exists at the same coordinates (±0.0001 degrees)
2. If found → Links implementation to existing site
3. If not found → Creates new site with provided name

### Benefits:
- **No duplicate sites** with same coordinates
- **Multiple implementations** can share one site
- **Better data organization**
- **Accurate mapping**

### Site Naming:
- Provide descriptive names: "Laoag City Hall", "Batac Elementary School"
- Leave empty for auto-generated names: "Site_67890abcde"
- Can edit site names later through implementation edit form

---

## 🔍 Validation Rules

### Import Validation:
✅ **Pass:** Valid project and municipality names
✅ **Pass:** Valid date format (YYYY-MM-DD)
✅ **Pass:** Numeric coordinates
✅ **Pass:** Valid status value

❌ **Fail:** Project not found in database
❌ **Fail:** Municipality not found
❌ **Fail:** Invalid date format
❌ **Fail:** Missing required fields

### Error Handling:
- Invalid rows are **skipped**
- Valid rows are **imported**
- Detailed error report shown after import
- Check error messages to fix CSV data

---

## 📋 Pre-Import Checklist

Before importing data, ensure:

### 1. Projects Exist
```sql
SELECT * FROM projects;
```
- Run `setup.php` to create sample projects, or
- Add projects manually through admin interface

### 2. Provinces & Municipalities Exist
```sql
SELECT p.province_name, m.municipality_name 
FROM provinces p 
JOIN municipalities m ON p.province_id = m.province_id;
```
- These should already exist from database setup
- Run `setup.php` if they're missing

### 3. CSV File is Properly Formatted
- UTF-8 encoding (use BOM for Excel compatibility)
- Comma-separated values
- Header row present
- No extra columns or formatting

---

## 🛠️ Troubleshooting

### Problem: "Project not found"
**Solution:** 
- Check exact spelling and capitalization
- View available projects at: `http://localhost/new-pt/projects.php`
- Or query database: `SELECT project_name FROM projects;`

### Problem: "Municipality not found"
**Solution:**
- Verify municipality name spelling
- Check it exists in database
- Run `setup.php` to populate sample municipalities

### Problem: Import says "0 successful"
**Solution:**
- Check CSV format (ensure header row exists)
- Verify file encoding is UTF-8
- Check for extra spaces in names
- Review error messages for specific issues

### Problem: Coordinates not showing on map
**Solution:**
- Verify latitude/longitude are numeric
- Check coordinate range (Philippines: ~5-20°N, 116-127°E)
- Ensure no extra characters or spaces

---

## 💡 Tips & Best Practices

### Data Preparation:
1. **Use the template** - Download and modify rather than creating from scratch
2. **Test with small batch** - Import 5-10 rows first to validate
3. **Backup first** - Export existing data before large imports
4. **Clean data** - Remove extra spaces, fix typos before import
5. **Consistent naming** - Use same format for all site names

### Site Naming Convention:
- **Government offices:** "City Hall", "Municipal Hall", "Barangay Hall"
- **Schools:** "School Name + Type", e.g., "Batac Elementary School"
- **Public areas:** "Plaza Name + Municipality", e.g., "Laoag City Plaza"
- **Specific locations:** "Street + Barangay", e.g., "Rizal St., Brgy. 1"

### Performance:
- Import batches of **100-500 rows** at a time
- For large datasets (>1000 rows), split into multiple files
- Monitor import results for each batch

---

## 📊 CSV Import Template

Download at: `http://localhost/new-pt/download_template.php`

The template includes:
- ✅ Correct header row
- ✅ Sample data with proper formatting
- ✅ All required columns
- ✅ Example site names

**Modify the template** with your actual data and import!

---

## 🔗 Related Files

- `import_implementations.php` - Import interface
- `export_implementations.php` - Export functionality
- `download_template.php` - Template generator
- `includes/functions.php` - Import/export logic

---

## 📞 Support

If you encounter issues:
1. Check error messages in import results
2. Verify CSV format against template
3. Review `MIGRATION_SUMMARY.md` for database structure
4. Ensure all referenced projects/municipalities exist

---

**Last Updated:** 2025-10-22
**System Version:** 2.0
**Database:** new_projt_db
