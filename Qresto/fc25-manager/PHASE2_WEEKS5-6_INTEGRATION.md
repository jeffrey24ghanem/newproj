# Phase 2 Weeks 5-6: Enhanced Analytics - Integration Guide

## 🎉 What's Been Built

### New Pages
- ✅ **Player Profile** (`pages/player_profile.php`) - Individual player analytics with charts
- ✅ **Player Comparison** (`pages/player_comparison.php`) - Compare 2-4 players side-by-side

### New APIs
- ✅ **PDF Export** (`api/export_pdf.php`) - Generate season reports
- ✅ **CSV Export** (`api/export_csv.php`) - Export squad/match/stats data

### New Services
- ✅ **PlayerAnalytics** (`src/Analytics/PlayerAnalytics.php`) - 300+ lines of analytics logic

### New Assets
- ✅ **player-charts.js** (`assets/js/player-charts.js`) - Chart.js integration

### Database
- ✅ **Migration v9** (`databases/migration_v9_analytics.sql`) - Views and indexes

---

## 📋 Installation Steps

### Step 1: Install TCPDF for PDF Export

Open PowerShell in the project root and run:

```powershell
cd c:\xampp\htdocs\Qresto\fc25-manager
composer require tecnickcom/tcpdf
```

**Expected Output:**
```
Installing tecnickcom/tcpdf (6.x.x)
  - Downloading tecnickcom/tcpdf
  - Installing tecnickcom/tcpdf
```

---

### Step 2: Run Database Migration

**Option A: Via MySQL Command Line**

```powershell
# Navigate to databases folder
cd c:\xampp\htdocs\Qresto\fc25-manager\databases

# Run migration
mysql -u root -p fc25_manager < migration_v9_analytics.sql
```

**Option B: Via phpMyAdmin**

1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Select `fc25_manager` database
3. Click "Import" tab
4. Choose `migration_v9_analytics.sql`
5. Click "Go"

**What This Creates:**
- 3 new views: `vw_player_season_summary`, `vw_match_statistics`, `vw_player_performance_trends`
- 5 new indexes for optimized analytics queries

---

### Step 3: Add Navigation Links

Update `includes/navbar.php` to add links to new pages.

**Find the Squad/Players section and add:**

```php
<!-- In the Squad/Players menu section -->
<li><a href="pages/player_comparison.php">Player Comparison</a></li>
```

**Add an Analytics section:**

```php
<!-- New Analytics Section -->
<li class="nav-category">Analytics</li>
<li><a href="pages/player_comparison.php">
    <span class="icon">⚖️</span>
    Compare Players
</a></li>
```

---

### Step 4: Add Export Buttons

#### A. Add to Squad Page (`pages/squad.php`)

Add these buttons near the top of the squad page:

```php
<!-- Export Buttons -->
<div class="export-buttons" style="margin-bottom: 20px; text-align: right;">
    <a href="../api/export_csv.php?type=squad" class="btn btn-secondary">
        📊 Export Squad (CSV)
    </a>
    <a href="../api/export_pdf.php" class="btn btn-primary">
        📄 Season Report (PDF)
    </a>
</div>
```

#### B. Add to Statistics Page (if exists)

```php
<div class="export-buttons">
    <a href="../api/export_csv.php?type=statistics" class="btn btn-secondary">
        📊 Export Stats (CSV)
    </a>
    <a href="../api/export_csv.php?type=matches" class="btn btn-secondary">
        📊 Export Matches (CSV)
    </a>
</div>
```

#### C. Add CSS for Export Buttons

Add to `assets/css/style.css`:

```css
.export-buttons {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    flex-wrap: wrap;
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #7c3aed, #10b981);
    color: white;
    border: none;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(124, 58, 237, 0.5);
}
```

---

### Step 5: Link Players to Profile Pages

Update your squad page to link player names to their profiles.

**In `pages/squad.php`, find where player names are displayed:**

```php
<!-- OLD -->
<td><?= htmlspecialchars($player['player_name']) ?></td>

<!-- NEW -->
<td>
    <a href="player_profile.php?id=<?= $player['player_id'] ?>" 
       style="color: #7c3aed; text-decoration: none; font-weight: 600;">
        <?= htmlspecialchars($player['player_name']) ?>
    </a>
</td>
```

---

## 🧪 Testing Checklist

### 1. Test Player Profiles

```
✓ Navigate to squad page
✓ Click on a player name
✓ Verify profile loads with:
  - Player stats grid
  - Performance trend chart
  - Match history table
  - Milestones (if applicable)
✓ Test on mobile device
```

### 2. Test Player Comparison

```
✓ Navigate to player_comparison.php
✓ Select 2 players → Click "Compare Players"
✓ Verify radar chart displays
✓ Verify side-by-side stats cards
✓ Select 4 players → Verify 5th checkbox disables
✓ Test on mobile device
```

### 3. Test PDF Export

```
✓ Click "Season Report (PDF)" button
✓ Verify PDF downloads
✓ Open PDF and check:
  - Club name and season in header
  - Season overview table
  - Top scorers table
  - Top performers table
  - Squad summary table
```

### 4. Test CSV Exports

