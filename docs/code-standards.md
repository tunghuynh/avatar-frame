# Code Standards & Conventions

**Project:** Avatar Frame Creator
**Last Updated:** 2026-01-02
**Enforcement:** Manual code review (automated linting recommended)

## PHP Coding Standards

### File Organization

**File Header:**
```php
<?php
// File: filename.php
// Purpose: Brief description of file functionality

// Security headers (if API endpoint)
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: tunghuynh.net");
```

**Structure:**
1. PHP opening tag
2. File header comment
3. Security headers (for APIs)
4. Require/include statements
5. Constants and configuration
6. Function definitions
7. Main execution logic

### Naming Conventions

**Variables:**
- Format: `camelCase`
- Examples: `$frameData`, `$userId`, `$hashedPassword`
- Boolean variables: `$isValid`, `$hasPermission`

**Database Columns:**
- Format: `snake_case`
- Examples: `created_at`, `pass_delete`, `event_time`
- Consistency: Match schema exactly in queries

**Functions:**
- Format: `snake_case`
- Examples: `fetch_history()`, `check_violation()`
- Verbs: Start with action verbs (get, set, validate, process)

**Constants:**
- Format: `SCREAMING_SNAKE_CASE`
- Examples: `CANVAS_ORIGINAL_SIZE`, `MAX_TITLE_LENGTH`
- Define at file top or in config file

**Files:**
- Format: `snake_case.php`
- Examples: `save_frame.php`, `cleanup_old_records.php`
- Descriptive: Indicate file purpose in name

### Database Access Patterns

**Standard Query Template:**
```php
// 1. Establish connection
require_once('../../connection/connection.php');

// 2. Check connection
if ($connect->connect_error) {
    die("Connection failed: " . $connect->connect_error);
}

// 3. Prepare statement
$stmt = $connect->prepare("SELECT column FROM table WHERE id = ?");

// 4. Bind parameters (explicit type)
$stmt->bind_param('s', $paramValue); // 's' = string, 'i' = int, 'd' = double

// 5. Execute
$stmt->execute();

// 6. Get result
$result = $stmt->get_result();
$data = $result->fetch_assoc();

// 7. Close resources
$stmt->close();
$connect->close();
```

**Rules:**
- **ALWAYS** use prepared statements (no exceptions)
- **NEVER** concatenate user input into SQL strings
- Explicitly specify parameter types in `bind_param()`
- Close statements and connections after use
- Handle connection errors before executing queries

**Parameter Types:**
```php
's' => string
'i' => integer
'd' => double/float
'b' => blob
```

**Multiple Parameters:**
```php
$stmt->bind_param('ssi', $name, $email, $age);
```

### Input Validation

**Server-Side Validation Pattern:**
```php
$errors = [];

// 1. Sanitize input
$title = trim($_POST['title'] ?? '');

// 2. Check required
if ($title === '') {
    $errors['title'] = 'Title must not be empty.';
}

// 3. Check constraints
elseif (mb_strlen($title) > 100) {
    $errors['title'] = 'Title must not exceed 100 characters.';
}

// 4. Return errors if any
if (!empty($errors)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}
```

**Rules:**
- Trim whitespace with `trim()`
- Use `mb_strlen()` for multi-byte strings
- Null coalescing operator `??` for optional fields
- Field-specific error messages
- Return early on validation failure

**Output Encoding:**
```php
// HTML output
echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');

// JSON output
echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
```

### Password Security

**Current Implementation (DEPRECATED):**
```php
// ❌ INSECURE - MD5 is cryptographically broken
$hashedPassword = md5($password);
```

**Recommended Implementation:**
```php
// ✅ SECURE - Use password_hash() with strong algorithm
$hashedPassword = password_hash($password, PASSWORD_ARGON2ID);

// Verification
if (password_verify($providedPassword, $storedHash)) {
    // Password correct
}
```

