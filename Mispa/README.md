# Mispa - PHP Discussion Platform

A fully functional, web discussion platform built with PHP 8.x, MySQL, and Tailwind CSS.

## Features

### User Authentication
- Secure registration and login system using `password_hash()`
- Session-based authentication
- User profile pages with karma tracking
- Bio and avatar support

### Communities (communities)
- Create and join topic-based communities
- Community stats (member count, post count)
- Community descriptions and branding
- Join/Leave functionality

### Posts
- Text and Link-based posts
- "Hot", "New", and "Top" sorting algorithms
- Full-text search capability
- Post deletion by author

### Voting System
- Real-time AJAX-based upvote/downvote
- Score calculation with user vote tracking
- Visual feedback for voted posts/comments

### Nested Commenting
- Threaded replies (replies to replies)
- Recursive PHP function for displaying deep conversations
- AJAX comment submission without page refresh
- Comment voting

### Search
- Search posts by keywords
- Search communities by name
- Full-text search using MySQL MATCH/AGAINST

### Security
- PDO with Prepared Statements (SQL Injection prevention)
- XSS protection via htmlspecialchars()
- CSRF token support
- Password hashing with bcrypt

## Visual Theme

- **Primary Colors:**
  - Background: #000000 (Black)
  - Cards/Containers: #1A1A1B (Dark Gray)
  - Primary Action/Accents: #FF4500 (Orange)
  
- **Typography:** Inter (Clean, sans-serif)
- **Layout:** Sticky navigation, central feed, right sidebar

## File Structure

```
mispa/
├── config/
│   └── db.php              # Database connection (PDO)
├── classes/
│   ├── User.php            # User authentication & management
│   ├── Community.php       # Community logic
│   ├── Post.php            # Post creation & retrieval
│   └── Comment.php         # Nested commenting system
├── includes/
│   ├── header.php          # Common header with navigation
│   ├── footer.php          # Common footer with sidebar
│   └── functions.php       # Helper functions
├── actions/
│   ├── vote.php            # AJAX vote handler (posts)
│   ├── comment-vote.php    # AJAX vote handler (comments)
│   ├── comment.php         # AJAX comment creation
│   ├── community-join.php  # Join/leave communities
│   ├── delete-post.php     # Post deletion
│   └── delete-comment.php  # Comment deletion
├── public/
│   ├── index.php           # Homepage feed
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   ├── logout.php          # Logout handler
│   ├── post.php            # Single post view with comments
│   ├── create-post.php     # Post creation form
│   ├── community.php       # Community page
│   ├── communities.php     # Community list
│   ├── create-community.php# Community creation
│   ├── profile.php         # User profile
│   ├── settings.php        # User settings
│   ├── search.php          # Search results
│   └── .htaccess           # Apache configuration
├── sql/
│   └── database.sql        # Database schema + sample data
└── README.md               # This file
```

## Installation

### Requirements
- PHP 8.0 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Apache with mod_rewrite enabled
- Composer (optional, for autoloading)

### Step 1: Clone/Download
```bash
cd /var/www/html
git clone <repository-url> mispa
cd mispa
```

### Step 2: Database Setup
1. Create a MySQL database:
```sql
CREATE DATABASE mispa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u root -p mispa < sql/database.sql
```

### Step 3: Configuration
Edit `config/db.php` with your database credentials:
```php
private const HOST = 'localhost';
private const DB_NAME = 'mispa';
private const USERNAME = 'root';
private const PASSWORD = 'your_password';
```

### Step 4: Web Server Configuration

#### Apache
Ensure `mod_rewrite` is enabled:
```bash
sudo a2enmod rewrite
sudo service apache2 restart
```

Set the document root to the `public` folder:
```apache
DocumentRoot /var/www/html/mispa/public
<Directory /var/www/html/mispa/public>
    AllowOverride All
    Require all granted
</Directory>
```

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/html/mispa/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Step 5: Permissions
```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/html/mispa
sudo chmod -R 755 /var/www/html/mispa
```

### Step 6: Access
Open your browser and navigate to:
```
http://localhost/mispa/public/
```