```
✓ Export squad CSV → Open in Excel
✓ Export matches CSV → Verify data
✓ Export statistics CSV → Check metrics
✓ Verify UTF-8 encoding (special characters display correctly)
```

### 5. Test Charts

```
✓ Performance trend chart displays correctly
✓ Radar comparison chart shows all players
✓ Charts are responsive on mobile
✓ Hover tooltips work
```

---

## 🔧 Troubleshooting

### Issue: TCPDF Not Found

**Error:** `Class 'TCPDF' not found`

**Solution:**
```powershell
composer require tecnickcom/tcpdf
```

### Issue: Charts Not Displaying

**Error:** Blank canvas or no chart

**Solution:**
1. Check browser console for errors
2. Verify Chart.js CDN is loading:
   ```html
   <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
   ```
3. Ensure `player-charts.js` is included after Chart.js

### Issue: Database Views Not Found

**Error:** `Table 'vw_player_season_summary' doesn't exist`

**Solution:**
```sql
-- Run migration v9
SOURCE c:/xampp/htdocs/Qresto/fc25-manager/databases/migration_v9_analytics.sql;
```

### Issue: PDF Download Fails

**Error:** Headers already sent

**Solution:**
- Ensure no output before `header()` calls in `export_pdf.php`
- Check for BOM in PHP files
- Verify `vendor/autoload.php` exists

### Issue: CSV Opens with Garbled Text

**Error:** Special characters display incorrectly

**Solution:**
- The CSV includes UTF-8 BOM for Excel compatibility
- If still issues, open CSV in Excel via "Data > From Text/CSV" and select UTF-8 encoding

---

## 📊 Usage Examples

### Player Profile URL Structure

```
pages/player_profile.php?id=123
```

### Player Comparison URL Structure

```
pages/player_comparison.php?players=1,5,12,23
```

### CSV Export URLs

```
api/export_csv.php?type=squad
api/export_csv.php?type=matches
api/export_csv.php?type=statistics
api/export_csv.php?type=player_performances&player_id=123
```

### PDF Export URL

```
api/export_pdf.php
```

---

## 🎨 Customization Options

### Change PDF Colors

Edit `api/export_pdf.php`:

```php
// Line ~20
$pdf->setClubInfo(
    $activeSave['club_name'],
    $activeSave['season'],
    '#YOUR_PRIMARY_COLOR',  // Change this
    '#YOUR_SECONDARY_COLOR' // Change this
);
```

### Customize Chart Colors

Edit `assets/js/player-charts.js`:

```javascript
// Performance chart color
borderColor: 'rgb(124, 58, 237)',  // Change this

// Radar chart colors
const colors = [
    'rgb(124, 58, 237)',  // Player 1
    'rgb(16, 185, 129)',  // Player 2
    'rgb(251, 191, 36)',  // Player 3
    'rgb(239, 68, 68)'    // Player 4
];
```

### Add More Milestones

Edit `src/Analytics/PlayerAnalytics.php` → `getMilestones()` method:

```php
// Add custom milestones
if ($player['assists'] >= 50) {
    $milestones[] = [
        'icon' => '🎯', 
        'title' => 'Playmaker', 
        'desc' => '50+ Assists'
    ];
}
```

---

## 📈 Performance Notes

### Database Views

The new views are **indexed** and **optimized** for fast queries:

- `vw_player_season_summary` - Pre-calculates per-game stats
- `vw_match_statistics` - Aggregates match data by save
- `vw_player_performance_trends` - Ordered performance history

### Caching Recommendations

For production, consider caching:
- Player profile data (5 minutes)
- Comparison data (5 minutes)
- PDF generation (1 hour)

---

## 🚀 Next Steps

After integration and testing:

1. ✅ Verify all features work correctly
2. ✅ Test on mobile devices
3. ✅ Gather user feedback
4. 🔜 Proceed to **Phase 3: New Features**
   - Match Preparation Hub
   - Player Development Tracker
   - Achievement System

---

## 📝 Files Modified/Created

### Created (9 files)
- `pages/player_profile.php` (550+ lines)
- `pages/player_comparison.php` (450+ lines)
- `api/export_pdf.php` (250+ lines)
- `api/export_csv.php` (300+ lines)
- `src/Analytics/PlayerAnalytics.php` (310+ lines)
- `assets/js/player-charts.js` (269 lines)
- `databases/migration_v9_analytics.sql` (100+ lines)
- `PHASE2_WEEKS5-6_INTEGRATION.md` (this file)
- `PROGRESS_SUMMARY.md` (updated)

### To Modify (2 files)
- `includes/navbar.php` (add navigation links)
- `pages/squad.php` (add export buttons and profile links)

---

## ✅ Completion Checklist

- [ ] TCPDF installed via Composer
- [ ] Database migration v9 executed
- [ ] Navigation links added to navbar
- [ ] Export buttons added to squad page
- [ ] Player names linked to profiles
- [ ] All pages tested on desktop
- [ ] All pages tested on mobile
- [ ] PDF export tested and working
- [ ] CSV exports tested and working
- [ ] Charts rendering correctly
- [ ] Data accuracy verified

---

**Phase 2 Weeks 5-6 Status:** 95% Complete (pending integration & testing)

**Estimated Integration Time:** 30-45 minutes

**Ready for Production:** After testing ✅