**Migration Plan:**
1. Add new column `pass_delete_bcrypt` to `avatar_frames`
2. On login, verify old MD5 hash
3. If valid, rehash with bcrypt and store in new column
4. Update all verification code to check new column
5. Drop old column after migration complete

### Error Handling

**API Responses:**
```php
// Success
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'data' => $result,
    'message' => 'Operation completed successfully'
]);

// Error
header('Content-Type: application/json', true, 400); // HTTP status code
echo json_encode([
    'success' => false,
    'errors' => ['field' => 'Error message'],
    'message' => 'Operation failed'
]);
```

**Logging:**
```php
// Error logging (server logs)
error_log("Failed to process frame: " . $stmt->error);

// User-facing messages (generic)
die(json_encode(['error' => 'An unexpected error occurred. Please try again.']));
```

**Rules:**
- Log detailed errors server-side
- Return generic errors to users (avoid exposing internals)
- Use HTTP status codes appropriately (200, 400, 401, 403, 404, 500)
- Consistent JSON structure for API responses

### File Operations

**Upload Handling:**
```php
// 1. Check upload errors
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    die("Upload failed");
}

// 2. Validate file type
$allowedTypes = ['image/png', 'image/jpeg', 'image/gif'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $_FILES['file']['tmp_name']);
if (!in_array($mimeType, $allowedTypes)) {
    die("Invalid file type");
}

// 3. Generate safe filename
$extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
$safeFilename = bin2hex(random_bytes(16)) . '.' . strtolower($extension);

// 4. Define upload directory
$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 5. Move uploaded file
$targetPath = $uploadDir . basename($safeFilename);
if (!move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
    die("Failed to save file");
}
```

**File Deletion:**
```php
// Always check existence before deleting
if (file_exists($path) && is_file($path)) {
    if (!@unlink($path)) {
        error_log("Failed to delete file: $path");
    }
}
```

**Rules:**
- Validate MIME type with `finfo_file()`, not just extension
- Generate random filenames to prevent collisions
- Use `basename()` to prevent directory traversal
- Check directory existence before operations
- Suppress errors with `@` operator, log failures

---

## JavaScript Coding Standards

### File Organization

**Structure:**
```javascript
// 1. Constants and configuration
const CANVAS_SIZE = 1080;
const API_ENDPOINT = '/avatar/frames/save_history.php';

// 2. State variables
let currentFrame = null;
let userImage = null;

// 3. Initialization functions
function initCanvas() { ... }

// 4. Event handlers
function handleUpload(e) { ... }

// 5. Utility functions
function showToast(message, color) { ... }

// 6. DOMContentLoaded or main execution
document.addEventListener('DOMContentLoaded', () => {
    initCanvas();
    attachEventListeners();
});
```

### Naming Conventions

**Variables:**
- Format: `camelCase`
- Examples: `frameImageObj`, `currentCurveMode`, `hashedPassword`
- Constants: `UPPER_SNAKE_CASE` (e.g., `CANVAS_ORIGINAL_SIZE`)

**Functions:**
- Format: `camelCase`
- Examples: `resizeCanvas()`, `applyCurve()`, `showTextPanel()`
- Event handlers: Prefix with `handle` or `on` (e.g., `handleUpload`, `onClick`)

**DOM Elements:**
- Format: `camelCase` for references
- Examples: `const fileInput = document.getElementById('fileInput');`
- jQuery: Use `$` prefix (e.g., `const $dateRangePicker = $('#dateRangePicker');`)

**CSS Classes:**
- Format: `kebab-case`
- Examples: `.frame-item`, `.btn-primary`, `.stat-card`
- BEM-like: `.block__element--modifier`

### Event Handling

**Standard Pattern:**
```javascript
// Attach event listeners in initialization
document.getElementById('btn-upload').onclick = () => {
    fileInput.click();
};

// Or addEventListener for multiple listeners
document.getElementById('btn-download').addEventListener('click', handleDownload);

function handleDownload(event) {
    event.preventDefault(); // Prevent default if needed
    // Handler logic
}
```

