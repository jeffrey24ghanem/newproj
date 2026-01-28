# FC25 Manager - Elite Career Companion

> **The cinematic companion for the world's most detailed Career Mode journeys.**

A premium web application for tracking, analyzing, and optimizing your FC25 Career Mode experience with AI-powered insights and social sharing capabilities.

![Version](https://img.shields.io/badge/version-1.0.0-blue)
![PHP](https://img.shields.io/badge/PHP-8.0+-purple)
![License](https://img.shields.io/badge/license-MIT-green)

---

## ✨ Features

### 🎮 Core Management
- **Squad Management** - Track 25+ players with detailed stats, ratings, and development
- **Match Recording** - Log results, lineups, and performance data
- **Player Development** - Monitor growth, predict potential, track training focus
- **Trophy Cabinet** - Celebrate achievements and milestones

### 📊 Advanced Analytics
- **Performance Dashboards** - Visual charts and trend analysis
- **Player Comparison** - Side-by-side stat comparisons
- **Match Preparation** - Opposition analysis, referee profiles, tactical recommendations
- **Career Legend** - Historical season tracking and records

### 🤖 AI-Powered Insights
- **Google Gemini Integration** - Real AI analysis of your squad and form
- **Targeted Analysis** - Tactical, Transfer, Training, and General insights
- **Smart Recommendations** - Data-driven advice based on your actual performance

### 📸 Social Features
- **Lineup Generator** - Create shareable Starting XI graphics (Canvas-based)
- **Season Summary** - Generate beautiful infographic recaps
- **Multiple Formations** - 4-3-3, 4-4-2, 3-5-2 support

### 🏆 Gamification
- **50+ Achievements** - Unlock badges across multiple categories
- **Progress Tracking** - Monitor your managerial journey
- **Rarity System** - Common to Legendary achievements

---

## 🚀 Quick Start

### Requirements
- **PHP** 8.0 or higher
- **MySQL** 5.7 or higher
- **Web Server** (Apache/Nginx)
- **Composer** (optional, for dependencies)

### Installation

1. **Clone the repository**
```bash
git clone https://github.com/yourusername/fc25-manager.git
cd fc25-manager
```

2. **Configure database**
```bash
# Edit config/database.php with your credentials
DB_HOST=localhost
DB_NAME=fc25_manager
DB_USER=your_username
DB_PASS=your_password
```

3. **Import database schema**
- Open phpMyAdmin
- Create database `fc25_manager`
- Import all files from `database/` folder in order:
  - `schema.sql`
  - `migration_v*.sql` (in numerical order)

4. **Set permissions**
```bash
chmod 755 assets/
chmod 644 config/database.php
```

5. **Access the application**
```
http://localhost/fc25-manager/
```

---

## 📖 User Guide

### First Time Setup

1. **Register Account**
   - Click "INITIALIZE IDENTITY"
   - Enter username, email, password
   - Submit registration

2. **Select Your Club**
   - Choose league (Premier League, La Liga, etc.)
   - Select your team
   - Name your career save

3. **Start Managing**
   - Dashboard shows your overview
   - Add players via Squad page
   - Record matches via Matches page

### AI Insights Setup

1. **Get API Key**
   - Visit [Google AI Studio](https://aistudio.google.com/app/apikey)
   - Create free API key

2. **Configure**
   - Go to Settings → AI Config
   - Paste your API key
   - Select model (auto-detected)

3. **Generate Insights**
   - Navigate to Analytics → AI Assistant
   - Choose analysis type
   - Click "Ask Gemini"

### Social Sharing

1. **Lineup Generator**
   - Go to Main → Social Hub
   - Select formation
   - Customize players
   - Download PNG

2. **Season Recap**
   - Go to Main → Season Recap
   - View auto-generated summary
   - Download infographic

---

## 🏗️ Architecture

### Tech Stack
- **Backend:** PHP 8.0+ with PSR-4 autoloading
- **Database:** MySQL with optimized indexes
- **Frontend:** Vanilla JavaScript, HTML5 Canvas
- **Styling:** Custom CSS with Glassmorphism
- **AI:** Google Gemini API integration

### Project Structure
```
fc25-manager/
├── api/              # API endpoints
├── assets/           # CSS, JS, images
├── config/           # Configuration files
├── database/         # SQL migrations
├── includes/         # Shared PHP includes
├── pages/            # Application pages
└── src/              # PSR-4 classes
    ├── Achievement/  # Achievement system
    ├── Auth/         # Authentication
    ├── Insights/     # AI insights
    ├── Match/        # Match management
    ├── Player/       # Player management
    ├── Security/     # CSRF, rate limiting
    └── Settings/     # User settings
```

### Key Classes
- `PlayerRepository` - Player data access
- `MatchRepository` - Match data access
- `GeminiService` - AI API integration
- `AchievementEngine` - Achievement detection
- `PreparationService` - Match preparation logic

---

## 🔒 Security

- ✅ Password hashing (bcrypt, cost 12)
- ✅ CSRF protection on all forms
- ✅ SQL injection prevention (prepared statements)
- ✅ XSS protection (output escaping)
- ✅ Session security (regeneration, timeout)
- ✅ Rate limiting on login attempts

---

## 🎯 Performance

- **Page Load:** < 2 seconds
- **Database Queries:** < 100ms (20+ optimized indexes)
- **Lighthouse Score:** 90+
- **Mobile Responsive:** Full support

---

## 📝 Changelog

### Version 1.0.0 (2026-01-27)

**Phase 1: Foundation**
- Implemented password hashing and session security
- Refactored to PSR-4 architecture
- Added repository pattern

**Phase 2: Core Enhancements**
- Mobile responsive design
- Player profile pages
- CSV export functionality

**Phase 3: New Features**
- Match Preparation Hub
- Player Development Tracker
- Achievement System (50+ achievements)

**Phase 4: Advanced Features**
- Google Gemini AI integration
- Lineup Image Generator
- Season Summary Infographic

**Phase 5: Polish & Launch**
- Database optimization (20+ indexes)
- UI/UX audit and fixes
- Comprehensive documentation

---

## 🤝 Contributing

Contributions welcome! Please:
1. Fork the repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Open Pull Request

---

## 📄 License

MIT License - see LICENSE file for details

---

## 🙏 Acknowledgments

- Google Gemini API for AI capabilities
- FC25 community for inspiration
- Open source contributors

---

## 📧 Support

For issues or questions:
- Open an issue on GitHub
- Email: support@fc25manager.com
- Discord: [Join our community](#)

---

**Built with ⚽ for the beautiful game**
