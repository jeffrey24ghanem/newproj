# Quick Database Setup - Phase 3

## ⚡ Run These SQL Files in phpMyAdmin (IN ORDER)

### Step 1: Create Tables
Run these 5 files **one at a time** in phpMyAdmin:

1. **migration_v10_part1_tables.sql** - Creates opposition_profiles table
2. **migration_v10_part2_referees.sql** - Creates referees table  
3. **migration_v10_part3_match_prep.sql** - Creates match_preparation table
4. **migration_v11_player_development.sql** - Creates development tables
5. **migration_v12_achievements.sql** - Creates achievements tables
6. **migration_v13_match_details.sql** - Adds match detail columns

### Step 2: Add Team Data
After tables are created, run the ORIGINAL **migration_v10_match_preparation.sql** file.
- This will populate 70+ teams and 25 referees
- Skip any "table already exists" errors (that's fine!)

---

## 📝 How to Run in phpMyAdmin

1. Go to `http://localhost/phpmyadmin`
2. Click on `fc25_manager` database (left sidebar)
3. Click "SQL" tab (top menu)
4. Click "Choose File" and select the SQL file
5. Click "Go"
6. Repeat for each file

---

## ✅ Quick Check

After running all migrations, verify:
```sql
SELECT COUNT(*) FROM opposition_profiles;  -- Should be 70+
SELECT COUNT(*) FROM referees;             -- Should be 25
SELECT COUNT(*) FROM achievements;         -- Should be 50+
```

---

## 🎯 What You Get

- **70+ teams** across 5 major leagues
- **25 referees** with detailed profiles
- **50+ achievements** ready to unlock
- **Player development** tracking
- **Match preparation** system
- **Enhanced match details** editor