**Rules:**
- Use arrow functions for inline handlers
- Named functions for complex handlers
- Call `preventDefault()` when overriding default behavior
- Remove event listeners when no longer needed (avoid memory leaks)

### AJAX Requests

**Fetch API Pattern:**
```javascript
fetch('/api/endpoint', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        key: 'value'
    })
})
.then(response => {
    if (!response.ok) {
        throw new Error(`HTTP error ${response.status}`);
    }
    return response.json();
})
.then(data => {
    if (data.success) {
        // Handle success
    } else {
        // Handle error
        showToast(data.message, '#e34c4c');
    }
})
.catch(error => {
    console.error('Fetch error:', error);
    showToast('Network error, please try again', '#e34c4c');
});
```

**Rules:**
- Always check `response.ok` before parsing JSON
- Handle both server errors and network errors
- Provide user feedback via UI (toasts, alerts)
- Log errors to console for debugging
- Use appropriate HTTP methods (GET, POST, PUT, DELETE)

### Form Validation

**Client-Side Validation:**
```javascript
form.addEventListener('submit', (e) => {
    e.preventDefault();

    // Reset validation UI
    form.querySelectorAll('.is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });

    // Validate fields
    const password = document.getElementById('password').value;
    const rePassword = document.getElementById('re-password').value;

    if (password !== rePassword) {
        document.getElementById('password').classList.add('is-invalid');
        document.getElementById('re-password').classList.add('is-invalid');
        showToast('Passwords do not match!', '#e34c4c');
        return;
    }

    // Submit via AJAX
    const formData = new FormData(form);
    fetch('save_frame.php', { method: 'POST', body: formData })
        .then(/* handle response */);
});
```

**Rules:**
- Always `preventDefault()` on submit
- Reset validation state before re-validating
- Visual feedback with CSS classes (`.is-invalid`)
- User-friendly error messages
- Server-side validation is authoritative (client-side is UX enhancement)

### Canvas Manipulation (Fabric.js)

**Object Management:**
```javascript
// Add object to canvas
const textbox = new fabric.Textbox('Text', {
    left: canvas.width / 2,
    top: canvas.height / 2,
    originX: 'center',
    originY: 'center',
    fontSize: 40,
    fill: '#000000'
});
canvas.add(textbox);
canvas.setActiveObject(textbox);

// Remove object
canvas.remove(activeObject);

// Render changes
canvas.renderAll();
```

**Event Listeners:**
```javascript
canvas.on('selection:created', (opt) => {
    const obj = opt.target;
    if (obj && obj.isType('textbox')) {
        showTextPanel();
    }
});

canvas.on('selection:cleared', () => {
    hideTextPanel();
});
```

**Rules:**
- Always call `renderAll()` after modifications
- Check object type with `isType()` before operations
- Set `originX` and `originY` to `'center'` for easier positioning
- Use `setActiveObject()` to programmatically select objects
- Update `coords` after transformations with `setCoords()`

---

## CSS Coding Standards

### File Organization

**Structure:**
```css
/* 1. CSS Variables */
:root {
    --primary-color: #5271ff;
    --text-color: #2b3044;
    --border-radius: 12px;
}

/* 2. Reset/Base Styles */
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

/* 3. Typography */
h1, h2, h3 { ... }

/* 4. Layout */
.main-wrapper { ... }
.card { ... }

/* 5. Components */
.btn { ... }
.form-control { ... }

/* 6. Utilities */
.hide { display: none; }

/* 7. Media Queries */
@media (max-width: 768px) { ... }
```

### Naming Conventions

**Classes:**
- Format: `kebab-case`
- BEM-inspired: `.block__element--modifier`
- Examples:
  - `.frame-item` (block)
  - `.frame-item__title` (element)
  - `.frame-item--featured` (modifier)

