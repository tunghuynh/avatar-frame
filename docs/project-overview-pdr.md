# Project Overview & Product Development Requirements

**Project Name:** Avatar Frame Creator
**Version:** 1.0
**Date:** 2026-01-02
**Status:** Production

## Executive Summary

Avatar Frame Creator is a web-based PHP application that enables users to create, publish, and share custom avatar frames. Users can upload frame templates, which others can then use to overlay on their profile pictures through an intuitive canvas-based editor. The system features comprehensive analytics, automated cleanup, and security measures including reCAPTCHA validation and password protection.

## Product Vision

Provide a user-friendly, secure platform for creating and sharing avatar frames with built-in analytics to track usage patterns and geographic distribution.

## Core Features

### 1. Frame Creation & Publishing

**Description:** Users can create and publish custom avatar frames with metadata
**Priority:** Critical
**Status:** Implemented

**Functional Requirements:**
- FR-1.1: Users must provide title, description, and author name
- FR-1.2: System generates unique UUID for each frame
- FR-1.3: Users upload PNG/image files as frame templates
- FR-1.4: Password protection required for deletion rights
- FR-1.5: reCAPTCHA validation prevents automated submissions
- FR-1.6: Frames auto-expire after 30 days (configurable)
- FR-1.7: Input validation enforces character limits (title: 100, description: 255, author: 100)

**Non-Functional Requirements:**
- NFR-1.1: File upload size limit enforced by server configuration
- NFR-1.2: Image validation ensures only valid image formats accepted
- NFR-1.3: Upload response time < 3 seconds for files under 5MB
- NFR-1.4: UUID collision probability < 1 in 10^38

**Acceptance Criteria:**
- User can submit frame with all required fields
- System rejects submissions without valid reCAPTCHA
- Uploaded frames accessible via unique URL
- Password requirement prevents unauthorized deletion

### 2. Frame Browsing & Discovery

**Description:** Public frame gallery with search and filtering capabilities
**Priority:** High
**Status:** Implemented

**Functional Requirements:**
- FR-2.1: Display top 10 frames by creation date or usage count
- FR-2.2: Search frames by title, description, or author
- FR-2.3: Sort by "Newest First" or "Most Popular"
- FR-2.4: Display frame metadata (author, creation date, usage count)
- FR-2.5: Thumbnail preview for each frame

**Non-Functional Requirements:**
- NFR-2.1: Query response time < 500ms for top 10 frames
- NFR-2.2: Search results return in < 1 second
- NFR-2.3: Thumbnail images optimized for quick loading

**Acceptance Criteria:**
- User can browse frames without authentication
- Search returns relevant results matching query
- Sorting persists through search operations
- Usage statistics update in real-time

### 3. Interactive Frame Editor

**Description:** Canvas-based editor for applying frames to user photos
**Priority:** Critical
**Status:** Implemented

**Functional Requirements:**
- FR-3.1: Upload user photo (any image format)
- FR-3.2: Drag-and-drop positioning within frame
- FR-3.3: Zoom in/out via mouse wheel or pinch gesture
- FR-3.4: Rotate image 0-360 degrees
- FR-3.5: Horizontal flip transformation
- FR-3.6: Add customizable text overlays
- FR-3.7: Text formatting (font, size, color, bold, italic, underline)
- FR-3.8: Text styling (background color, stroke, shadow effects)
- FR-3.9: Text alignment (left, center, right, justify)
- FR-3.10: Curved text with adjustable arc angle
- FR-3.11: Export final avatar as high-quality PNG (1080x1080)

**Non-Functional Requirements:**
- NFR-3.1: Canvas rendering maintains 60 FPS during interactions
- NFR-3.2: Exported image quality matches source resolution
- NFR-3.3: Mobile-responsive design supports touch gestures
- NFR-3.4: Canvas supports devices with 320px minimum width

**Acceptance Criteria:**
- User can upload and position photo within frame
- All transformation tools function smoothly
- Text editor provides comprehensive formatting options
- Downloaded avatar is high-quality PNG format
- Interface remains usable on mobile devices

**Technical Implementation:**
- Fabric.js canvas library v5.3.1
- Canvas size: 1080x1080 pixels (scaled responsively)
- Google Fonts integration for text customization
- Coloris color picker for intuitive color selection

### 4. Usage Analytics & Statistics

**Description:** Comprehensive analytics dashboard for frame creators
**Priority:** Medium
**Status:** Implemented

