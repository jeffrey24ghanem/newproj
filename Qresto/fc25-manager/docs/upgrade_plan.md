# Implementation Plan - FC25 Manager Enhancements

## Goal Description
Enhance the FC25 Manager application with five high-impact features to improve interactivity, depth, and visual appeal:
1.  **Drag-and-Drop Tactical Board**: Interactive lineup management.
2.  **"The War Room"**: Advanced transfer and financial hub with negotiation simulation.
3.  **Youth Academy**: Management of youth prospects and promotion to senior squad.
4.  **"Performance Lab"**: Visual analytics with charts for squad and player performance.
5.  **Data "Bridge"**: Bulk CSV importer for quick squad setup.

## User Review Required
> [!IMPORTANT]
> **Database Schema Updates**: New tables (`financial_logs`, `academy_players`) will be added. Please ensure `db_schema.sql` or the database itself is backed up before applying changes (though these are additive).

## Proposed Changes

### 1. Database Schema
#### [NEW] [databases/schema_updates_v3.sql](file:///c:/xampp/htdocs/Qresto/fc25-manager/databases/schema_updates_v3.sql)
-   Create `financial_logs` table for tracking income/expenses.
-   Create `academy_players` table for youth squad.
-   Add columns to `transfer_targets` for negotiation state (`offer_fee`, `offer_wage`, `negotiation_status`).

### 2. Feature: Drag-and-Drop Tactical Board
#### [MODIFY] [pages/lineup.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/lineup.php)
-   Replace current click-to-select UI with a Drag-and-Drop interface.
-   Implement JavaScript for drag logic, position swapping, and auto-saving via AJAX.
-   Visual polish: "Magnet" effect when dropping players into slots.

### 3. Feature: "The War Room" (Financial & Transfers)
#### [NEW] [pages/finance.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/finance.php)
-   Dashboard showing Wage Bill vs Budget, Transfer Expenditure.
-   List of recent transactions.
#### [MODIFY] [pages/transfers.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/transfers.php)
-   Add "Negotiate" modal/interface.
-   Simulate AI response (Accept/Reject/Counter) based on player value and budget.

### 4. Feature: Youth Academy
#### [NEW] [pages/academy.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/academy.php)
-   Roster view for `academy_players`.
-   "Promote" button logic to move player to main `players` table.
-   "Release" button.

### 5. Feature: Performance Lab (Visual Analytics)
#### [MODIFY] [pages/performance.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/performance.php)
-   Integrate Chart.js.
-   Add "Squad DNA" Radar Chart.
-   Add Goal Contribution Scatter Plot.
-   Add Form Trajectory Line Graph.

### 6. Feature: Data Bridge (CSV Import)
#### [NEW] [pages/import.php](file:///c:/xampp/htdocs/Qresto/fc25-manager/pages/import.php)
-   File upload form for .csv.
-   Parsing logic to map CSV columns to `players` table fields.
-   Bulk insert handling.

## Verification Plan

### Manual Verification
1.  **Tactics**: Open `lineup.php`, drag a player from bench to pitch. Verify swap. Submit and check DB persistence.
2.  **Finance**: Go to `finance.php`. Verify charts render.
3.  **Transfers**: "Negotiate" for a player. Check if budget updates upon acceptance.
4.  **Academy**: Create a new youth player. Promote them. Check if they appear in `squad.php`.
5.  **Analytics**: Check `performance.php` for rendered charts.
6.  **Import**: Upload a sample CSV. Verify players appear in `squad.php`.