**IDs:**
- Format: `camelCase` or `kebab-case` (consistent within file)
- Examples: `#canvas-container`, `#fileInput`
- Use sparingly (prefer classes for styling)

### CSS Variables

**Define in `:root`:**
```css
:root {
    --primary-color: #5271ff;
    --secondary-color: #3b5bf7;
    --accent-color: #ffb65d;
    --text-color: #2b3044;
    --border-radius: 12px;
    --shadow: 0 8px 20px rgba(130, 144, 175, 0.12);
    --transition: all 0.3s ease;
}
```

**Usage:**
```css
.btn-primary {
    background: var(--primary-color);
    border-radius: var(--border-radius);
    transition: var(--transition);
}
```

**Rules:**
- Use variables for colors, spacing, fonts
- Prefix with category (e.g., `--color-primary`, `--spacing-md`)
- Override in scoped selectors for themes

### Responsive Design

**Mobile-First Approach:**
```css
/* Base styles for mobile */
.card {
    padding: 15px;
    font-size: 14px;
}

/* Tablet and up */
@media (min-width: 768px) {
    .card {
        padding: 20px;
        font-size: 16px;
    }
}

/* Desktop and up */
@media (min-width: 1024px) {
    .card {
        padding: 28px;
        font-size: 18px;
    }
}
```

**Breakpoints:**
- Mobile: `< 768px`
- Tablet: `768px - 1023px`
- Desktop: `≥ 1024px`

**Rules:**
- Write base styles for smallest screens first
- Use `min-width` media queries to add complexity
- Test on real devices, not just browser devtools
- Use relative units (`em`, `rem`, `%`, `vw`, `vh`)

---

## Database Standards

### Table Naming

**Convention:** `snake_case` (singular or plural, be consistent)
- Examples: `avatar_frames`, `avatar_history`
- Avoid prefixes (e.g., `tbl_frames`)

### Column Naming

**Convention:** `snake_case`
- Primary keys: `id` or `uuid`
- Foreign keys: `[table]_id` or match referenced column
- Timestamps: `created_at`, `updated_at`, `deleted_at`
- Booleans: `is_active`, `has_permission`

### Data Types

**Strings:**
- `VARCHAR(n)`: Variable-length (title, email)
- `TEXT`: Long content (description, user_agent)
- `CHAR(n)`: Fixed-length (UUID, hashes)

**Numbers:**
- `INT`: Whole numbers (id, count)
- `BIGINT`: Large numbers (timestamp in milliseconds)
- `DECIMAL(p,s)`: Precise decimals (latitude, longitude, money)
- `FLOAT/DOUBLE`: Approximate decimals (avoid for currency)

**Dates/Times:**
- `DATETIME`: Specific date and time (event_time)
- `TIMESTAMP`: Auto-updating timestamp
- `DATE`: Date only (birth_date)
- `INT`: UNIX timestamp (created_at) - current usage

### Indexes

**Primary Key:**
```sql
PRIMARY KEY (id)
PRIMARY KEY (uuid)
```

**Foreign Key:**
```sql
FOREIGN KEY (uuid) REFERENCES avatar_frames(uuid) ON DELETE CASCADE
```

**Index:**
```sql
INDEX idx_created_at (created_at)
COMPOSITE INDEX idx_uuid_event (uuid, event_time)
```

**Rules:**
- Index columns used in WHERE, JOIN, ORDER BY
- Composite indexes for multi-column queries
- Avoid over-indexing (slows INSERT/UPDATE)
- Monitor query performance with `EXPLAIN`

---

## Security Standards

### SQL Injection Prevention

**✅ ALWAYS:**
```php
$stmt = $connect->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
```

**❌ NEVER:**
```php
$query = "SELECT * FROM users WHERE id = $userId"; // UNSAFE
$query = "SELECT * FROM users WHERE id = " . $_GET['id']; // UNSAFE
```

### XSS Prevention

