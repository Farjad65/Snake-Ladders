# 🐍🪜 Snakes & Ladders - Modern Edition

A modern web-based implementation of the classic Snakes & Ladders board game with HTML5, JavaScript, CSS3, and PHP backend support.

## ✨ Features

### 🎮 Core Gameplay
- **Configurable Board Sizes**: 5x5 (25), 10x10 (100), 14x14 (200) cells
- **Multiple Dice Options**: 1-3 dice with realistic probability
- **Smart Game Logic**: Exact roll to finish, extra turns on max roll
- **Animated Movement**: Smooth player movement and dice rolling animations

### 🎯 Game Modes
- **Local Multiplayer**: 2-6 players on same device
- **AI Opponents**: Easy, Medium, Hard difficulty levels
- **Online Multiplayer**: Coming soon with WebSocket support

### 🎨 Modern UI/UX
- **Responsive Design**: Mobile-first, works on all devices
- **Smooth Animations**: CSS3 transitions and JavaScript animations
- **Touch-Friendly**: Optimized for mobile and tablet play
- **Dark Mode Support**: Automatic dark/light theme detection
- **Accessibility**: Screen reader support, keyboard controls

### 📊 Statistics & Progression
- **Player Profiles**: Track games, wins, statistics
- **Achievement System**: Unlock badges and rewards
- **Leaderboards**: Global and local rankings
- **Game History**: Detailed match records
- **Gamification System**: XP, levels, coins, and gems
- **Daily Quests**: Rotating challenges with rewards
- **Power-ups**: Special abilities using in-game currency

### 🛠️ Technical Features
- **HTML5 Canvas**: High-performance board rendering
- **PHP Backend**: RESTful API with MySQL database
- **XAMPP Compatible**: Easy local development setup
- **Progressive Enhancement**: Works without JavaScript (basic mode)

## 🚀 Quick Start

### Prerequisites
- **XAMPP** (Apache + MySQL + PHP)
- Modern web browser
- Text editor (optional, for customization)

### Installation

1. **Download and Install XAMPP**
   ```
   Download from: https://www.apachefriends.org/
   Install and start Apache + MySQL services
   ```

2. **Setup Project**
   ```bash
   # Copy all files to XAMPP htdocs directory
   # Example: C:\xampp\htdocs\snakes-ladders\
   ```

3. **Initialize Database**
   ```
   Open browser and navigate to:
   http://localhost/snakes-ladders/setup_database.php
   
   This will create the database and tables automatically
   ```

4. **Start Playing**
   ```
   Open: http://localhost/snakes-ladders/index.html
   ```

## 🎮 How to Play

### Basic Rules
1. **Objective**: Be the first player to reach the final cell
2. **Movement**: Roll dice and move forward by the total
3. **Snakes**: Slide down if you land on a snake's head
4. **Ladders**: Climb up if you land on a ladder's bottom
5. **Winning**: Reach or exceed the final cell number

### Game Setup
1. Choose board size (25, 100, or 200 cells)
2. Select number of dice (1-3)
3. Pick number of players (2-6)
4. Choose game mode (Local, vs AI, Online)
5. Click "Start Game"

### Controls
- **Desktop**: Click "Roll Dice" button, Spacebar to roll, ESC to pause, A for achievements
- **Mobile**: Tap "Roll Dice" button, mobile control panel at bottom
- **Keyboard**: Spacebar to roll dice, ESC to pause, A to open achievements
- **Touch**: Haptic feedback on supported devices

## 🏗️ Project Structure

```
snakes-ladders/
├── index.html              # Main game interface
├── test-gamification.html  # Gamification testing interface
├── setup_database.php      # Database initialization
├── README.md              # This file
├── css/
│   ├── style.css          # Main styles
│   └── responsive.css     # Mobile/responsive styles
├── js/
│   ├── main.js           # Application controller
│   ├── game.js           # Game logic and state
│   ├── simple-board.js   # Board rendering and management
│   ├── gamification.js   # XP, achievements, quests system
│   ├── player.js         # Player management and AI
│   ├── dice.js           # Dice engine and animations
│   ├── effects.js        # Visual effects and animations
│   └── ui.js             # User interface management
└── php/
    ├── config.php        # Database configuration
    └── api.php           # RESTful API endpoints
```