**Functional Requirements:**
- FR-4.1: Track each avatar download event
- FR-4.2: Capture timestamp, IP address, user agent
- FR-4.3: Optional geolocation data (with user permission)
- FR-4.4: Interactive map showing geographic distribution
- FR-4.5: Time-series chart with configurable granularity (hourly, daily, weekly, monthly)
- FR-4.6: Date range filtering for analytics
- FR-4.7: Statistics summary (total sessions, unique locations, average usage/day, activity level)
- FR-4.8: Toggle between marker and heatmap visualizations

**Non-Functional Requirements:**
- NFR-4.1: Analytics processing < 2 seconds for 1000 records
- NFR-4.2: Geolocation capture non-blocking, gracefully degrades
- NFR-4.3: Map renders smoothly with 500+ data points
- NFR-4.4: Chart updates responsive < 500ms

**Acceptance Criteria:**
- Download events recorded without user notice
- Analytics page loads with meaningful data
- Filters update visualizations correctly
- Geolocation respects browser permissions
- Historical data queryable over full 30-day lifespan

**Technical Implementation:**
- Chart.js v4.4.0 for time-series visualization
- Leaflet v1.9.4 for interactive mapping
- Bootstrap DateRangePicker for date filtering
- MySQL queries optimized with prepared statements

### 5. Frame Deletion & Management

**Description:** Secure frame deletion with password verification
**Priority:** High
**Status:** Implemented

**Functional Requirements:**
- FR-5.1: Frame creator can delete own frames
- FR-5.2: Password verification required before deletion
- FR-5.3: Deletion removes frame record, file, and history
- FR-5.4: UI feedback confirms successful deletion
- FR-5.5: Deleted frames removed from public listing

**Non-Functional Requirements:**
- NFR-5.1: Deletion completes in < 2 seconds
- NFR-5.2: File system cleanup atomic with database deletion
- NFR-5.3: Password validation uses secure hashing (MD5 current, SHA-256 recommended)

**Acceptance Criteria:**
- Only password holder can delete frame
- Failed password attempts return clear error
- Successful deletion removes all traces
- UI updates immediately post-deletion

### 6. Automated Cleanup & Maintenance

**Description:** Background job removes expired frames
**Priority:** Medium
**Status:** Implemented

**Functional Requirements:**
- FR-6.1: Automatically delete frames past expiration date
- FR-6.2: Remove associated upload files
- FR-6.3: Clean up history records for expired frames
- FR-6.4: Log cleanup operations for auditing

**Non-Functional Requirements:**
- NFR-6.1: Cleanup job executes via cron (recommended daily)
- NFR-6.2: File deletion handles missing files gracefully
- NFR-6.3: Process completes in < 1 minute for 100 expired frames

**Acceptance Criteria:**
- Expired frames automatically removed
- No orphaned files remain after cleanup
- Cleanup logs provide operation summary
- Database integrity maintained post-cleanup

## Technical Requirements

### Database Schema

**Table: `avatar_frames`**
```sql
- uuid VARCHAR(32) PRIMARY KEY
- title VARCHAR(100) NOT NULL
- description VARCHAR(255) NOT NULL
- author VARCHAR(100) NOT NULL
- created_at INT (UNIX timestamp)
- expire_date INT (UNIX timestamp, created_at + 30 days)
- image VARCHAR(255) (file path)
- ip VARCHAR(45)
- pass_delete VARCHAR(32) (MD5 hash)
```

**Table: `avatar_history`**
```sql
- id INT AUTO_INCREMENT PRIMARY KEY
- uuid VARCHAR(32) FOREIGN KEY
- event_time DATETIME
- ip VARCHAR(45)
- user_agent TEXT
- latitude DECIMAL(10,8) NULLABLE
- longitude DECIMAL(11,8) NULLABLE
```

### Technology Stack

**Backend:**
- PHP 7.4+ (mysqli extension required)
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx with mod_rewrite

**Frontend:**
- HTML5/CSS3
- JavaScript (ES6+)
- Bootstrap 5.3.3
- Fabric.js 5.3.1
- Chart.js 4.4.0
- Leaflet 1.9.4
- Coloris (color picker)
- Toastify.js (notifications)
- jQuery 3.7.0
- Moment.js 2.29.4
- Bootstrap DateRangePicker 3.0.5

**External Services:**
- Google reCAPTCHA v2
- Google Gemini API (optional content moderation)
- Google Fonts API

### Security Requirements

**SEC-1: Input Validation**
- All user inputs sanitized with `trim()` and `htmlspecialchars()`
- String length limits enforced server-side
- File upload MIME type validation

**SEC-2: Authentication & Authorization**
- Password hashing for deletion protection (MD5 currently, SHA-256 recommended)
- UUID-based access control
- No public frame editing without password

**SEC-3: Bot Protection**
- reCAPTCHA v2 required for frame creation
- Site key: 6LcWqiwrAAAAAMeF4-83LJUfrrlBxRNQ6RMWmgU_
- Secret key stored server-side

