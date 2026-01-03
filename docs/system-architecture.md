# System Architecture

**Project:** Avatar Frame Creator
**Last Updated:** 2026-01-02
**Architecture Type:** Monolithic PHP Web Application

## Architecture Overview

Avatar Frame Creator follows a traditional three-tier web application architecture with client-side rendering, server-side processing, and persistent data storage. The system is designed for simplicity and ease of deployment on standard LAMP/LEMP stacks.

### Architectural Layers

```
┌─────────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                        │
│  ┌────────────┐  ┌────────────┐  ┌────────────┐           │
│  │ HTML/CSS   │  │ JavaScript │  │  Canvas    │           │
│  │ Bootstrap  │  │ Fabric.js  │  │  Editor    │           │
│  └────────────┘  └────────────┘  └────────────┘           │
└─────────────────────────────────────────────────────────────┘
                           ↕ HTTP/AJAX
┌─────────────────────────────────────────────────────────────┐
│                    APPLICATION LAYER                         │
│  ┌────────────┐  ┌────────────┐  ┌────────────┐           │
│  │   PHP      │  │  Form      │  │    API     │           │
│  │ Controllers│  │ Handlers   │  │ Endpoints  │           │
│  └────────────┘  └────────────┘  └────────────┘           │
└─────────────────────────────────────────────────────────────┘
                           ↕ MySQLi
┌─────────────────────────────────────────────────────────────┐
│                      DATA LAYER                              │
│  ┌────────────┐  ┌────────────┐  ┌────────────┐           │
│  │   MySQL    │  │ File       │  │  Session   │           │
│  │  Database  │  │ Storage    │  │  Storage   │           │
│  └────────────┘  └────────────┘  └────────────┘           │
└─────────────────────────────────────────────────────────────┘
```

## Component Architecture

### Frontend Components

#### 1. Frame Creation UI (`create.php`)

**Responsibilities:**
- Display frame submission form
- Show public frame gallery
- Handle client-side validation
- Manage modal interactions

**Key Technologies:**
- Bootstrap 5.3.3 for layout and styling
- Toastify.js for notifications
- Google reCAPTCHA for bot protection
- Vanilla JavaScript for DOM manipulation

**Data Flow:**
```
User Input → Client Validation → AJAX POST → save_frame.php → Database
                                         ↓
                               Response (success/errors)
                                         ↓
                               UI Update (redirect or show errors)
```

---

#### 2. Frame Editor UI (`frame.php`)

**Responsibilities:**
- Load frame template from database
- Provide interactive canvas for image editing
- Handle text overlay creation and styling
- Export final avatar as PNG
- Track usage analytics

**Key Technologies:**
- Fabric.js 5.3.1 for canvas manipulation
- Coloris for color picking
- Google Fonts API for typography
- Geolocation API (optional)

**Component Hierarchy:**
```
Frame Editor Page
├── Canvas Container
│   ├── Frame Image Layer (static)
│   ├── User Image Layer (draggable, zoomable)
│   └── Text Layers (multiple, editable)
├── Image Controls Panel
│   ├── Upload Button
│   ├── Rotation Slider
│   ├── Flip Button
│   └── Download Button
└── Text Properties Panel
    ├── Format Tab (font, size, style)
    ├── Colors Tab (fill, background, stroke)
    └── Shadow Tab (blur, offset)
```

**State Management:**
```javascript
// Global state
let frameImageObj;      // Frame template
let userImageObj;       // User-uploaded photo
let currentCurveMode;   // Text curve direction
let currentCurveAngle;  // Text curve intensity
```

---

#### 3. Analytics Dashboard UI (`statistic.php`)

**Responsibilities:**
- Display usage statistics
- Render time-series chart
- Show geographic distribution map
- Provide filtering controls

**Key Technologies:**
- Chart.js 4.4.0 for visualization
- Leaflet 1.9.4 for mapping
- Bootstrap DateRangePicker for date selection
- jQuery (dependency of DateRangePicker)

