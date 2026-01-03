# Codebase Summary

**Project:** Avatar Frame Creator
**Analysis Date:** 2026-01-02
**Total PHP Files:** 9
**Total Lines of Code:** ~3,500+ (estimated)

## Directory Structure

```
/avatar/
├── /frames/                      # Main application directory
│   ├── create.php                # Frame creation UI and gallery
│   ├── frame.php                 # Interactive frame editor
│   ├── save_frame.php            # Frame submission handler
│   ├── delete.php                # Frame deletion API
│   ├── save_history.php          # Analytics event tracker
│   ├── statistic.php             # Analytics dashboard UI
│   ├── analytics.php             # Analytics data API
│   ├── cleanup_old_records.php   # Automated maintenance cron job
│   ├── helper.php                # Utility functions
│   ├── main.css                  # Primary stylesheet
│   ├── main_responsive.css       # Mobile responsive styles
│   └── /uploads/                 # Frame image storage (runtime)
├── /connection/
│   └── connection.php            # Database connection configuration
├── /docs/                        # Project documentation
└── /.claude/                     # Claude Code agent configurations
```

## File-by-File Analysis

### 1. create.php (804 lines)

**Purpose:** Frame creation form and public frame gallery

**Key Components:**
- **Form Section:**
  - Input fields: title, description, author, password, password confirmation
  - File upload with custom styled input
  - Google reCAPTCHA integration
  - Form validation with visual feedback

- **Frame Gallery:**
  - Top 10 frames display (sortable)
  - Search functionality (title, description, author)
  - Sort options: newest first, most popular
  - Frame metadata display: author, creation date, usage count
  - Links to frame editor and statistics
  - Delete button with modal confirmation

- **Frontend Logic:**
  - Client-side password matching validation
  - AJAX form submission to `save_frame.php`
  - Error handling with Toastify.js notifications
  - File upload preview
  - reCAPTCHA reload functionality
  - Modal-based deletion confirmation

**Database Queries:**
```sql
-- Frame listing with usage count
SELECT f.uuid, f.title, f.description, f.author, f.created_at, f.image, COUNT(h.id) AS uses
FROM avatar_frames AS f
LEFT JOIN avatar_history AS h ON h.uuid = f.uuid
WHERE [optional search conditions]
GROUP BY f.uuid
ORDER BY [created_at DESC | uses DESC]
LIMIT 10
```

**Security Features:**
- Server-side password validation
- reCAPTCHA verification
- Input sanitization with `htmlspecialchars()`
- CSRF protection via reCAPTCHA

**Dependencies:**
- Bootstrap 5.3.3
- Font Awesome 6.4.0
- Toastify.js
- Google reCAPTCHA v2

---

### 2. frame.php (921 lines)

**Purpose:** Interactive canvas-based frame editor

**Key Features:**

**Canvas Management:**
- Fabric.js canvas initialization (1080x1080 base resolution)
- Responsive scaling for mobile/desktop
- Frame image loaded as static background
- User image upload with drag/zoom/rotate
- Multi-object support (images + text)

**Image Manipulation:**
- Upload via file input
- Drag-and-drop positioning
- Mouse wheel zoom (desktop)
- Pinch-to-zoom (mobile)
- Rotation slider (0-360°)
- Horizontal flip

**Text Editor:**
- Add text overlays as Fabric.Textbox
- Font selection (17 Google Fonts)
- Font size adjustment (10-200px)
- Formatting: bold, italic, underline
- Alignment: left, center, right, justify
- Colors: text fill, background, stroke
- Stroke width adjustment (0-20px)
- Shadow effects: color, blur, offset X/Y
- Curved text with arc angle control (up/down)

**Export Functionality:**
- High-quality PNG export (1080x1080)
- Reset zoom to 1:1 for export quality
- Display result inline for mobile save
- Automatic usage tracking on download

**Mobile Optimizations:**
- Touch gesture support for image manipulation
- Two-finger pinch zoom
- Responsive UI panels
- Canvas scaling for small screens

