# Phase 3 Database Setup Instructions

## Quick Setup (Recommended)

### Option 1: Run Migration Script via Browser
1. Open your browser
2. Navigate to: `http://localhost/Qresto/fc25-manager/run_phase3_migrations.php`
3. The script will automatically create all Phase 3 tables
4. You should see success messages for each migration

### Option 2: Run via Command Line
```bash
cd C:\xampp\htdocs\Qresto\fc25-manager
php run_phase3_migrations.php
```

---

## Manual Setup (If Automatic Fails)

If the automatic migration fails, you can run the SQL files manually through phpMyAdmin:

### Step 1: Open phpMyAdmin
1. Go to `http://localhost/phpmyadmin`
2. Select the `fc25_manager` database

### Step 2: Run Migration Files (in order)

#### Migration 1: Match Preparation Hub
1. Click "SQL" tab
2. Open file: `database/migration_v10_match_preparation.sql`
3. Copy all contents
4. Paste into SQL window
5. Click "Go"

#### Migration 2: Player Development Tracker
1. Click "SQL" tab
2. Open file: `database/migration_v11_player_development.sql`
3. Copy all contents
4. Paste into SQL window
5. Click "Go"

#### Migration 3: Achievement System
1. Click "SQL" tab
2. Open file: `database/migration_v12_achievements.sql`
3. Copy all contents
4. Paste into SQL window
5. Click "Go"

---

## What Gets Created

### Migration v10 (Match Preparation)
- `opposition_profiles` table (70+ teams)
- `referees` table (25 referees)
- `match_preparation` table

### Migration v11 (Player Development)
- `player_development_log` table
- `player_loans` table
- `development_milestones` table

### Migration v12 (Achievements)
- `achievements` table (50+ achievements)
- `user_achievements` table
- `achievement_notifications` table

---

## Verification

After running migrations, verify tables exist:
```sql
SHOW TABLES LIKE 'opposition_profiles';
SHOW TABLES LIKE 'referees';
SHOW TABLES LIKE 'achievements';
SHOW TABLES LIKE 'player_development_log';
```

All should return results.

---

## Troubleshooting

**Error: "Table already exists"**
- This is fine! It means the table was already created
- The migration will skip it

**Error: "Unknown database"**
- Make sure you're connected to the `fc25_manager` database
- Check your database connection settings

**Error: "Access denied"**
- Check your database user has CREATE TABLE permissions
- Try running as root user in phpMyAdmin

---

## After Migration

Once migrations are complete, you can access:
- **Match Preparation Hub**: Match Day → Match Prep
- **Player Development**: Squad Management → Development  
- **Achievements**: Analytics → Achievements