**Widget Layout:**
```
Analytics Dashboard
├── Filters Panel
│   ├── Date Range Picker
│   ├── Time Unit Selector
│   └── Apply Button
├── Statistics Cards (4 KPIs)
│   ├── Total Sessions
│   ├── Unique Locations
│   ├── Average Usage/Day
│   └── Activity Level Indicator
├── Timeline Chart
│   └── Toggle: Line vs. Area
└── Geographic Map
    └── Toggle: Markers vs. Heatmap
```

**Data Fetching Flow:**
```
UI Action → GET /analytics.php?params → Database Queries → JSON Response → Visualization Update
```

---

### Backend Components

#### 1. Frame Submission Handler (`save_frame.php`)

**Workflow:**
```
┌─────────────────────┐
│ Receive POST Data   │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Verify reCAPTCHA    │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Validate Inputs     │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Upload File         │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Generate UUID       │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Insert to Database  │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Return JSON         │
│ {success, uuid}     │
└─────────────────────┘
```

**Security Measures:**
- reCAPTCHA verification (Google API call)
- Prepared statements (SQL injection prevention)
- Input sanitization (`trim()`)
- Password hashing (MD5, upgrade recommended)
- CORS header restriction

---

#### 2. Frame Deletion Handler (`delete.php`)

**Workflow:**
```
┌─────────────────────┐
│ Parse JSON Body     │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Validate UUID       │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Query Frame Record  │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Verify Password     │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Delete from DB      │
│ (frames + history)  │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Delete File         │
└──────────┬──────────┘
           ↓
┌─────────────────────┐
│ Return Success JSON │
└─────────────────────┘
```

**Error Handling:**
- Missing parameters → HTTP 400
- Frame not found → HTTP 404 (in JSON)
- Incorrect password → HTTP 403 (in JSON)
- Database failure → HTTP 500 (logged)

---

#### 3. Analytics Tracker (`save_history.php`)

**Purpose:** Non-blocking event logging for usage analytics

**Workflow:**
```
Client Downloads Avatar
         ↓
JavaScript Fetch API POST
         ↓
save_history.php
         ↓
Validate UUID (regex)
         ↓
Parse Timestamp (ISO → MySQL)
         ↓
Capture IP, User Agent
         ↓
Optional: Geolocation (lat/lng)
         ↓
INSERT INTO avatar_history
         ↓
Always Return {success: true}
```

**Non-Blocking Strategy:**
- Always return success (prevents UI delays)
- Log errors server-side only
- Database errors don't fail download

---

#### 4. Analytics API (`analytics.php`)

**Endpoints:**
```
GET /analytics.php?uuid={uuid}&start_date={date}&end_date={date}&time_unit={unit}
```

**Query Strategy:**
1. **Timeline Data:**
   - Group by time period (hour/day/week/month)
   - Aggregate count per period
   - Order chronologically

2. **Map Data:**
   - Filter records with non-null lat/lng
   - Return all points in date range
   - Order by event_time

3. **Statistics:**
   - Total sessions count
   - Unique locations (rounded to 4 decimals)
   - Average usage per day (count / day range)
   - Activity level classification

**Response Format:**
```json
{
  "timeline": [
    {"period": "2025-01-01", "count": 15},
    {"period": "2025-01-02", "count": 23}
  ],
  "map_data": [
    {"event_time": "2025-01-01 10:30:00", "latitude": 10.7769, "longitude": 106.7009}
  ],
  "stats": {
    "total_sessions": 128,
    "unique_locations": 12,
    "avg_per_day": 4.27,
    "activity_level": "High"
  },
  "time_unit": "day",
  "date_range": {"start": "2025-01-01", "end": "2025-01-31"}
}
```

---

#### 5. Cleanup Cron Job (`cleanup_old_records.php`)

**Execution:** Via cron scheduler (recommended daily)

**Workflow:**
```
┌─────────────────────────┐
│ Query Expired Frames    │
│ WHERE expire_date < NOW │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Iterate Results         │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Delete Upload Files     │
│ (with error handling)   │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ DELETE FROM             │
│ avatar_history          │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ DELETE FROM             │
│ avatar_frames           │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Echo Summary            │
│ (for cron log)          │
└─────────────────────────┘
```