**Usage Analytics Integration:**
```javascript
// Tracks download events
fetch('/avatar/frames/save_history.php', {
  method: 'POST',
  body: JSON.stringify({
    uuid: frameUUID,
    timestamp: new Date().toISOString(),
    userAgent: navigator.userAgent,
    lat: [geolocation if permitted],
    lng: [geolocation if permitted]
  })
})
```

**Database Query:**
```sql
SELECT title, description, author, image
FROM avatar_frames
WHERE uuid = ?
LIMIT 1
```

**JavaScript Architecture:**
- Event-driven UI updates
- State management for text properties
- Dynamic panel visibility (show/hide text controls)
- Font loading optimization with `document.fonts.ready`

**Dependencies:**
- Fabric.js 5.3.1
- Coloris (color picker)
- Bootstrap 5.3.3
- Google Fonts API
- Font Awesome 6.7.2

---

### 3. save_frame.php (163 lines)

**Purpose:** Backend handler for frame creation

**Processing Flow:**

1. **reCAPTCHA Validation:**
   - Verify `g-recaptcha-response` token
   - Call Google API with secret key
   - Reject submission if verification fails

2. **Input Validation:**
   - Title: non-empty, max 100 characters
   - Description: non-empty, max 255 characters
   - Author: non-empty, max 100 characters
   - Password matching validation
   - Content moderation via Gemini API (commented out)

3. **File Upload:**
   - Check `$_FILES['frame_image']` for errors
   - Generate UUID for filename
   - Move to `uploads/` directory
   - Store file path in database

4. **Database Insert:**
   ```sql
   INSERT INTO avatar_frames (uuid, title, description, author, created_at, image, ip, expire_date, pass_delete)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
   ON DUPLICATE KEY UPDATE [all fields]
   ```

5. **Response:**
   - Success: `{'success': true, 'uuid': 'xxx'}`
   - Error: `{'success': false, 'errors': {...}}`

**Security Measures:**
- Prepared statements (SQL injection prevention)
- Input sanitization with `trim()`
- MD5 password hashing (upgrade recommended)
- IP address logging
- CORS header: `Access-Control-Allow-Origin: tunghuynh.net`

**External API:**
- reCAPTCHA verification endpoint: `https://www.google.com/recaptcha/api/siteverify`
- Secret key: `******`

**Error Handling:**
- Field-specific error messages
- JSON error response format
- HTTP 400 status for validation failures

---

### 4. delete.php (101 lines)

**Purpose:** Secure frame deletion API

**Processing Flow:**

1. **Request Validation:**
   - Accept JSON POST body
   - Require `uuid` and `password` fields
   - Validate non-empty values

2. **Password Verification:**
   ```sql
   SELECT * FROM avatar_frames WHERE uuid = ?
   ```
   - Hash provided password with MD5
   - Compare with stored `pass_delete` hash
   - Reject if mismatch

3. **Deletion Operations:**
   ```sql
   -- Delete frame record
   DELETE FROM avatar_frames WHERE uuid = ?

   -- Delete usage history
   DELETE FROM avatar_history WHERE uuid = ?
   ```
   - Remove database records
   - Delete uploaded file with `unlink()`

4. **Response:**
   - Success: `{'success': true, 'message': 'Frame deleted successfully'}`
   - Error: `{'success': false, 'message': 'error description'}`

**Security:**
- Password hash comparison
- Prepared statements
- File existence check before `unlink()`
- CORS header restriction

**Error Cases:**
- Missing parameters
- Empty UUID/password
- Frame not found
- Incorrect password
- Database deletion failure

---

### 5. save_history.php (73 lines)

**Purpose:** Analytics event tracking endpoint

**Functionality:**

**Input Processing:**
- Accept JSON POST with fields:
  - `uuid` (required, validated as 32-char hex)
  - `timestamp` (ISO 8601 string)
  - `lat`, `lng` (optional geolocation)
  - `userAgent` (captured from client)
- Server adds `ip` from `REMOTE_ADDR`

**Database Insert:**
```sql
INSERT INTO avatar_history (uuid, event_time, ip, user_agent, latitude, longitude)
VALUES (?, ?, ?, ?, ?, ?)
```