## 🔧 Configuration

### Database Settings
Edit `php/config.php` to customize database connection:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'snakes_ladders');
```

### Game Settings
Modify game constants in `php/config.php`:

```php
define('MAX_PLAYERS', 6);
define('DEFAULT_BOARD_SIZE', 100);
```

## 🎯 API Endpoints

### Users
- `GET /php/api.php/users` - List all users
- `POST /php/api.php/users` - Create new user
- `GET /php/api.php/users/{id}` - Get user details
- `POST /php/api.php/login` - User login
- `POST /php/api.php/guest` - Create guest user

### Games
- `GET /php/api.php/games` - List recent games
- `POST /php/api.php/games` - Create new game
- `PUT /php/api.php/games/{id}` - Update game (finish, stats)
- `GET /php/api.php/games/{id}` - Get game details

### Statistics
- `GET /php/api.php/leaderboard` - Global leaderboard
- `GET /php/api.php/statistics/{userId}` - User statistics
- `GET /php/api.php/achievements` - All achievements
- `GET /php/api.php/achievements/{userId}` - User achievements

## 🎨 Customization

### Board Themes
Add new themes by modifying the CSS color variables:

```css
:root {
  --board-light: #f7fafc;
  --board-dark: #e2e8f0;
  --snake-color: #e53e3e;
  --ladder-color: #38a169;
}
```

### Player Colors
Customize player colors in `js/game.js`:

```javascript
const colors = ['#e53e3e', '#3182ce', '#38a169', '#d69e2e'];
```

### Board Layouts
Modify snake and ladder generation in `js/board.js`:

```javascript
// Adjust snake/ladder density
const snakeCount = Math.floor(totalCells / 20);
const ladderCount = Math.floor(totalCells / 25);
```

## 🐛 Troubleshooting

### Common Issues

**Database Connection Failed**
- Ensure XAMPP MySQL is running
- Check database credentials in `php/config.php`
- Run `setup_database.php` to initialize

**Game Not Loading**
- Check browser console for JavaScript errors
- Ensure all files are in correct directory structure
- Verify Apache is serving files correctly

**Mobile Display Issues**
- Clear browser cache
- Check viewport meta tag is present
- Test in different browsers

**API Errors**
- Check PHP error logs in XAMPP
- Verify API endpoints are accessible
- Test with browser developer tools

### Performance Tips
- Use smaller board sizes on mobile devices
- Reduce animation duration for slower devices
- Enable hardware acceleration in browser settings

## 🚀 Future Enhancements

### Planned Features
- **Online Multiplayer**: Real-time WebSocket gameplay
- **Tournament Mode**: Bracket-style competitions
- **Custom Boards**: User-created board layouts
- **Power-ups**: Special abilities and items
- **Replay System**: Watch previous games
- **PWA Support**: Installable web app
- **Social Features**: Friend lists, chat, sharing

### Technical Improvements
- **WebSocket Integration**: Real-time multiplayer
- **Service Worker**: Offline gameplay support
- **WebGL Rendering**: Enhanced graphics performance
- **Voice Commands**: Accessibility improvements
- **Gesture Controls**: Advanced mobile interactions

## 📄 License

This project is open source and available under the MIT License.

## 🤝 Contributing

Contributions are welcome! Please feel free to submit pull requests or open issues for bugs and feature requests.

### Development Setup
1. Fork the repository
2. Set up local XAMPP environment
3. Make your changes
4. Test thoroughly on multiple devices
5. Submit pull request with description

## 📞 Support

For support and questions:
- Check the troubleshooting section above
- Review browser console for error messages
- Ensure XAMPP services are running properly

---

**Enjoy playing Snakes & Ladders! 🎮**
