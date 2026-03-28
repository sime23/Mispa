# Admin Dashboard & Moderator Tools

This document describes the admin and moderator features added to the Mispa platform.

## Database Schema Updates

Run the SQL file to add the new tables and columns:

```bash
mysql -u root -p mispa < sql/admin_schema.sql
```

### New Tables

1. **reports** - Stores user reports for posts/comments
   - `id`, `reporter_id`, `post_id`, `comment_id`, `reason`, `details`, `status`, `resolved_by`, `resolved_at`

2. **site_settings** - Global configuration storage
   - `setting_key`, `setting_value`, `setting_type`, `description`, `updated_at`

3. **audit_logs** - Tracks all admin/moderator actions
   - `user_id`, `action`, `target_type`, `target_id`, `old_value`, `new_value`, `ip_address`, `created_at`

4. **user_warnings** - Stores warnings issued to users

### Updated Tables

**users** table now includes:
- `role` (ENUM: 'user', 'moderator', 'admin')
- `is_banned` (TINYINT)
- `banned_at` (TIMESTAMP)
- `banned_reason` (TEXT)

## Setting Yourself as Admin

**IMPORTANT:** Before accessing the admin panel, you must set your account as admin:

```sql
UPDATE users SET role = 'admin' WHERE username = 'your_username';
```

## Admin Dashboard

### Access
- URL: `/admin/dashboard.php`
- Requires: `role = 'admin'`

### Features

#### 1. Dashboard Overview
- Total users, posts, pending reports
- Banned users count
- Today's activity stats
- Recent audit log entries

#### 2. User Management (`/admin/users.php`)
- Searchable user table
- Filter by role and status
- Actions:
  - **Change Role**: User → Moderator → Admin
  - **Ban/Unban**: With optional reason
  - **View Profile**: Link to user's public profile

#### 3. Site Settings (`/admin/settings.php`)
- Site name and description
- Accent color picker
- Maintenance mode toggle
- Registration settings
- Posts per page
- Contact email

#### 4. Audit Log (`/admin/audit-log.php`)
- Complete history of admin/moderator actions
- Filter by action type and target
- Shows: who, what, when, and details

## Moderator Tools

### Access
- URL: `/mod/queue.php`
- Requires: `role = 'moderator'` OR `role = 'admin'`

### Features

#### 1. Report Queue
- View all pending/resolved/dismissed reports
- Report details: reason, reporter, content preview
- Quick stats: pending, resolved, dismissed counts

#### 2. Content Actions
For each report, moderators can:
- **Delete Content**: Removes post/comment and resolves report
- **Warn User**: Resolves report with warning note
- **Dismiss**: Closes report without action

#### 3. Audit Trail
All moderator actions are automatically logged with:
- Who performed the action
- What was done
- When it happened
- IP address and user agent

## Report System

### For Users
- Report button on every post and comment
- Report reasons: Spam, Harassment, Hate Speech, etc.
- Optional details field
- Prevents duplicate reports

### For Moderators
- Central queue for all reports
- Status tracking (pending/resolved/dismissed)
- Content preview with direct links
- Resolution notes

## AJAX Endpoints

### Admin Actions
| Endpoint | Method | Description |
|----------|--------|-------------|
| `/actions/admin-ban.php` | POST | Ban a user |
| `/actions/admin-unban.php` | POST | Unban a user |
| `/actions/admin-change-role.php` | POST | Change user role |

### Moderator Actions
| Endpoint | Method | Description |
|----------|--------|-------------|
| `/actions/mod-resolve-report.php` | POST | Resolve a report |
| `/actions/submit-report.php` | POST | Submit a report |

## Security Features

1. **Access Control**: Middleware checks role before allowing access
2. **Audit Logging**: All actions tracked with IP and user agent
3. **Self-Protection**: Admins cannot ban themselves or change their own role
4. **PDO Prepared Statements**: All queries use prepared statements
5. **Session Validation**: Role stored in session and verified on each request

## UI/UX Features

1. **Sidebar Navigation**: Professional admin layout
2. **Real-time Updates**: AJAX for ban/unban/role changes
3. **Responsive Design**: Works on mobile devices
4. **Visual Feedback**: Color-coded badges for roles and statuses
5. **Confirmation Dialogs**: For destructive actions

## Demo Data

The `admin_schema.sql` includes sample data:
- 3 sample reports
- Sample audit logs
- Sets 'techguru' and 'sarahsmith' as moderators

## File Structure

```
mispa/
├── admin/
│   ├── dashboard.php      # Admin dashboard
│   ├── users.php          # User management
│   ├── settings.php       # Site settings
│   └── audit-log.php      # Audit log viewer
├── mod/
│   └── queue.php          # Moderator report queue
├── actions/
│   ├── admin-ban.php      # Ban user AJAX
│   ├── admin-unban.php    # Unban user AJAX
│   ├── admin-change-role.php  # Change role AJAX
│   ├── mod-resolve-report.php # Resolve report AJAX
│   └── submit-report.php  # Submit report AJAX
├── classes/
│   ├── SiteSettings.php   # Settings management
│   ├── Report.php         # Report handling
│   ├── AuditLog.php       # Audit logging
│   └── User.php           # Updated with role/ban
├── includes/
│   └── admin_middleware.php   # Access control
└── sql/
    └── admin_schema.sql   # Database updates
```

## Troubleshooting

### Can't access admin panel?
1. Check your role in the database: `SELECT role FROM users WHERE username = 'yourname';`
2. Ensure session is valid (try logging out and back in)
3. Check that `admin_middleware.php` is being included

### Reports not showing?
1. Check that the `reports` table exists
2. Verify reports have been created
3. Check status filter on the queue page

### Actions not working?
1. Check browser console for JavaScript errors
2. Verify AJAX endpoints return valid JSON
3. Check server error logs

## Future Enhancements

- Email notifications for reports
- Bulk actions for user management
- Advanced filtering in audit log
- User warning system with notifications
- Auto-moderation based on keywords
- Appeal system for bans








