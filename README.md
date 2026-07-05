# Hospital Management System (HMS)

## Installation Steps

### 1. Start XAMPP
- Start Apache and MySQL from XAMPP Control Panel

### 2. Create Database
Open your browser and go to: **http://localhost/hms/setup_db.php**

This script will:
- Check if the database exists
- Create the admin user if needed
- Fix password hash issues
- Provide instructions if database needs to be created

### 3. If Database Doesn't Exist
If setup_db.php shows the database doesn't exist:

**Option A: Using phpMyAdmin**
1. Go to http://localhost/phpmyadmin
2. Click "Import" tab
3. Choose file: `database.sql` from the hms folder
4. Click "Go"
5. Return to http://localhost/hms/setup_db.php

**Option B: Using MySQL Command Line**
```bash
mysql -u root -p < database.sql
```
(When prompted for password, just press Enter if you haven't set a root password)

### 4. Login
After successful setup, go to: **http://localhost/hms/**

**Default Login Credentials:**
- Email: `admin@hms.local`
- Password: `Admin@1234`

## Troubleshooting

### "Database Connection Failed"
- Make sure MySQL is running in XAMPP
- Check that username is "root" and password is empty in `includes/db.php`

### "Invalid email or password"
- Run http://localhost/hms/setup_db.php to fix password hash
- Make sure you're using: `admin@hms.local` / `Admin@1234`

### "Table doesn't exist"
- Import the database.sql file through phpMyAdmin
- Or run the SQL commands manually

## File Structure
```
hms/
├── admin/
│   └── users/          # Staff management
├── assets/             # CSS, JS, Images
├── includes/           # Core files (db, auth, functions)
├── modules/
│   ├── auth/          # Login, logout
│   ├── appointments/  # (To be implemented)
│   ├── billing/       # (To be implemented)
│   ├── consultations/ # (To be implemented)
│   ├── patients/      # (To be implemented)
│   └── pharmacy/      # (To be implemented)
├── database.sql       # Database schema
├── setup_db.php       # Setup & diagnostics
└── index.php          # Entry point
```

## Features Implemented
✅ User authentication with role-based access
✅ Admin user management (CRUD)
✅ Role-based redirects
✅ Clean Tailwind CSS design
✅ Session management
✅ Password hashing with bcrypt

## User Roles
- **Admin**: Full system access, manages users
- **Receptionist**: Manages patients and appointments
- **Doctor**: Handles consultations
- **Pharmacist**: Manages pharmacy and prescriptions
- **Cashier**: Handles billing