**✅ ALWAYS:**
```php
echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');
```

**❌ NEVER:**
```php
echo $userInput; // UNSAFE
echo "<div>$userInput</div>"; // UNSAFE
```

### Password Security

**✅ RECOMMENDED:**
```php
$hash = password_hash($password, PASSWORD_ARGON2ID);
$isValid = password_verify($inputPassword, $hash);
```

**❌ DEPRECATED:**
```php
$hash = md5($password); // INSECURE
$hash = sha1($password); // INSECURE
```

### File Upload Security

**✅ REQUIRED:**
```php
// 1. Validate MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $_FILES['file']['tmp_name']);

// 2. Whitelist allowed types
$allowed = ['image/png', 'image/jpeg'];
if (!in_array($mimeType, $allowed)) die("Invalid file type");

// 3. Generate random filename
$filename = bin2hex(random_bytes(16)) . '.' . $extension;

// 4. Use basename() to prevent directory traversal
$targetPath = $uploadDir . basename($filename);
```

### CSRF Protection

**Recommended Implementation (currently missing):**
```php
// Generate token
session_start();
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Include in forms
echo '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';

// Validate on submission
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die("CSRF validation failed");
}
```

---

## Documentation Standards

### Inline Comments

**PHP:**
```php
// Single-line comment for brief explanations
/* Multi-line comment
   for longer descriptions
   spanning multiple lines */

/**
 * PHPDoc comment for functions
 *
 * @param string $uuid Frame identifier
 * @param int $days Number of days to fetch
 * @return array Array of usage data
 */
function fetch_history(string $uuid, int $days = 7): array {
    // Implementation
}
```

**JavaScript:**
```javascript
// Single-line comment for brief explanations
/* Multi-line comment for longer descriptions */

/**
 * JSDoc comment for functions
 *
 * @param {string} message - Toast message text
 * @param {string} color - Background color (hex)
 */
function showToast(message, color) {
    // Implementation
}
```

**Rules:**
- Comment "why", not "what" (code should be self-documenting)
- Update comments when code changes
- Avoid obvious comments (e.g., `// Set x to 5` for `x = 5`)
- Use PHPDoc/JSDoc for functions with parameters

### File Headers

**PHP Files:**
```php
<?php
/**
 * File: analytics.php
 * Purpose: Provide analytics data API for frame usage statistics
 *
 * Endpoints:
 *   GET /analytics.php?uuid={uuid}&start_date={date}&end_date={date}&time_unit={unit}
 *
 * Returns:
 *   JSON object with timeline, map data, and statistics
 *
 * @author Tùng Huynh
 * @version 1.0
 * @since 2025-01-01
 */
```

### README Files

**Required Sections:**
1. Project title and description
2. Features overview
3. Installation instructions
4. Configuration steps
5. Usage examples
6. API documentation (if applicable)
7. Troubleshooting
8. Contributing guidelines
9. License information

---

## Version Control Standards

### Git Commit Messages

**Format:**
```
<type>(<scope>): <subject>

<body>

<footer>
```

**Types:**
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code formatting (no logic change)
- `refactor`: Code restructuring (no behavior change)
- `perf`: Performance improvement
- `test`: Adding/updating tests
- `chore`: Maintenance tasks

**Examples:**
```
feat(analytics): Add geographic heatmap visualization

Implement Leaflet heatmap layer for visualizing usage distribution.
Requires Leaflet.heat plugin (optional dependency).

Closes #42

---

fix(upload): Validate MIME type with finfo_file()

Replace unreliable extension check with proper MIME type validation
to prevent upload of malicious files disguised as images.

Security: Prevents file upload bypass attacks
```

**Rules:**
- Limit subject line to 50 characters
- Capitalize subject line
- No period at end of subject
- Use imperative mood ("Add feature" not "Added feature")
- Separate subject from body with blank line
- Wrap body at 72 characters
- Explain "what" and "why", not "how"