## Demo Credentials

The database comes pre-populated with sample data:

| Username | Password    | Role       |
|----------|-------------|------------|
| admin    | password123 | Admin      |
| johndoe  | password123 | User       |
| sarahsmith| password123| User       |
| techguru | password123 | User       |
| gamingfan| password123 | User       |

## Database Schema

### Tables

#### users
- `id` (PK)
- `username` (unique)
- `email` (unique)
- `password_hash`
- `avatar_url`
- `bio`
- `karma`
- `created_at`
- `updated_at`

#### communities
- `id` (PK)
- `name` (unique)
- `description`
- `icon_url`
- `banner_url`
- `creator_id` (FK)
- `member_count`
- `created_at`

#### community_members
- `id` (PK)
- `user_id` (FK)
- `community_id` (FK)
- `joined_at`

#### posts
- `id` (PK)
- `user_id` (FK)
- `community_id` (FK)
- `title`
- `content`
- `link_url`
- `post_type` (text/link)
- `score`
- `comment_count`
- `created_at`
- `updated_at`

#### comments
- `id` (PK)
- `user_id` (FK)
- `post_id` (FK)
- `parent_id` (FK, self-referencing for nesting)
- `content`
- `score`
- `created_at`
- `updated_at`

#### votes
- `id` (PK)
- `user_id` (FK)
- `post_id` (FK, nullable)
- `comment_id` (FK, nullable)
- `vote_type` (1 or -1)
- `created_at`

## Key Features Explained

### Voting System
The voting system uses a separate `votes` table to track user votes, preventing double-voting and allowing vote changes:

```php
// Check if user has voted
$stmt = $db->prepare("SELECT vote_type FROM votes WHERE user_id = ? AND post_id = ?");

// Update post score
$stmt = $db->prepare("UPDATE posts SET score = score + ? WHERE id = ?");
```

### Nested Comments
Comments use a `parent_id` column for self-referencing, enabling infinite nesting:

```php
// Get top-level comments
SELECT * FROM comments WHERE post_id = ? AND parent_id IS NULL

// Get replies
SELECT * FROM comments WHERE parent_id = ?
```

The recursive `renderComment()` function builds the tree structure.

### "Hot" Algorithm
The hot sorting algorithm balances recency and votes:

```sql
ORDER BY ((score * 10) / (TIMESTAMPDIFF(HOUR, created_at, NOW()) + 2)) DESC
```

This gives newer posts with high scores priority while still surfacing older popular content.

## Security Measures

1. **SQL Injection Prevention:** All database queries use PDO prepared statements
2. **XSS Prevention:** All output uses `htmlspecialchars()`
3. **Password Security:** Bcrypt hashing with cost factor 12
4. **CSRF Protection:** Token generation and validation ready to implement
5. **Session Security:** Secure session configuration

## API Endpoints (AJAX)

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/actions/vote.php` | POST | Vote on posts |
| `/actions/comment-vote.php` | POST | Vote on comments |
| `/actions/comment.php` | POST | Create comment |
| `/actions/community-join.php` | POST | Join/leave community |

## Customization

### Changing Colors
Edit the Tailwind config in `includes/header.php`:
```javascript
colors: {
    mispa: {
        orange: '#FF4500',
        dark: '#1A1A1B',
        darker: '#000000',
        // ...
    }
}
```

### Adding New Features
The OOP structure makes it easy to extend:
1. Add methods to existing classes
2. Create new classes in `/classes/`
3. Add corresponding action handlers in `/actions/`

## Troubleshooting

### Database Connection Error
- Verify credentials in `config/db.php`
- Ensure MySQL is running
- Check database exists

### 404 Errors
- Ensure `mod_rewrite` is enabled
- Check `.htaccess` is present in `public/`
- Verify Apache AllowOverride is set to All

### Permission Denied
- Check file ownership (`www-data` for Apache)
- Ensure proper read permissions

## License

This project is open source and available under the MIT License.

## Credits

Built with:
- PHP 8.x
- MySQL
- Tailwind CSS
- Inter Font
- Heroicons

---

**Happy Coding!** 🚀








