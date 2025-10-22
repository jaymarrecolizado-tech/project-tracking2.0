# DICT Project Tracking System

A comprehensive web-based project tracking system with interactive maps, CSV import capabilities, and real-time data visualization.

## 🚀 Features

- **Interactive Dashboard** - Real-time statistics and project overview
- **Map Visualization** - Leaflet-based geographic visualization of implementations
- **CSV Import/Export** - Bulk import implementations via CSV files
- **Project Management** - Track multiple projects across locations
- **Status Tracking** - Monitor Planned, Ongoing, Completed, and Delayed implementations
- **User Authentication** - Secure login with time-based passwords
- **Responsive Design** - Works on desktop, tablet, and mobile devices

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser with JavaScript enabled

## 🛠️ Installation

### 1. Clone or Download

```bash
git clone <repository-url>
cd new-pt
```

### 2. Configure Environment

Copy `.env.example` to `.env` and configure your settings:

```bash
cp .env.example .env
```

Edit `.env`:
```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=your_password
DB_NAME=db123locations
APP_NAME="DICT Project Tracking"
SITE_URL=http://localhost/new-pt
```

### 3. Database Setup

Import the SQL file or run setup:

```bash
# Access via browser
http://localhost/new-pt/setup.php
```

Or import manually:
```bash
mysql -u root -p < 127_0_0_1.sql
```

### 4. File Permissions (Linux/Mac)

```bash
chmod 755 includes/
chmod 644 includes/*.php
chmod 777 uploads/  # If using file uploads
```

## 📂 Project Structure

```
new-pt/
├── api/                    # API endpoints
│   └── get_municipalities.php
├── assets/                 # Images, logos
│   └── logo.svg
├── css/                    # Stylesheets
│   └── style.css
├── includes/               # Core files
│   ├── config.php         # Database configuration
│   ├── config.new.php     # Enhanced config with .env support
│   ├── functions.php      # Helper functions
│   ├── navbar.php         # Navigation bar
│   └── sidebar.php        # Sidebar navigation
├── index.php              # Dashboard
├── login.php              # User authentication
├── implementations.php    # View all implementations
├── add_implementation.php # Add new implementation
├── edit_implementation.php# Edit implementation
├── import_implementations.php  # CSV import
├── download_template.php  # CSV template download
└── README.md              # This file
```

## 🎯 Usage

### Adding Implementations

1. Click "Add Implementation" in sidebar
2. Fill in project details
3. Click on map to set coordinates
4. Save implementation

### Bulk Import via CSV

1. Navigate to "Import CSV/Excel" in sidebar
2. Download the CSV template
3. Fill in your data following the format:
   - project_name
   - province_name
   - municipality_name
   - implementation_date (YYYY-MM-DD)
   - latitude
   - longitude
   - status (Planned/Ongoing/Completed/Delayed)
   - remarks
4. Upload your CSV file
5. Review import results

### Filtering Data

Use the filter panel on dashboard:
- Filter by project
- Filter by province/municipality
- Filter by status
- Map updates automatically

## 🔒 Security

### Default Login

Username: `admin`  
Password: Time-based (format: `dictHHMMr2`)

Example: At 2:30 PM (14:30), password is `dict1430r2`

**Important:** Change the password generation logic in `includes/functions.php` for production use.

## 🎨 Customization

### Styling

Edit `css/style.css` for visual customization. The system uses CSS variables:

```css
:root {
    --primary-color: #0d6efd;
    --secondary-color: #6c757d;
    --success-color: #198754;
    /* ... */
}
```

### Map Configuration

Edit map settings in individual PHP files:

```javascript
// Default center (Philippines)
const map = L.map('map').setView([17.0, 121.0], 7);
```

## 🐛 Troubleshooting

### Database Connection Issues

1. Check `.env` or `includes/config.php` settings
2. Verify MySQL service is running
3. Ensure database user has proper permissions

### CSV Import Failing

1. Verify CSV format matches template
2. Check project/municipality names match database exactly
3. Ensure date format is YYYY-MM-DD
4. Verify coordinate values are valid numbers

### Map Not Loading

1. Check internet connection (map tiles from OpenStreetMap)
2. Verify JavaScript console for errors
3. Ensure Leaflet CSS/JS files are loading

## 📊 Database Schema

### Main Tables

- `dict_projects` - Project definitions
- `provinces` - Philippine provinces
- `municipalities` - Municipalities per province
- `implementation` - Implementation records
- `users` - System users

## 🔄 Updates & Maintenance

### Backup Database

```bash
mysqldump -u root -p db123locations > backup_$(date +%Y%m%d).sql
```

### Update Project

```bash
git pull origin main
# Check for database migration requirements
```

## 📞 Support

For issues or questions:
- Check documentation
- Review error logs: `error_log` file in root directory
- Contact system administrator

## 📝 License

[Your License Here]

## 👥 Contributors

- DICT Development Team

---

**Version:** 2.0  
**Last Updated:** October 2025
