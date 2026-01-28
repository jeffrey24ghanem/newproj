# Login API Debug Guide

## Issue
Login returns: `Uncaught SyntaxError: Unexpected token '<'` - PHP error instead of JSON

## Diagnostic Steps

### 1. Test API Components
Navigate to: `http://localhost/fc25-manager/test_login_api.php`

This will test:
- Bootstrap loading
- Database connection
- Security classes
- Auth classes
- Required tables

### 2. Test Simple Login (No CSRF)
Use browser console on index.php:
```javascript
fetch('api/login_test.php', {
    method: 'POST',
    body: new FormData(Object.assign(document.createElement('form'), {
        username: {value: 'your_username'},
        password: {value: 'your_password'}
    }))
}).then(r => r.text()).then(console.log)
```

### 3. Check PHP Error Log
Location: `c:\xampp\apache\logs\error.log`

### 4. Common Causes
- ✓ Session not started (fixed in bootstrap.php)
- ✓ Missing tables (run migrations)
- ✓ Wrong password column name (fixed to password_hash)
- ? PHP fatal error in classes
- ? CSRF token mismatch

### 5. Updated JavaScript
- ✓ Added error handling for non-JSON responses
- ✓ Console logging for debugging
- ✓ Better error messages

## Next Steps
1. Open browser console (F12)
2. Try to login
3. Check console for actual error message
4. Report the full error shown