**Cron Configuration:**
```bash
# /etc/crontab or crontab -e
0 2 * * * /usr/bin/php /var/www/avatar/frames/cleanup_old_records.php >> /var/log/avatar_cleanup.log 2>&1
```

---

### Data Architecture

#### Database Schema

**Entity-Relationship Diagram:**
```
┌────────────────────────────────────────┐
│         avatar_frames                   │
├────────────────────────────────────────┤
│ PK  uuid           VARCHAR(32)         │
│     title          VARCHAR(100)        │
│     description    VARCHAR(255)        │
│     author         VARCHAR(100)        │
│     created_at     INT                 │
│     expire_date    INT                 │
│     image          VARCHAR(255)        │
│     ip             VARCHAR(45)         │
│     pass_delete    VARCHAR(32)         │
└───────────┬────────────────────────────┘
            │ 1
            │
            │ has many
            │
            │ *
┌───────────┴────────────────────────────┐
│         avatar_history                  │
├────────────────────────────────────────┤
│ PK  id             INT AUTO_INCREMENT  │
│ FK  uuid           VARCHAR(32)         │
│     event_time     DATETIME            │
│     ip             VARCHAR(45)         │
│     user_agent     TEXT                │
│     latitude       DECIMAL(10,8)       │
│     longitude      DECIMAL(11,8)       │
└────────────────────────────────────────┘
```

**Indexes:**
```sql
-- avatar_frames
PRIMARY KEY (uuid)
INDEX idx_created_at (created_at)
INDEX idx_expire_date (expire_date)

-- avatar_history
PRIMARY KEY (id)
INDEX idx_uuid (uuid)
INDEX idx_event_time (event_time)
COMPOSITE INDEX idx_uuid_event (uuid, event_time)
```

**Relationships:**
- One frame → Many history records (1:N)
- Soft foreign key (enforced in application, not database)
- Cascade delete implemented in PHP (delete history on frame deletion)

---

#### File Storage Architecture

**Directory Structure:**
```
/frames/
└── uploads/
    ├── a1b2c3d4e5f6...01.png  (UUID-based filename)
    ├── f6e5d4c3b2a1...02.jpg
    └── ... (grows over time, cleaned by cron)
```

**File Naming Convention:**
- Format: `{32-char-hex-uuid}.{extension}`
- Example: `3f8d7b2a4e1c9f5b6a0d3e8c1b4a7f2e.png`
- Prevents collisions, no user-provided filenames

**Storage Considerations:**
- Disk space monitoring required
- Automatic cleanup after 30 days
- Backup strategy recommended (daily/weekly)
- CDN integration possible (future enhancement)

---

## Integration Architecture

### External Service Integration

#### 1. Google reCAPTCHA v2

**Integration Point:** `save_frame.php`

**Flow:**
```
Client Submits Form
       ↓
reCAPTCHA Widget Generates Token
       ↓
Token Sent with Form Data
       ↓
Server Verifies with Google API
       ↓
POST https://www.google.com/recaptcha/api/siteverify
  params: secret, response, remoteip
       ↓
Google Returns JSON: {success: true/false}
       ↓
Proceed or Reject Submission
```

**Configuration:**
- Site Key (public): `***`
- Secret Key (server): `***`

**Security:** Secret key must be stored securely (environment variable recommended)

---

#### 2. Google Gemini API (Optional)

**Integration Point:** `helper.php` → `checkViolation()`

**Flow:**
```
User Submits Content (title + description + author)
       ↓
Call checkViolation($text)
       ↓
POST https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent
  body: {contents: [{parts: [{text: prompt}]}]}
       ↓
Gemini Returns Violation Reason or "false"
       ↓
Reject if Violation Detected
```

**Current Status:** Commented out in `save_frame.php` (lines 82-89)

**Prompt Template:**
```
Check if text violates:
- Profanity/obscenity
- Meaningless content
- Religious violations
- Cultural norm violations

Return violation reason (<15 words) or "false"
```

**API Key:** `AIzaSyCZlqJq2iSO6OhL6v5-ojT8c8UPa0iKI9Y`