**Timestamp Conversion:**
```php
$dt = new DateTime($ts);
$eventTime = $dt->format('Y-m-d H:i:s'); // ISO to MySQL DATETIME
```

**Error Handling:**
- Invalid UUID returns HTTP 400
- Database errors logged to `error_log()`
- Always returns success response (non-blocking)

**Privacy Considerations:**
- Geolocation optional, requires browser permission
- IP address automatically captured
- User agent stored for analytics

---

### 6. statistic.php (659 lines)

**Purpose:** Analytics dashboard UI

**Key Components:**

**Filters Panel:**
- Date range picker (Bootstrap DateRangePicker)
- Time resolution selector (hourly, daily, weekly, monthly)
- Apply filters button

**Statistics Cards:**
- Total sessions count
- Unique locations count
- Average usage per day
- Activity level indicator (Low/Moderate/High)

**Visualizations:**

1. **Time-Series Chart (Chart.js):**
   - Toggle: Line vs. Area chart
   - X-axis: Time periods (formatted by resolution)
   - Y-axis: Usage count
   - Responsive canvas (300px height)

2. **Geographic Map (Leaflet):**
   - Toggle: Markers vs. Heatmap
   - Marker mode: Circle markers with popups (date, time, coordinates)
   - Heatmap mode: Requires Leaflet.heat plugin (optional)
   - Auto-fit bounds to data points

**Data Fetching:**
```javascript
fetch('/avatar/frames/analytics.php?uuid=${uuid}&start_date=${start}&end_date=${end}&time_unit=${unit}')
  .then(res => res.json())
  .then(data => {
    // Update charts and stats
  })
```

**Chart Updates:**
- Re-render on time unit change
- Re-render on date range change
- Toggle chart type without re-fetching data

**Mobile Responsiveness:**
- Flexible stat card layout
- Reduced map height on small screens
- Stacked filter controls

**Dependencies:**
- Chart.js 4.4.0
- Leaflet 1.9.4
- jQuery 3.7.0
- Moment.js 2.29.4
- Bootstrap DateRangePicker 3.0.5

---

### 7. analytics.php (150 lines)

**Purpose:** Analytics data API endpoint

**Query Parameters:**
- `uuid` (required): Frame identifier
- `start_date` (optional, default: 30 days ago)
- `end_date` (optional, default: today)
- `time_unit` (optional, default: 'day'): hour|day|week|month

**Database Queries:**

1. **Timeline Data:**
```sql
SELECT
  DATE_FORMAT(event_time, [format]) as time_period,
  COUNT(*) as usage_count
FROM avatar_history
WHERE uuid = ? AND event_time BETWEEN ? AND ?
GROUP BY time_period
ORDER BY time_period ASC
```

2. **Map Data:**
```sql
SELECT event_time, latitude, longitude
FROM avatar_history
WHERE uuid = ? AND event_time BETWEEN ? AND ?
  AND latitude IS NOT NULL AND longitude IS NOT NULL
ORDER BY event_time ASC
```

3. **Statistics:**
```sql
SELECT
  COUNT(*) as total_sessions,
  COUNT(DISTINCT CONCAT(ROUND(latitude, 4), ',', ROUND(longitude, 4))) as unique_locations,
  COUNT(*) / DATEDIFF(?, ?) as avg_per_day
FROM avatar_history
WHERE uuid = ? AND event_time BETWEEN ? AND ?
```

**Time Format Mapping:**
- `hour`: `%Y-%m-%d %H:00:00`
- `day`: `%Y-%m-%d`
- `week`: `%Y-%u` (year-week)
- `month`: `%Y-%m`

**Activity Level Calculation:**
```php
if ($avgPerDay >= 3) $activityLevel = 'High';
elseif ($avgPerDay >= 1) $activityLevel = 'Moderate';
else $activityLevel = 'Low';
```

**Response Format:**
```json
{
  "timeline": [{"period": "2025-01-01", "count": 5}, ...],
  "map_data": [{"event_time": "...", "latitude": 10.123, "longitude": 106.456}, ...],
  "stats": {
    "total_sessions": 100,
    "unique_locations": 15,
    "avg_per_day": 3.33,
    "activity_level": "High"
  },
  "time_unit": "day",
  "date_range": {"start": "2025-01-01", "end": "2025-01-31"}
}
```

