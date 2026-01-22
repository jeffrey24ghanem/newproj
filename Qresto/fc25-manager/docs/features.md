# Feature Overview

FC25 Manager provides a suite of tools to track and analyze your football manager career.

## Core Modules

### 1. Dashboard (`dashboard.php`)
-   **Strategic Overview**: Real-time stats on win rate, squad size, and upcoming fixtures.
-   **Board Confidence**: Visual indicator of board satisfaction based on recent results.
-   **Manager Level**: Gamified progression system for the user.

### 2. Squad Management (`squad.php`)
-   **Roster View**: Detailed list of all players with positions, overall ratings, and form.
-   **Bench Calculation**: Proprietary algorithm calculates optimal bench players based on form and rating.
-   **Status Indicators**: Visual cues for player morale, form trends (🔥/❄️), and fitness.

### 3. Match Day (`matches.php` & `lineup.php`)
-   **Fixture List**: Calendar of past and future matches.
-   **Pitch View**: Interactive drag-and-drop style visual lineup builder.
    -   Supports multiple formations (4-3-3, 4-4-2, etc.).
    -   Dynamic compatibility checks for player positions.
-   **Post-Match Analysis**: Record results, scorers, and match events.

### 4. Performance Lab (`performance.php`)
-   **Deep Stats**: Track goals, assists, clean sheets, and match ratings per player.
-   **Form History**: Historical tracking of player form over the season.
-   **Manager Trust**: Dynamic metric that evolves based on player performance.

### 5. Transfer Hub (`transfers.php`)
-   **Scouting Network**: Manage transfer targets with detailed scouting reports.
-   **Scoring System**: Automated "Verdict" generation based on player age, potential, and value.
-   **Financials**: Track transfer fees and wage budgets.

### 6. Analytics (`stats.php`)
-   **Season Trends**: Visual graphs (if implemented) or data tables showing season progression.
-   **Positional Breakdown**: Analysis of goal contributions by position group (Defenders vs Attackers).
-   **Venue Analysis**: Home vs Away performance splits.

## Multi-Save Support
-   Manage multiple careers simultaneously from the Settings menu.
-   Switch between saves without losing data.