---

#### 3. CDN Services

**Libraries Loaded from CDN:**
- Bootstrap CSS/JS (cdnjs.cloudflare.com)
- Font Awesome (cdnjs.cloudflare.com)
- Fabric.js (cdnjs.cloudflare.com)
- Chart.js (cdnjs.cloudflare.com)
- Leaflet (cdnjs.cloudflare.com)
- Coloris (cdn.jsdelivr.net)
- Toastify.js (cdn.jsdelivr.net)
- Google Fonts (fonts.googleapis.com)

**Rationale:**
- Reduced server bandwidth
- Faster loading (caching, geographic distribution)
- Automatic updates (risk: breaking changes)

**Fallback Strategy:**
- None currently implemented
- Recommended: Local copies as fallback
```html
<script src="https://cdn.example.com/lib.js"
        onerror="this.src='/local/lib.js'"></script>
```

---

### Geolocation Architecture

**Client-Side:**
```javascript
navigator.geolocation.getCurrentPosition(
  position => {
    payload.lat = position.coords.latitude;
    payload.lng = position.coords.longitude;
    sendHistory(payload);
  },
  error => {
    // Permission denied or unavailable
    sendHistory(payload); // Send without location
  }
);
```

**Privacy Considerations:**
- Requires user permission (browser prompt)
- Graceful degradation if denied
- No blocking of core functionality

**Server-Side:**
```php
$latitude = isset($data['lat']) ? floatval($data['lat']) : null;
$longitude = isset($data['lng']) ? floatval($data['lng']) : null;

// Store as DECIMAL(10,8) for lat, DECIMAL(11,8) for lng
```

---

## Scalability Considerations

### Current Limitations

1. **Single Server Architecture:**
   - No horizontal scaling
   - Single point of failure
   - Limited by server resources

2. **Monolithic Codebase:**
   - Tight coupling between components
   - Difficult to scale individual services
   - All-or-nothing deployments

3. **Synchronous Processing:**
   - File uploads block request
   - Image processing on main thread
   - Analytics queries can slow down API

4. **No Caching Layer:**
   - Every request hits database
   - Popular frames queried repeatedly
   - Chart data recalculated each time

### Scaling Strategies (Future)

#### Horizontal Scaling

**Load Balancer Architecture:**
```
        Internet
            ↓
    ┌───────────────┐
    │ Load Balancer │
    │  (Nginx/HAProxy)
    └───────┬───────┘
            ↓
    ┌───────┴───────┐
    │               │
┌───▼────┐      ┌───▼────┐
│ Web    │      │ Web    │
│ Server │      │ Server │
│ 1      │      │ 2      │
└────┬───┘      └───┬────┘
     │              │
     └──────┬───────┘
            ↓
    ┌───────────────┐
    │ MySQL         │
    │ (Master)      │
    └───────────────┘
```

**Challenges:**
- Shared file storage (use NFS, S3, or object storage)
- Session management (use database or Redis)
- Database becomes bottleneck (read replicas, sharding)

---

#### Caching Strategy

**Redis Integration:**
```
┌─────────────────────────────────────┐
│       Application Server            │
│                                     │
│  ┌──────────────────────────────┐  │
│  │ Check Redis Cache            │  │
│  │ Key: frame_list_popular_10   │  │
│  └──────────┬───────────────────┘  │
│             │                       │
│       Cache Hit? ┌──No──┐          │
│             │            │          │
│            Yes          │          │
│             │            ↓          │
│             │    ┌──────────────┐  │
│             │    │ Query MySQL  │  │
│             │    │              │  │
│             │    │ Store in     │  │
│             │    │ Redis (TTL)  │  │
│             │    └──────────────┘  │
│             ↓            │          │
│       Return Data ←──────┘          │
└─────────────────────────────────────┘
```

**Cache Keys:**
- `frame_list:popular:{limit}` (TTL: 5 minutes)
- `frame:{uuid}` (TTL: 1 hour)
- `analytics:{uuid}:{start}:{end}:{unit}` (TTL: 15 minutes)