**Performance Optimizations:**
- Prepared statements
- Single connection reuse
- Date formatting in SQL (reduces PHP processing)

---

### 8. cleanup_old_records.php (53 lines)

**Purpose:** Automated maintenance cron job

**Execution:** Via command line or cron scheduler

**Processing Flow:**

1. **Identify Expired Frames:**
```sql
SELECT uuid, image FROM avatar_frames WHERE expire_date < [current_timestamp]
```

2. **Delete Upload Files:**
   - Iterate through results
   - Extract file path
   - Call `unlink()` for each file
   - Log errors if deletion fails

3. **Delete History Records:**
```sql
DELETE FROM avatar_history
WHERE uuid IN (SELECT uuid FROM avatar_frames WHERE expire_date < ?)
```

4. **Delete Frame Records:**
```sql
DELETE FROM avatar_frames WHERE expire_date < [current_timestamp]
```

5. **Output Summary:**
```
Cleanup complete. Removed X frames expired.
```

**Error Handling:**
- Failed file deletions logged to `error_log()`
- Missing files handled gracefully with `is_file()` check
- Database errors logged

**Cron Setup:**
```cron
# Run daily at 2:00 AM
0 2 * * * /usr/bin/php /path/to/cleanup_old_records.php >> /var/log/avatar_cleanup.log 2>&1
```

**Safety Considerations:**
- Read-only check before deletions
- Atomic database transactions recommended (not implemented)
- Backup recommendation before first run

---

### 9. helper.php (102 lines)

**Purpose:** Shared utility functions

**Functions:**

1. **`checkViolation(string $text): string`**
   - **Purpose:** Content moderation via Google Gemini API
   - **Input:** Text to check (title + description + author)
   - **Output:** Violation reason (< 15 words) or "false"
   - **API:** Gemini 2.0 Flash via generateContent endpoint
   - **Usage:** Currently commented out in `save_frame.php`

   **Prompt Template:**
   ```
   Check if text violates content policy:
   - Profanity/obscenity
   - Meaningless content
   - Religious violations
   - Cultural norm violations
   Return violation reason (<15 words) or "false"
   ```

2. **`fetch_history(mysqli $conn, string $uuid, int $days = 7): array`**
   - **Purpose:** Retrieve usage history for date range
   - **Returns:** Array of `['date' => 'YYYY-MM-DD', 'count' => int]`
   - **Algorithm:**
     - Initialize array with zeros for each day
     - Query database for actual counts
     - Merge results, filling gaps with zeros

   **Query:**
   ```sql
   SELECT DATE(event_time) AS dt, COUNT(*) AS cnt
   FROM avatar_history
   WHERE uuid = ? AND DATE(event_time) >= ?
   GROUP BY dt
   ORDER BY dt ASC
   ```

3. **`fetch_history_count(mysqli $conn, string $uuid): int`**
   - **Purpose:** Total usage count for a frame
   - **Returns:** Integer count

   **Query:**
   ```sql
   SELECT COUNT(*) AS total FROM avatar_history WHERE uuid = ?
   ```

**External Dependencies:**
- Google Gemini API
  - Endpoint: `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent`
  - API Key: `AIzaSyCZlqJq2iSO6OhL6v5-ojT8c8UPa0iKI9Y`
  - Timeout: 15 seconds
  - Error handling: Throws exception on failure

**Usage:**
- Content moderation (optional feature)
- Analytics helper functions
- Currently moderation disabled in production

---

## Database Schema Details

### Table: `avatar_frames`

**Purpose:** Store frame metadata and configuration

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| uuid | VARCHAR(32) | PRIMARY KEY | Unique identifier (hex string) |
| title | VARCHAR(100) | NOT NULL | Frame display name |
| description | VARCHAR(255) | NOT NULL | Frame description |
| author | VARCHAR(100) | NOT NULL | Creator name |
| created_at | INT | NOT NULL | UNIX timestamp of creation |
| expire_date | INT | NOT NULL | UNIX timestamp for auto-deletion |
| image | VARCHAR(255) | NOT NULL | File path to frame PNG |
| ip | VARCHAR(45) | NULL | Creator IP address (IPv4/IPv6) |
| pass_delete | VARCHAR(32) | NOT NULL | MD5 hash of deletion password |