### Branch Naming

**Format:** `<type>/<short-description>`

**Examples:**
- `feat/user-authentication`
- `fix/sql-injection-vulnerability`
- `docs/api-documentation`
- `refactor/database-layer`

**Rules:**
- Use lowercase and hyphens
- Be descriptive but concise
- Delete branches after merge

---

## Testing Standards

### PHP Unit Tests

**Structure:**
```php
use PHPUnit\Framework\TestCase;

class FrameValidationTest extends TestCase {
    public function testTitleValidation() {
        $validator = new FrameValidator();

        // Test empty title
        $result = $validator->validateTitle('');
        $this->assertFalse($result['valid']);

        // Test valid title
        $result = $validator->validateTitle('Valid Frame Title');
        $this->assertTrue($result['valid']);

        // Test too long title
        $result = $validator->validateTitle(str_repeat('a', 101));
        $this->assertFalse($result['valid']);
    }
}
```

**Rules:**
- One assertion per test method (ideally)
- Test edge cases (empty, null, max length, special characters)
- Use descriptive test method names
- Follow AAA pattern (Arrange, Act, Assert)

### JavaScript Tests

**Jest Example:**
```javascript
describe('Form Validation', () => {
    test('should reject mismatched passwords', () => {
        const password = 'secret123';
        const rePassword = 'secret456';

        const result = validatePasswords(password, rePassword);

        expect(result.valid).toBe(false);
        expect(result.error).toBe('Passwords do not match');
    });
});
```

### Integration Tests

**Test Scenarios:**
1. Full frame creation workflow (form → upload → database → display)
2. Analytics data flow (event tracking → query → visualization)
3. Deletion with password verification
4. Expired frame cleanup

---

## Performance Standards

### Database Queries

**Optimization Checklist:**
- [ ] Use `LIMIT` for result pagination
- [ ] Add indexes on WHERE/JOIN/ORDER BY columns
- [ ] Avoid `SELECT *` (specify needed columns)
- [ ] Use `EXPLAIN` to analyze query plan
- [ ] Cache frequently accessed data (Redis, Memcached)

**Example:**
```sql
-- ❌ Inefficient
SELECT * FROM avatar_frames ORDER BY created_at DESC;

-- ✅ Optimized
SELECT uuid, title, description, image FROM avatar_frames
ORDER BY created_at DESC
LIMIT 10;
```

### Frontend Performance

**Optimization Checklist:**
- [ ] Minify CSS and JavaScript
- [ ] Use CDN for libraries
- [ ] Lazy load images
- [ ] Defer non-critical JavaScript
- [ ] Enable GZIP compression
- [ ] Use browser caching headers

**Example:**
```html
<!-- Defer non-critical scripts -->
<script src="analytics.js" defer></script>

<!-- Lazy load images -->
<img src="placeholder.jpg" data-src="actual-image.jpg" loading="lazy">
```

---

## Code Review Checklist

### Pre-Submission

- [ ] Code follows naming conventions
- [ ] No hardcoded credentials or API keys
- [ ] All database queries use prepared statements
- [ ] User inputs sanitized and validated
- [ ] Error handling implemented
- [ ] Inline comments for complex logic
- [ ] No commented-out code (remove or explain)
- [ ] Tests written and passing
- [ ] Documentation updated

### Review Process

- [ ] Logic correctness and edge case handling
- [ ] Security vulnerabilities (SQL injection, XSS, CSRF)
- [ ] Performance considerations (N+1 queries, inefficient loops)
- [ ] Code duplication (DRY principle)
- [ ] Readability and maintainability
- [ ] Compliance with project standards
- [ ] Test coverage adequacy

---

**Document Version:** 1.0
**Last Updated:** 2026-01-02
**Status:** Living document (update as standards evolve)
**Enforcement:** Manual review (consider automated linting tools: PHP_CodeSniffer, ESLint, Stylelint)