**Invalidation:**
- On frame creation: Clear `frame_list:*`
- On frame deletion: Clear `frame:{uuid}` and `analytics:{uuid}:*`

---

#### Asynchronous Processing

**Message Queue Architecture:**
```
┌─────────────────┐
│ save_frame.php  │
└────────┬────────┘
         │ Publish Job
         ↓
┌─────────────────┐
│ Message Queue   │
│ (RabbitMQ/Redis)│
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Worker Process  │
│ - Process Image │
│ - Generate      │
│   Thumbnails    │
│ - Update DB     │
└─────────────────┘
```

**Benefits:**
- Non-blocking file uploads
- Parallel image processing
- Better resource utilization

---

#### Database Optimization

**Read Replicas:**
```
┌──────────────┐
│ MySQL Master │  (Writes: INSERT, UPDATE, DELETE)
└───────┬──────┘
        │ Replication
        ├────────────────────┐
        ↓                    ↓
┌──────────────┐    ┌──────────────┐
│ MySQL Replica│    │ MySQL Replica│
│ (Read)       │    │ (Read)       │
└──────────────┘    └──────────────┘
```

**Query Routing:**
- Writes → Master
- Analytics queries → Replicas
- Frame listing → Replicas
- Frame submission → Master

**Partitioning:**
```sql
-- Partition avatar_history by year/month
CREATE TABLE avatar_history_2025_01 LIKE avatar_history;
CREATE TABLE avatar_history_2025_02 LIKE avatar_history;

-- Automatic routing based on event_time
```

---

## Security Architecture

### Defense in Depth

```
┌─────────────────────────────────────────────────┐
│               DMZ Layer                          │
│  ┌──────────────────────────────────────────┐  │
│  │ Firewall (iptables/ufw)                  │  │
│  │ - Allow HTTP/HTTPS (80, 443)             │  │
│  │ - Deny direct MySQL access (3306)        │  │
│  └──────────────────────────────────────────┘  │
└───────────────────┬─────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────────┐
│           Web Server Layer                       │
│  ┌──────────────────────────────────────────┐  │
│  │ Web Application Firewall (WAF)           │  │
│  │ - SQL injection patterns                 │  │
│  │ - XSS payload filtering                  │  │
│  │ - Rate limiting                          │  │
│  └──────────────────────────────────────────┘  │
└───────────────────┬─────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────────┐
│        Application Layer                         │
│  ┌──────────────────────────────────────────┐  │
│  │ Input Validation                         │  │
│  │ - Whitelist allowed characters           │  │
│  │ - Length constraints                     │  │
│  │ - Type checking                          │  │
│  │                                          │  │
│  │ Output Encoding                          │  │
│  │ - htmlspecialchars()                     │  │
│  │ - json_encode()                          │  │
│  │                                          │  │
│  │ Authentication/Authorization             │  │
│  │ - Password verification                  │  │
│  │ - UUID-based access control              │  │
│  └──────────────────────────────────────────┘  │
└───────────────────┬─────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────────┐
│           Data Layer                             │
│  ┌──────────────────────────────────────────┐  │
│  │ Database Security                        │  │
│  │ - Prepared statements (parameterization) │  │
│  │ - Least privilege principle              │  │
│  │ - Encrypted connections (SSL/TLS)        │  │
│  └──────────────────────────────────────────┘  │
└─────────────────────────────────────────────────┘
```

### Threat Model

**Identified Threats:**

1. **SQL Injection:**
   - Mitigation: Prepared statements (100% coverage)
   - Status: Protected

2. **Cross-Site Scripting (XSS):**
   - Mitigation: `htmlspecialchars()` on output
   - Status: Partially protected (CSP headers missing)

3. **Cross-Site Request Forgery (CSRF):**
   - Mitigation: None currently
   - Status: **Vulnerable**
   - Recommendation: Implement CSRF tokens

4. **Brute Force (Password Guessing):**
   - Mitigation: None currently
   - Status: **Vulnerable**
   - Recommendation: Rate limiting on deletion attempts

