# Vehicle Inspection System

A comprehensive web-based vehicle inspection management system built with PHP, MySQL, and modern web technologies.

## Features

- **User Authentication**: Secure login system with role-based access (drivers, managers, admins)
- **Digital Inspection Forms**: Comprehensive vehicle inspection checklists
- **Photo Upload**: Upload and manage vehicle condition photos (up to 5 per inspection)
- **Review System**: Managers can review, approve, or reject inspections with comments
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Print Functionality**: Generate printable inspection reports
- **Search & Filter**: Filter inspections by status, date, and search terms
- **Database Management**: Secure data storage with transaction safety

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (vanilla)
- **Icons**: Font Awesome
- **Authentication**: Session-based with password hashing

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB)
- Web server (Apache/Nginx)
- File upload permissions
- Git (for cloning)

### Quick Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/FrankITsupport/Vehicle_inspection.git
   cd Vehicle_inspection
   ```

2. **Copy configuration templates:**
   ```bash
   cp config/config.example.php config/config.php
   cp config/database.example.php config/database.php
   ```

3. **Database Setup:**
   ```sql
   -- Create database and import schema
   mysql -u username -p database_name < database/schema.sql
   ```

4. **Configuration:**
   - Edit `config/config.php` with your database and email settings
   - Ensure `uploads/photos/` directory is writable (chmod 755)

5. **File Permissions:**
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/photos/
   ```

6. **Access the System:**
   - Open `auth/login.php` in your browser
   - Use the demo credentials below

### cPanel Deployment

For cPanel hosting, follow these additional steps:

1. **Upload files** to `public_html/` via FTP or File Manager
2. **Create database** in cPanel MySQL Databases
3. **Import schema** using phpMyAdmin in cPanel
4. **Update config.php** with cPanel database credentials
5. **Configure email** settings for your domain
6. **Test** at `yourdomain.com/auth/login.php`

## Demo Credentials

The system comes with pre-configured demo accounts:

- **Manager**: `manager1` / `password123`
- **Driver**: `driver1` / `password123`
- **Driver**: `driver2` / `password123`
- **Admin**: `admin` / `password123`

## User Roles

### Drivers/Inspectors
- Create new inspections
- Upload vehicle photos
- View their own inspection history
- Edit pending inspections

### Managers
- Review all inspections
- Approve or reject inspections with comments
- View comprehensive inspection reports
- Filter and search inspections
- Generate inspection summaries

### Admins
- All manager capabilities
- User management (create/edit users)
- System configuration
- Advanced reporting

## Usage Guide

### For Drivers

1. **Login** using your credentials
2. **Dashboard** shows your recent inspections and quick actions
3. **New Inspection** → Fill out the comprehensive form:
   - Basic vehicle information
   - Complete the inspection checklist
   - Upload vehicle photos (optional)
   - Add comments and defect reports
4. **Submit** the inspection for review

### For Managers

1. **Login** using manager credentials
2. **Dashboard** shows pending inspections that need review
3. **Inspections** → Review queue with filtering options:
   - Filter by status (pending, approved, rejected)
   - Search by vehicle, inspector, or comments
   - Filter by date range
4. **Review Process**:
   - Click "View" to see full inspection details
   - Use "Approve" or "Reject" buttons
   - Add review comments
   - Submit your decision

## File Structure

```
project/
├── auth/                   # Authentication files
│   ├── login.php          # Login page
│   ├── logout.php         # Logout handler
│   └── functions.php      # Auth functions
├── config/                # Configuration files
│   ├── config.php         # App configuration
│   └── database.php       # Database connection
├── dashboard.php          # Main dashboard
├── database/
│   └── schema.sql         # Database schema
├── includes/              # Shared files
│   ├── header.php         # Main header
│   └── footer.php         # Main footer
├── inspection/            # Inspection modules
│   ├── new.php           # Create inspection
│   ├── submit.php        # Process submission
│   └── view.php          # View inspection
├── manager/               # Manager modules
│   └── inspections.php   # Review inspections
├── assets/               # Static assets
│   ├── css/style.css     # Main stylesheet
│   └── js/              # JavaScript files
└── uploads/             # File uploads
    └── photos/          # Inspection photos
```

## Security Features

- **SQL Injection Protection**: All queries use prepared statements
- **XSS Protection**: All outputs are properly sanitized
- **File Upload Validation**: Type, size, and security checks
- **Session Security**: Secure session handling with timeout
- **Password Hashing**: Bcrypt password hashing
- **Role-Based Access**: Proper permission checking
- **CSRF Protection**: Form token validation

## Customization

### Adding New Inspection Items

Edit the `$inspectionItems` array in `inspection/new.php` and `inspection/submit.php`:

```php
$inspectionItems = [
    'new_item' => 'Description of new inspection item',
    // ... existing items
];
```

### Modifying User Roles

Update the `users` table and modify role checking in `auth/functions.php`:

```php
// Available roles: 'driver', 'manager', 'admin'
```

### Styling Customization

Main styles are in `assets/css/style.css`. CSS custom properties allow easy theme changes:

```css
:root {
    --primary-color: #your-color;
    --secondary-color: #your-color;
    /* ... other variables */
}
```

## Troubleshooting

### Database Connection Issues
- Check database credentials in `config/config.php`
- Ensure MySQL service is running
- Verify user has proper permissions

### Photo Upload Problems
- Check `uploads/photos/` directory permissions
- Verify PHP upload limits in php.ini
- Check file size limits

### Login Issues
- Clear browser cookies and cache
- Check session configuration in php.ini
- Verify password hashing is working

## Support

For technical support or feature requests, please check:
- Demo credentials are correct
- All file permissions are set properly
- Database is properly configured
- PHP version meets requirements (7.4+)

## License

This project is provided as-is for educational and commercial use.

---

**Version**: 1.0.0  
**Last Updated**: November 2024  
**Author**: Vehicle Inspection System Development Team