**Indexes:**
- PRIMARY KEY on `uuid`
- INDEX on `created_at` (for sorting)
- INDEX on `expire_date` (for cleanup job)

**Relationships:**
- One-to-many with `avatar_history` via `uuid`

---

### Table: `avatar_history`

**Purpose:** Track usage analytics events

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | INT | PRIMARY KEY AUTO_INCREMENT | Event record ID |
| uuid | VARCHAR(32) | FOREIGN KEY | Frame identifier |
| event_time | DATETIME | NOT NULL | Download timestamp |
| ip | VARCHAR(45) | NULL | User IP address |
| user_agent | TEXT | NULL | Browser user agent string |
| latitude | DECIMAL(10,8) | NULL | Optional geolocation latitude |
| longitude | DECIMAL(11,8) | NULL | Optional geolocation longitude |

**Indexes:**
- PRIMARY KEY on `id`
- INDEX on `uuid` (for JOIN performance)
- INDEX on `event_time` (for date filtering)
- COMPOSITE INDEX on `(uuid, event_time)` (optimal for analytics queries)

**Relationships:**
- Foreign key to `avatar_frames.uuid` (soft constraint, enforced in application)

---

## Code Patterns & Conventions

### Database Access Pattern

**Standard Query Flow:**
```php
require_once('../../connection/connection.php');

if ($connect->connect_error) {
    die("Connection failed: " . $connect->connect_error);
}

$stmt = $connect->prepare("SELECT ... WHERE uuid = ?");
$stmt->bind_param('s', $uuid);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();
$connect->close();
```

**Consistent Practices:**
- Always use prepared statements
- Explicit type binding (`'s'` for string, `'i'` for int, `'d'` for double)
- Close statements and connections explicitly
- Check connection errors before queries

---

### Error Handling

**Backend (PHP):**
- JSON responses for AJAX endpoints
- HTTP status codes (400 for validation, 500 for server errors)
- `error_log()` for server-side debugging
- Graceful degradation (e.g., missing geolocation)

**Frontend (JavaScript):**
- Try-catch blocks for fetch requests
- Toastify notifications for user feedback
- Console logging for debugging
- Fallback UI states (loading, error, empty)

---

### Input Validation

**Server-Side:**
```php
$title = trim($_POST['title'] ?? '');
if ($title === '') {
    $errors['title'] = 'Title must not be empty.';
} elseif (mb_strlen($title) > 100) {
    $errors['title'] = 'Title must not exceed 100 characters.';
}
```

**Client-Side:**
```javascript
if (password !== rePassword) {
    showToast('Passwords do not match!', '#e34c4c');
    return;
}
```

**Principles:**
- Server-side validation is authoritative
- Client-side for UX enhancement only
- Multi-byte string length (`mb_strlen()`)
- Whitespace trimming with `trim()`

---

### Frontend Architecture

**CSS:**
- CSS custom properties for theming
- BEM-like naming (e.g., `.frame-item`, `.frame-title`)
- Mobile-first responsive design
- Bootstrap utility classes

**JavaScript:**
- Event-driven UI updates
- State management via object properties
- Modular function organization
- Fetch API for AJAX (no jQuery dependency for requests)

**Canvas (Fabric.js):**
- Object-oriented manipulation
- Event listeners for selection changes
- Zoom/pan transformations
- Export/import serialization

---

## Security Analysis

### Strengths

1. **SQL Injection Prevention:**
   - 100% prepared statements across all queries
   - Parameter binding with type specification
   - No string concatenation in SQL

2. **XSS Prevention:**
   - `htmlspecialchars()` on all output
   - JSON encoding for AJAX responses
   - CSP headers recommended but not implemented

3. **Bot Protection:**
   - reCAPTCHA v2 on form submission
   - Server-side verification

4. **Access Control:**
   - Password-protected deletion
   - UUID-based private frame access