5. **File Upload Attacks:**
   - Mitigation: MIME type validation (partial)
   - Status: Partially protected
   - Recommendation: Magic byte validation, file size limits

6. **Weak Password Hashing:**
   - Mitigation: MD5 hashing (deprecated)
   - Status: **Vulnerable**
   - Recommendation: Migrate to bcrypt/Argon2

---

## Deployment Architecture

### Production Environment

**Server Stack:**
```
┌─────────────────────────────────────┐
│     Reverse Proxy (Nginx)           │
│  - SSL/TLS Termination              │
│  - Static file serving              │
│  - Gzip compression                 │
└──────────────┬──────────────────────┘
               ↓
┌─────────────────────────────────────┐
│     Application Server               │
│  - PHP-FPM 7.4+                     │
│  - Extensions: mysqli, curl, json   │
│  - upload_max_filesize: 10M         │
│  - memory_limit: 256M               │
└──────────────┬──────────────────────┘
               ↓
┌─────────────────────────────────────┐
│     Database Server (MySQL)          │
│  - MySQL 5.7+ / MariaDB 10.3+       │
│  - InnoDB storage engine            │
│  - UTF-8 character set              │
└─────────────────────────────────────┘
```

**File System Layout:**
```
/var/www/avatar/
├── frames/
│   ├── *.php (application files)
│   ├── *.css (stylesheets)
│   ├── uploads/ (writable: www-data:www-data, 0755)
│   └── data/ (legacy, optional)
├── connection/
│   └── connection.php (readable only by PHP: 0600)
└── docs/
    └── *.md (documentation)
```

**Nginx Configuration Example:**
```nginx
server {
    listen 80;
    server_name avatar.example.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name avatar.example.com;

    ssl_certificate /etc/letsencrypt/live/avatar.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/avatar.example.com/privkey.pem;

    root /var/www/avatar;
    index create.php;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php7.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location /frames/uploads/ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }
}
```

---

## Monitoring & Observability

### Logging Strategy

**Application Logs:**
```php
// Error logging
error_log("Frame creation failed for UUID $uuid: " . $stmt->error);

// Access logging (Nginx)
access_log /var/log/nginx/avatar_access.log combined;

// Error logging (Nginx)
error_log /var/log/nginx/avatar_error.log warn;
```

**Log Aggregation (Recommended):**
- Centralized logging (ELK stack, Graylog)
- Structured logging (JSON format)
- Log rotation (logrotate)

---

### Metrics to Monitor

**System Metrics:**
- CPU utilization
- Memory usage
- Disk I/O
- Network bandwidth

**Application Metrics:**
- Frames created per hour
- Average response time
- Error rate (5xx responses)
- Database query time

**Business Metrics:**
- Total active frames
- Most popular frames (by downloads)
- Geographic distribution of users
- Peak usage times

**Alerting Thresholds:**
- Disk usage > 80% (cleanup may be failing)
- Error rate > 5%
- Response time > 3 seconds
- Database connections > 80% of max

---

## Disaster Recovery

### Backup Strategy

**Database Backups:**
```bash
# Daily full backup
mysqldump -u backup_user -p avatar_db | gzip > /backup/avatar_db_$(date +%Y%m%d).sql.gz

# Retention: 30 days local, 90 days offsite
```

**File Backups:**
```bash
# Rsync uploads directory
rsync -avz /var/www/avatar/frames/uploads/ backup-server:/backups/avatar_uploads/
```

**Backup Verification:**
- Weekly restore test
- Checksum validation
- Offsite replication

---

### Restore Procedures

**Database Restore:**
```bash
# Restore from backup
gunzip < /backup/avatar_db_20250102.sql.gz | mysql -u root -p avatar_db
```

**File Restore:**
```bash
# Restore uploads directory
rsync -avz backup-server:/backups/avatar_uploads/ /var/www/avatar/frames/uploads/
```

**Recovery Time Objective (RTO):** < 4 hours
**Recovery Point Objective (RPO):** < 24 hours

---

**Document Version:** 1.0
**Last Updated:** 2026-01-02
**Reviewed By:** Technical Architecture Team
**Next Review:** 2026-04-01
