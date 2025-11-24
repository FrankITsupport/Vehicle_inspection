## 🚨 404 Error Troubleshooting Guide

### **Step 1: Start the PHP Server Correctly**

**Make sure you're in the right directory:**
```bash
cd c:/wamp64/www/inspection
php -S localhost:8080
```

**Or try different ports:**
```bash
php -S localhost:8000
php -S localhost:8080
php -S 127.0.0.1:8080
```

### **Step 2: Test Server Connection**

**Visit these URLs to test:**
- `http://localhost:8080/test.php` ← Test page (should work)
- `http://localhost:8080/demo_inspection_form.php` ← Demo form
- `http://localhost:8080/auth/login.php` ← Login page
- `http://localhost:8080/` ← Root (if index.php works)

### **Step 3: Alternative Solutions**

**Option A: Use Direct URLs**
- Demo Form: `http://localhost:8080/demo_inspection_form.php`
- Login Page: `http://localhost:8080/auth/login.php`
- Original Form: `http://localhost:8080/replica_inspection.html`

**Option B: Use Different Server**
```bash
# Start from inspection directory
cd c:/wamp64/www/inspection
python -m http.server 8080  # Python server
# or
npx serve . -l 8080         # Node.js serve
```

**Option C: Fix index.php Permission/Path**
```bash
# Make sure you're in the right directory
cd c:/wamp64/www/inspection
dir  # Should show index.php file
php -S localhost:8080
```

### **Step 4: Verify Files Exist**

**Check if these files are present:**
- ✅ `index.php` (main entry point)
- ✅ `auth/login.php` (login page)
- ✅ `demo_inspection_form.php` (demo form)
- ✅ `assets/css/style.css` (styles)

### **Step 5: Quick Test Commands**

```bash
# Navigate to project directory
cd c:/wamp64/www/inspection

# List files to verify
dir

# Start PHP server
php -S localhost:8080

# Then visit these URLs in browser:
# http://localhost:8080/test.php
# http://localhost:8080/demo_inspection_form.php
# http://localhost:8080/auth/login.php
```

### **If Still Getting 404:**

1. **Check PHP is installed:** `php --version`
2. **Try different port:** `php -S localhost:8000`
3. **Check directory:** Make sure you're in `c:/wamp64/www/inspection`
4. **Use test.php first:** `http://localhost:8080/test.php`

The 404 error means the server can't find the file, which usually means either the server isn't running or you're in the wrong directory.