### Vulnerabilities & Recommendations

1. **Weak Password Hashing:**
   - **Current:** MD5 (cryptographically broken)
   - **Recommendation:** Migrate to `password_hash()` with bcrypt/argon2
   ```php
   // Recommended
   $hashedPassword = password_hash($password, PASSWORD_ARGON2ID);
   $isValid = password_verify($password, $hashedPassword);
   ```

2. **Missing CSRF Protection:**
   - **Risk:** State-changing operations (create, delete) vulnerable
   - **Recommendation:** Implement CSRF tokens for forms
   ```php
   $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
   // Validate on submission
   ```

3. **No Rate Limiting:**
   - **Risk:** Brute-force attacks on deletion password
   - **Recommendation:** Implement request throttling (e.g., 5 attempts/minute)

4. **Exposed API Keys:**
   - **Risk:** Gemini API key hardcoded in `helper.php`
   - **Recommendation:** Store in environment variables or config file outside webroot
   ```php
   $apiKey = getenv('GEMINI_API_KEY');
   ```

5. **File Upload Validation:**
   - **Current:** Basic MIME type check
   - **Recommendation:** Add file signature validation (magic bytes)
   ```php
   $finfo = finfo_open(FILEINFO_MIME_TYPE);
   $mimeType = finfo_file($finfo, $_FILES['frame_image']['tmp_name']);
   if (!in_array($mimeType, ['image/png', 'image/jpeg'])) { /* reject */ }
   ```

6. **Directory Traversal Risk:**
   - **Current:** File paths concatenated without sanitization
   - **Recommendation:** Validate filename, use `basename()`
   ```php
   $safeFilename = basename($uuid . '.' . $extension);
   $targetPath = realpath($uploadDir) . '/' . $safeFilename;
   ```

7. **CORS Configuration:**
   - **Current:** Hardcoded `tunghuynh.net` origin
   - **Recommendation:** Validate origin dynamically, support HTTPS
   ```php
   $allowedOrigins = ['https://tunghuynh.net'];
   $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
   if (in_array($origin, $allowedOrigins)) {
       header("Access-Control-Allow-Origin: $origin");
   }
   ```

---

## Performance Considerations

### Database Optimization

**Indexes Required:**
```sql
CREATE INDEX idx_created_at ON avatar_frames(created_at);
CREATE INDEX idx_expire_date ON avatar_frames(expire_date);
CREATE INDEX idx_uuid ON avatar_history(uuid);
CREATE INDEX idx_event_time ON avatar_history(event_time);
CREATE INDEX idx_uuid_event ON avatar_history(uuid, event_time);
```

**Query Analysis:**
- Frame listing: Requires `LEFT JOIN` with aggregation (can be slow at scale)
- Analytics: Date range filtering benefits from `event_time` index
- Cleanup: `expire_date` index ensures fast expired frame identification

**Optimization Strategies:**
- Cache top 10 frames in Redis (5-minute TTL)
- Pagination for frame gallery (currently limited to 10)
- Aggregate usage counts into `avatar_frames` table (denormalization)

### Frontend Performance

**Asset Loading:**
- CDN-hosted libraries (Bootstrap, Chart.js, etc.)
- Async script loading for reCAPTCHA
- Font subsetting for Google Fonts

**Canvas Rendering:**
- 1080x1080 base resolution (high quality)
- Responsive scaling prevents memory bloat
- Object caching in Fabric.js

**Recommendations:**
- Lazy load frame thumbnails (Intersection Observer)
- Compress uploaded images server-side (GD/Imagick)
- Implement service worker for offline support

---

## Dependencies & External Services

### PHP Extensions Required

- `mysqli`: Database connectivity
- `curl`: HTTP requests (reCAPTCHA, Gemini API)
- `json`: JSON encoding/decoding
- `gd` or `imagick`: Image processing (optional, recommended)
- `mbstring`: Multi-byte string handling

### CDN Libraries