**SEC-4: Database Security**
- Prepared statements for all queries (SQL injection prevention)
- Parameter binding with type specification
- Connection credentials isolated in `connection/connection.php`

**SEC-5: CORS & Access Control**
- CORS headers restrict to `tunghuynh.net` domain
- REMOTE_ADDR captured for audit trail

### Performance Requirements

**PERF-1: Response Times**
- Page load: < 2 seconds on 3G connection
- Frame creation: < 3 seconds including upload
- Analytics dashboard: < 2 seconds for 1000 records
- Search results: < 1 second

**PERF-2: Scalability**
- Support 100 concurrent users without degradation
- Handle 10,000 frames in database
- Analytics efficient with 50,000+ history records

**PERF-3: Resource Optimization**
- CDN-hosted libraries (Bootstrap, Chart.js, etc.)
- Image compression recommended for uploads
- Database indexes on uuid, created_at, expire_date

## Deployment Requirements

**DEP-1: Server Configuration**
- PHP 7.4+ with extensions: mysqli, curl, json, gd
- MySQL/MariaDB with InnoDB engine
- Minimum 512MB PHP memory limit
- File upload limit: 10MB recommended
- HTTPS strongly recommended

**DEP-2: Directory Structure**
```
/avatar/
  /frames/
    *.php (application files)
    /uploads/ (writable, 0777)
    /data/ (legacy, optional)
  /connection/
    connection.php (database credentials)
```

**DEP-3: Database Setup**
- Create database and tables per schema
- Grant privileges: SELECT, INSERT, UPDATE, DELETE
- Configure timezone for accurate timestamps

**DEP-4: Cron Jobs**
- Schedule `cleanup_old_records.php` daily (recommended 2 AM)
- Monitor error logs for failed cleanups

## Future Enhancements

**ENH-1: Enhanced Security**
- Migrate from MD5 to SHA-256/bcrypt for password hashing
- Implement rate limiting for API endpoints
- Add CSRF token protection

**ENH-2: User Accounts**
- Optional user registration
- Frame ownership management
- Usage dashboard per user

**ENH-3: Advanced Features**
- Frame categories and tagging
- Collaborative frame editing
- Social sharing integrations
- Premium frame templates

**ENH-4: Performance Optimizations**
- Redis caching for popular frames
- CDN integration for uploaded frames
- Lazy loading for frame gallery
- WebP image format support

**ENH-5: Content Moderation**
- Activate Google Gemini API integration (currently commented out)
- Community reporting system
- Automated profanity detection

## Success Metrics

**Usage Metrics:**
- Daily active users
- Frames created per day
- Average downloads per frame
- User engagement duration

**Quality Metrics:**
- Frame approval rate (if moderation added)
- Search result relevance
- User satisfaction scores

**Technical Metrics:**
- 99.5% uptime target
- < 2 second average response time
- Zero critical security vulnerabilities
- < 0.1% error rate

## Risks & Mitigation

**RISK-1: Storage Overflow**
- Mitigation: Automated cleanup enforces 30-day expiration
- Monitoring: Track disk usage, alert at 80% capacity

**RISK-2: Abuse/Spam**
- Mitigation: reCAPTCHA, rate limiting (future), content moderation
- Monitoring: Flag unusual creation patterns

**RISK-3: Database Performance**
- Mitigation: Proper indexing, query optimization, archival strategy
- Monitoring: Slow query log analysis

**RISK-4: Security Vulnerabilities**
- Mitigation: Regular security audits, dependency updates, WAF deployment
- Monitoring: Security scanning, penetration testing

## Compliance & Legal

**DATA-1: Privacy**
- Geolocation capture requires user consent (browser permission)
- IP addresses stored for analytics/audit
- No PII collected beyond optional geolocation

**DATA-2: Content Policy**
- Users responsible for uploaded content
- Terms of service required (not currently implemented)
- DMCA compliance process recommended

**DATA-3: Accessibility**
- Mobile-responsive design (Bootstrap framework)
- Keyboard navigation support recommended enhancement
- Screen reader compatibility future goal

## Maintenance & Support

**MAINT-1: Regular Tasks**
- Weekly backup of database and uploads directory
- Monthly dependency updates
- Quarterly security audit

**MAINT-2: Monitoring**
- Error log review daily
- Performance metrics weekly
- Analytics review monthly

**MAINT-3: Documentation**
- Keep README.md updated with setup instructions
- Document configuration changes
- Maintain API documentation for analytics endpoints

---

**Document Version:** 1.0
**Last Updated:** 2026-01-02
**Owner:** Tùng Huynh
**Reviewers:** Technical Team