| Library | Version | Purpose |
|---------|---------|---------|
| Bootstrap | 5.3.3 | UI framework |
| Font Awesome | 6.4.0-6.7.2 | Icons |
| Fabric.js | 5.3.1 | Canvas manipulation |
| Chart.js | 4.4.0 | Data visualization |
| Leaflet | 1.9.4 | Interactive maps |
| Coloris | Latest | Color picker |
| Toastify.js | Latest | Notifications |
| jQuery | 3.7.0 | DOM utilities (DateRangePicker dependency) |
| Moment.js | 2.29.4 | Date formatting |
| Bootstrap DateRangePicker | 3.0.5 | Date selection |

### External APIs

1. **Google reCAPTCHA v2:**
   - Site Key: `6LcWqiwrAAAAAMeF4-83LJUfrrlBxRNQ6RMWmgU_`
   - Verification endpoint: `https://www.google.com/recaptcha/api/siteverify`

2. **Google Fonts API:**
   - Dynamic loading of 17 font families
   - Subset: Latin characters

3. **Google Gemini API (Optional):**
   - Model: Gemini 2.0 Flash
   - Endpoint: `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent`
   - Usage: Content moderation (currently disabled)

---

## Testing Recommendations

### Unit Tests

**Backend:**
- `checkViolation()` function with various inputs
- `fetch_history()` date range edge cases
- Password hashing/verification
- UUID generation uniqueness

**Frontend:**
- Canvas operations (zoom, rotate, flip)
- Text editor state management
- Form validation logic

### Integration Tests

- End-to-end frame creation workflow
- Analytics data consistency (insert → query)
- File upload and storage
- Deletion with password verification

### Security Tests

- SQL injection attempts on all endpoints
- XSS payloads in user inputs
- CSRF attack simulations
- File upload validation bypass attempts
- Brute-force deletion password attacks

### Performance Tests

- Load testing: 100 concurrent users creating frames
- Database query performance with 10,000+ frames
- Analytics dashboard with 50,000+ history records
- Canvas rendering with large images (10MB+)

---

## Maintenance & Evolution

### Code Debt

1. **Legacy Code:**
   - Commented-out JSON file storage logic in multiple files
   - Inconsistent error handling patterns
   - Mixed camelCase/snake_case naming

2. **Missing Features:**
   - User authentication system
   - Admin panel for moderation
   - Frame categorization/tagging
   - API versioning

3. **Documentation Gaps:**
   - Inline code comments sparse
   - API endpoint documentation missing
   - Database migration scripts absent

### Refactoring Priorities

**High Priority:**
1. Migrate password hashing to bcrypt
2. Implement CSRF protection
3. Add database indexes
4. Centralize configuration (API keys, database credentials)

**Medium Priority:**
5. Extract reusable components (validation, error handling)
6. Standardize naming conventions
7. Add PHPDoc comments
8. Implement logging framework (Monolog)

**Low Priority:**
9. Migrate to MVC architecture
10. Add dependency injection container
11. Implement automated testing suite
12. Dockerize application

---

## Deployment Checklist

### Pre-Deployment

- [ ] Configure database connection in `connection/connection.php`
- [ ] Create database tables (`avatar_frames`, `avatar_history`)
- [ ] Set up `frames/uploads/` directory (writable, 0777 or www-data owner)
- [ ] Configure PHP settings (upload_max_filesize, post_max_size, memory_limit)
- [ ] Set up HTTPS certificate (recommended)
- [ ] Verify reCAPTCHA keys (site key in HTML, secret key in PHP)

### Post-Deployment

- [ ] Test frame creation workflow
- [ ] Verify analytics tracking
- [ ] Test deletion with password
- [ ] Configure cleanup cron job
- [ ] Set up error logging
- [ ] Configure database backups
- [ ] Monitor disk usage for uploads directory
- [ ] Review server error logs

### Monitoring

- [ ] Disk space alerts (uploads directory)
- [ ] Database connection pool monitoring
- [ ] Error rate tracking
- [ ] Response time metrics
- [ ] User activity analytics

---

**Document Version:** 1.0
**Analysis Completed:** 2026-01-02
**Total Files Analyzed:** 9 PHP files
**Estimated Complexity:** Medium (3,500+ LOC, 2 database tables, 6 external dependencies)
