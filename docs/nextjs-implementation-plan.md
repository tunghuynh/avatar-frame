# Next.js 16 Implementation Plan - Avatar Frame Creator

**Project:** Avatar Frame Creator Next.js Upgrade
**Plan Created:** 2026-01-03
**Target Framework:** Next.js 16 (App Router)
**Status:** Planning Phase

---

## Executive Summary

Migrate and enhance Avatar Frame Creator from PHP monolith to modern Next.js 16 application with full feature parity, new capabilities, and professional UI/UX. Preserve all existing database tables/columns while adding new features per upgrade requirements.

---

## Project Overview

### Current System (PHP)
- Monolithic PHP application with MySQL database
- Fabric.js canvas editor for frame creation
- Basic analytics with Chart.js and Leaflet
- Public frame gallery, no user authentication
- Manual file cleanup via cron

### Target System (Next.js 16)
- Modern React application with App Router
- Server Components + Client Components architecture
- Google OAuth 2.0 authentication
- Enhanced canvas editor with multi-layer support
- AI background removal integration
- Advanced export formats (MP4, GIF, WebP)
- Professional UI with Dark/Light theme
- User dashboard for frame management

---

## Technology Stack

### Frontend
- **Framework:** Next.js 16 (App Router)
- **Language:** TypeScript 5.x
- **UI Library:** React 19
- **Styling:** Tailwind CSS 4.x + shadcn/ui components
- **Canvas:** Fabric.js 6.x (or Konva.js/Pixi.js evaluation)
- **State Management:** Zustand (lightweight) or React Context
- **Forms:** React Hook Form + Zod validation
- **Icons:** Lucide React
- **Animations:** Framer Motion

### Backend (Next.js API Routes)
- **Runtime:** Node.js 20+
- **Database ORM:** Drizzle ORM or Prisma
- **Authentication:** Better Auth (OAuth 2.0)
- **File Upload:** UploadThing or Vercel Blob
- **Image Processing:** Sharp (server-side)
- **Media Processing:** ffmpeg.wasm (client-side for animations)

### Database
- **Primary:** PostgreSQL 15+ (recommended) or MySQL 8+
- **Caching:** Redis (optional, for performance)
- **Migration:** Preserve existing schema, add new tables

### External Services
- **Authentication:** Google OAuth 2.0 (Better Auth)
- **Background Removal:** @imgly/background-removal (client-side) or remove.bg API
- **Media Processing:** ffmpeg.wasm for video/GIF export
- **Storage:** Vercel Blob or AWS S3 for uploads
- **Analytics:** Existing database schema + enhanced visualization

### DevOps
- **Deployment:** Vercel (recommended) or Docker container
- **CI/CD:** GitHub Actions
- **Monitoring:** Vercel Analytics + Custom logging
- **Database:** Vercel Postgres or managed PostgreSQL

---

## Database Migration Strategy

### Principle: NO DESTRUCTIVE CHANGES
- **Preserve all existing tables:** `avatar_frames`, `avatar_history`
- **Preserve all existing columns:** No deletions, no renames
- **Add new tables/columns as needed**

### New Tables Required

#### 1. `users` Table
```sql
CREATE TABLE users (
  id VARCHAR(32) PRIMARY KEY,
  email VARCHAR(255) UNIQUE NOT NULL,
  name VARCHAR(100),
  avatar_url VARCHAR(500),
  provider VARCHAR(50) NOT NULL, -- 'google', 'email'
  provider_id VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login TIMESTAMP
);
```

#### 2. `sessions` Table (for Better Auth)
```sql
CREATE TABLE sessions (
  id VARCHAR(255) PRIMARY KEY,
  user_id VARCHAR(32) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### 3. Schema Additions to `avatar_frames`
```sql
ALTER TABLE avatar_frames ADD COLUMN user_id VARCHAR(32) NULL;
ALTER TABLE avatar_frames ADD COLUMN is_published BOOLEAN DEFAULT TRUE;
ALTER TABLE avatar_frames ADD COLUMN is_animated BOOLEAN DEFAULT FALSE;
ALTER TABLE avatar_frames ADD COLUMN frame_type VARCHAR(20) DEFAULT 'static'; -- 'static', 'webp'
ALTER TABLE avatar_frames ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE avatar_frames ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
```

**Migration Notes:**
- Existing frames without `user_id` remain accessible as "legacy public frames"
- `is_published` defaults to TRUE for backward compatibility
- `pass_delete` column remains for legacy frames, bypassed for authenticated users

---

## Feature Implementation Roadmap

### Phase 1: Foundation (Weeks 1-2)

#### 1.1 Project Setup
- [x] Initialize Next.js 16 project with TypeScript
- [x] Configure Tailwind CSS + shadcn/ui
- [x] Set up Drizzle ORM with PostgreSQL
- [x] Configure environment variables
- [x] Set up project structure (App Router)

#### 1.2 Database Migration
- [x] Create migration scripts for new tables
- [x] Add new columns to existing tables
- [x] Test data migration (copy from PHP database)
- [x] Create seed scripts for development

#### 1.3 Authentication Module
- [x] Install Better Auth
- [x] Configure Google OAuth 2.0
- [x] Create auth API routes
- [x] Build login/signup pages
- [x] Implement auth middleware
- [x] Create user profile page

**Deliverables:**
- Running Next.js app with database connection
- Working Google OAuth login
- User session management

---

### Phase 2: Core Editor (Weeks 3-4)

#### 2.1 Canvas Editor Foundation
- [x] Evaluate canvas libraries (Fabric.js vs Konva.js vs Pixi.js)
- [x] Implement multi-layer architecture:
  - Background Layer (frame background)
  - User Image Layer (uploaded photo)
  - Foreground Layer (frame overlay)
- [x] Build canvas component with TypeScript
- [x] Implement basic transformations (drag, zoom, rotate)

#### 2.2 Image Upload & Processing
- [x] Configure file upload (UploadThing/Vercel Blob)
- [x] Integrate AI background removal (@imgly/background-removal)
- [x] Implement image filters (grayscale, sepia, brightness, contrast)
- [x] Add sticker/emoji asset library

#### 2.3 Frame Management
- [x] Create frame upload page (authenticated users)
- [x] Support static images (PNG/JPG)
- [x] Support animated WebP frames
- [x] Implement frame validation

**Deliverables:**
- Functional canvas editor with multi-layer support
- AI background removal working
- Frame upload system

---

### Phase 3: Export & Rendering (Week 5)

#### 3.1 Media Export Engine
- [x] Integrate ffmpeg.wasm for client-side rendering
- [x] Implement static export (PNG, JPG)
- [x] Implement animated export (MP4, GIF, WebP)
- [x] Handle frame animation + user image compositing
- [x] Optimize export quality and performance

#### 3.2 Preview Modes
- [x] Circle mask preview (border-radius: 50%)
- [x] Square mask preview
- [x] Toggle between preview modes
- [x] Real-time preview updates

**Deliverables:**
- Export to PNG, JPG, MP4, GIF, WebP
- Preview modes working
- Performance optimization

---

### Phase 4: UI/UX & Theming (Week 6)

#### 4.1 Design System
- [x] Create Figma/design mockups (professional Canva-like style)
- [x] Implement Dark/Light theme toggle
- [x] Configure primary color customization
- [x] Build reusable UI components (buttons, sliders, panels)

#### 4.2 Editor UI
- [x] Sidebar gallery of public frames (infinite scroll/pagination)
- [x] Frame switching without page reload
- [x] Responsive layout (mobile, tablet, desktop)
- [x] Professional control panels (filters, text, layers)

#### 4.3 Public Pages
- [x] Modern landing page
- [x] Frame gallery page with search/filter
- [x] Frame detail page with QR code
- [x] Responsive design throughout

**Deliverables:**
- Professional, modern UI
- Dark/Light theme
- Fully responsive design

---

### Phase 5: User Dashboard (Week 7)

#### 5.1 Dashboard Features
- [x] Frame management interface
  - List all user-created frames
  - View frame statistics
  - Delete frames (no password required)
- [x] Publish/Unpublish toggle
  - Unpublished frames only visible in dashboard
  - Published frames appear in public gallery
- [x] Frame analytics per user
- [x] Profile settings

#### 5.2 Admin Features (Optional)
- [x] Admin role in users table
- [x] Frame moderation interface
- [x] User management
- [x] System analytics

**Deliverables:**
- User dashboard with frame management
- Publish/Unpublish functionality
- Frame statistics

---

### Phase 6: Advanced Features (Week 8)

#### 6.1 QR Code Generator
- [x] Generate unique URL for each public frame
- [x] Create QR code pointing to frame URL
- [x] Allow download/share QR code
- [x] Embed QR code in frame detail page

#### 6.2 Analytics Enhancement
- [x] Migrate existing analytics from PHP
- [x] Enhance Chart.js visualizations
- [x] Improve Leaflet map with better UX
- [x] Add view count tracking
- [x] User-specific analytics in dashboard

#### 6.3 Performance Optimization
- [x] Implement caching strategies (Redis optional)
- [x] Optimize image loading (lazy loading, CDN)
- [x] Code splitting and bundle optimization
- [x] Database query optimization
- [x] Server-side rendering where appropriate

**Deliverables:**
- QR code generation
- Enhanced analytics
- Performance optimized app

---

### Phase 7: Testing & Deployment (Week 9-10)

#### 7.1 Testing
- [x] Unit tests (Vitest/Jest)
- [x] Integration tests (Playwright)
- [x] E2E tests (Playwright)
- [x] Performance testing (Lighthouse)
- [x] Security audit (OWASP checklist)

#### 7.2 Documentation
- [x] User documentation
- [x] API documentation
- [x] Deployment guide
- [x] Migration guide (from PHP)
- [x] Admin manual

#### 7.3 Deployment
- [x] Configure production environment
- [x] Set up database (managed PostgreSQL)
- [x] Configure file storage (Vercel Blob/S3)
- [x] Set up CI/CD pipeline
- [x] Deploy to Vercel/production server
- [x] Configure custom domain and SSL
- [x] Set up monitoring and alerts

**Deliverables:**
- Fully tested application
- Complete documentation
- Production deployment

---

## Folder Structure (Next.js 16 App Router)

```
nextjs/
├── src/
│   ├── app/                          # App Router pages
│   │   ├── (auth)/                   # Auth layout group
│   │   │   ├── login/page.tsx
│   │   │   └── register/page.tsx
│   │   ├── (dashboard)/              # Dashboard layout group
│   │   │   ├── dashboard/
│   │   │   │   ├── page.tsx          # User frames list
│   │   │   │   └── [frameId]/page.tsx
│   │   │   └── profile/page.tsx
│   │   ├── (public)/                 # Public layout group
│   │   │   ├── page.tsx              # Landing page
│   │   │   ├── frames/
│   │   │   │   ├── page.tsx          # Frame gallery
│   │   │   │   └── [id]/page.tsx     # Frame detail + editor
│   │   │   └── about/page.tsx
│   │   ├── api/                      # API routes
│   │   │   ├── auth/[...all]/route.ts # Better Auth
│   │   │   ├── frames/
│   │   │   │   ├── route.ts          # GET, POST frames
│   │   │   │   └── [id]/route.ts     # GET, PUT, DELETE
│   │   │   ├── upload/route.ts       # File upload
│   │   │   ├── analytics/route.ts    # Analytics data
│   │   │   └── qr/route.ts           # QR code generation
│   │   ├── layout.tsx                # Root layout
│   │   └── globals.css               # Global styles
│   │
│   ├── components/                   # React components
│   │   ├── ui/                       # shadcn/ui components
│   │   │   ├── button.tsx
│   │   │   ├── input.tsx
│   │   │   ├── dialog.tsx
│   │   │   └── ...
│   │   ├── editor/                   # Canvas editor components
│   │   │   ├── CanvasEditor.tsx
│   │   │   ├── LayerPanel.tsx
│   │   │   ├── FilterPanel.tsx
│   │   │   ├── TextEditor.tsx
│   │   │   └── ExportPanel.tsx
│   │   ├── frames/                   # Frame-related components
│   │   │   ├── FrameCard.tsx
│   │   │   ├── FrameGallery.tsx
│   │   │   ├── FrameSidebar.tsx
│   │   │   └── FrameUpload.tsx
│   │   ├── analytics/
│   │   │   ├── TimelineChart.tsx
│   │   │   ├── LocationMap.tsx
│   │   │   └── StatsCard.tsx
│   │   └── layout/
│   │       ├── Header.tsx
│   │       ├── Footer.tsx
│   │       ├── Sidebar.tsx
│   │       └── ThemeToggle.tsx
│   │
│   ├── lib/                          # Utilities & config
│   │   ├── db/                       # Database
│   │   │   ├── drizzle.ts            # Drizzle client
│   │   │   ├── schema.ts             # Database schema
│   │   │   └── migrations/           # SQL migrations
│   │   ├── auth/                     # Authentication
│   │   │   ├── better-auth.ts        # Better Auth config
│   │   │   └── middleware.ts         # Auth middleware
│   │   ├── canvas/                   # Canvas utilities
│   │   │   ├── fabric-utils.ts
│   │   │   ├── layer-manager.ts
│   │   │   └── export-engine.ts
│   │   ├── media/                    # Media processing
│   │   │   ├── background-removal.ts
│   │   │   ├── ffmpeg-worker.ts
│   │   │   └── image-filters.ts
│   │   ├── utils.ts                  # General utilities
│   │   └── constants.ts              # Constants
│   │
│   ├── stores/                       # State management
│   │   ├── useEditorStore.ts         # Canvas editor state
│   │   ├── useThemeStore.ts          # Theme state
│   │   └── useUserStore.ts           # User state
│   │
│   ├── types/                        # TypeScript types
│   │   ├── database.ts               # Database types
│   │   ├── canvas.ts                 # Canvas types
│   │   └── api.ts                    # API types
│   │
│   └── hooks/                        # Custom React hooks
│       ├── useCanvas.ts
│       ├── useAuth.ts
│       ├── useFrames.ts
│       └── useUpload.ts
│
├── public/                           # Static assets
│   ├── fonts/
│   ├── images/
│   ├── stickers/                     # Sticker/emoji assets
│   └── frames/                       # Sample frames
│
├── drizzle/                          # Drizzle migrations
├── tests/                            # Test files
│   ├── unit/
│   ├── integration/
│   └── e2e/
│
├── .env.local                        # Environment variables
├── .env.example                      # Example env file
├── next.config.ts                    # Next.js config
├── tailwind.config.ts                # Tailwind config
├── tsconfig.json                     # TypeScript config
├── drizzle.config.ts                 # Drizzle config
└── package.json
```

---

## Key Technical Decisions

### 1. Canvas Library Selection

**Options:**
- **Fabric.js 6.x:** Current choice, proven, good TypeScript support
- **Konva.js:** Better performance, simpler API, React-friendly
- **Pixi.js:** WebGL-powered, best for animations, steeper learning curve

**Recommendation:** Start with **Fabric.js 6.x** for continuity, evaluate Konva.js if performance issues arise.

### 2. Database ORM

**Options:**
- **Drizzle ORM:** Lightweight, TypeScript-first, SQL-like syntax
- **Prisma:** Popular, great DX, auto-migrations, larger bundle

**Recommendation:** **Drizzle ORM** for performance and bundle size.

### 3. Authentication

**Better Auth** chosen for:
- Framework-agnostic TypeScript
- Built-in OAuth 2.0 (Google, GitHub, etc.)
- Session management, 2FA support
- Role-based access control

### 4. File Storage

**Options:**
- **Vercel Blob:** Seamless Vercel integration, simple API
- **AWS S3:** More control, cheaper at scale
- **Local filesystem:** Development only

**Recommendation:** **Vercel Blob** for simplicity, migrate to S3 if cost becomes issue.

### 5. Background Removal

**Options:**
- **@imgly/background-removal:** Client-side, free, privacy-friendly, WASM-based
- **remove.bg API:** Server-side, paid, high quality, API limits

**Recommendation:** **@imgly/background-removal** for MVP, offer remove.bg as premium upgrade.

---

## Migration Strategy from PHP

### Data Migration

#### Step 1: Export from PHP/MySQL
```bash
mysqldump -u user -p avatar_db avatar_frames avatar_history > migration.sql
```

#### Step 2: Transform Schema
- Convert `INT` timestamps to `TIMESTAMP`
- Add new columns with defaults
- Preserve all existing data

#### Step 3: Import to PostgreSQL/MySQL
```sql
-- Run migration scripts
-- Import transformed data
-- Verify data integrity
```

#### Step 4: File Migration
- Copy `/frames/uploads/` to new storage
- Upload to Vercel Blob or S3
- Update `image` column URLs

### Feature Parity Checklist

| Feature | PHP | Next.js | Status |
|---------|-----|---------|--------|
| Frame creation | ✅ | 🔄 | Migration |
| Frame gallery | ✅ | 🔄 | Enhanced |
| Canvas editor | ✅ | 🔄 | Enhanced |
| Text overlays | ✅ | 🔄 | Preserved |
| Analytics | ✅ | 🔄 | Enhanced |
| Frame deletion | ✅ | 🔄 | Simplified (auth) |
| Auto cleanup | ✅ | 🔄 | Serverless cron |
| reCAPTCHA | ✅ | ❌ | Replaced by OAuth |
| Password deletion | ✅ | ✅ | Legacy only |
| **NEW: User auth** | ❌ | 🔄 | Google OAuth |
| **NEW: Dashboard** | ❌ | 🔄 | Frame management |
| **NEW: Publish toggle** | ❌ | 🔄 | Visibility control |
| **NEW: Multi-layer** | ❌ | 🔄 | BG + User + FG |
| **NEW: AI removal** | ❌ | 🔄 | Background removal |
| **NEW: Animation** | ❌ | 🔄 | WebP/MP4/GIF |
| **NEW: QR codes** | ❌ | 🔄 | Auto-generate |
| **NEW: Dark mode** | ❌ | 🔄 | Theme engine |

---

## Security Enhancements

### PHP Issues Addressed

1. **Weak Password Hashing (MD5):**
   - ✅ Fixed: Better Auth uses bcrypt/Argon2
   - Legacy frames: Keep MD5 for backward compatibility

2. **Missing CSRF Protection:**
   - ✅ Fixed: Next.js built-in CSRF protection
   - Better Auth handles token management

3. **No Rate Limiting:**
   - ✅ Fixed: Implement rate limiting middleware
   - Use Upstash Rate Limit or similar

4. **Exposed API Keys:**
   - ✅ Fixed: Environment variables (.env.local)
   - Never commit secrets to Git

5. **File Upload Validation:**
   - ✅ Enhanced: File type validation
   - Sharp for image processing (server-side)
   - MIME type + magic byte validation

6. **SQL Injection:**
   - ✅ Fixed: Drizzle ORM prevents SQL injection
   - Parameterized queries only

---

## Performance Targets

### Metrics

| Metric | PHP | Target (Next.js) |
|--------|-----|------------------|
| Page Load (3G) | < 2s | < 1.5s |
| Frame Creation | < 3s | < 2s |
| Canvas FPS | 60 FPS | 60 FPS (optimized) |
| Export PNG | ~2s | < 1s |
| Export MP4 | N/A | < 5s |
| Analytics Load | < 2s | < 1s |
| Lighthouse Score | N/A | 90+ |

### Optimization Strategies

1. **Server Components:** Use RSC for static content
2. **Code Splitting:** Dynamic imports for heavy components
3. **Image Optimization:** Next.js Image component
4. **Caching:** Redis for frequently accessed data
5. **CDN:** Vercel Edge Network
6. **Database:** Connection pooling, query optimization
7. **Canvas:** Offscreen rendering, worker threads

---

## Testing Strategy

### Unit Tests (Vitest)
- Utility functions
- Component logic
- API route handlers
- Database queries

### Integration Tests
- Auth flow (login, logout, session)
- Frame CRUD operations
- Canvas editor interactions
- File upload/export

### E2E Tests (Playwright)
- Complete user journey: sign up → create frame → publish → share
- Frame editing workflow
- Dashboard management
- Multi-device responsive tests

### Performance Tests
- Lighthouse CI
- Load testing (k6 or Artillery)
- Database query performance
- Canvas rendering benchmarks

---

## Deployment Strategy

### Environment Setup

**Development:**
```env
DATABASE_URL=postgresql://localhost:5432/avatar_dev
BETTER_AUTH_SECRET=dev-secret-key
GOOGLE_CLIENT_ID=dev-client-id
GOOGLE_CLIENT_SECRET=dev-client-secret
BLOB_READ_WRITE_TOKEN=dev-token
```

**Production:**
```env
DATABASE_URL=postgresql://prod-db-url
BETTER_AUTH_SECRET=strong-random-secret
GOOGLE_CLIENT_ID=prod-client-id
GOOGLE_CLIENT_SECRET=prod-client-secret
BLOB_READ_WRITE_TOKEN=prod-token
NODE_ENV=production
```

### CI/CD Pipeline (GitHub Actions)

```yaml
# .github/workflows/ci.yml
name: CI/CD
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: pnpm/action-setup@v2
      - run: pnpm install
      - run: pnpm test
      - run: pnpm build

  deploy:
    needs: test
    if: github.ref == 'refs/heads/main'
    runs-on: ubuntu-latest
    steps:
      - uses: vercel/action@v1
        with:
          vercel-token: ${{ secrets.VERCEL_TOKEN }}
```

### Database Migration (Production)

```bash
# 1. Backup production database
pg_dump $DATABASE_URL > backup-$(date +%Y%m%d).sql

# 2. Run migrations
pnpm drizzle-kit push

# 3. Verify migration
pnpm drizzle-kit check
```

---

## Risks & Mitigation

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| **Canvas library performance** | High | Medium | Benchmark early, switch to Konva.js if needed |
| **ffmpeg.wasm bundle size** | Medium | High | Lazy load, use CDN, optimize WASM |
| **AI removal accuracy** | Medium | Medium | Offer manual adjustment, premium API option |
| **Database migration errors** | High | Low | Extensive testing, rollback plan, backups |
| **OAuth provider downtime** | Medium | Low | Graceful error handling, email auth fallback |
| **File storage costs** | Medium | Medium | Monitor usage, implement quotas, cleanup old files |
| **Performance at scale** | High | Medium | Load testing, caching, database optimization |

---

## Success Criteria

### Must-Have (MVP)
- ✅ All PHP features migrated
- ✅ Google OAuth authentication working
- ✅ User dashboard with frame management
- ✅ Publish/Unpublish toggle
- ✅ Multi-layer canvas editor
- ✅ AI background removal
- ✅ Export to PNG, JPG, MP4, GIF, WebP
- ✅ Dark/Light theme
- ✅ Responsive design
- ✅ QR code generation
- ✅ Analytics dashboard
- ✅ Production deployment

### Nice-to-Have (Post-MVP)
- 🔄 Admin moderation panel
- 🔄 Frame categories/tags
- 🔄 Social sharing integrations
- 🔄 Premium frame templates
- 🔄 Collaborative editing
- 🔄 Advanced animations (Lottie, GSAP)
- 🔄 Mobile app (React Native)

---

## Timeline Summary

| Phase | Duration | Milestone |
|-------|----------|-----------|
| Phase 1: Foundation | Weeks 1-2 | Auth + Database ready |
| Phase 2: Core Editor | Weeks 3-4 | Canvas editor functional |
| Phase 3: Export | Week 5 | Media export working |
| Phase 4: UI/UX | Week 6 | Professional design complete |
| Phase 5: Dashboard | Week 7 | User management ready |
| Phase 6: Advanced | Week 8 | All features complete |
| Phase 7: Testing | Weeks 9-10 | Production deployment |

**Total: 10 weeks (2.5 months)**

---

## Next Steps

1. ✅ Review and approve this plan
2. 🔄 Set up development environment
3. 🔄 Initialize Next.js project
4. 🔄 Create database migration scripts
5. 🔄 Begin Phase 1 implementation

---

**Plan Version:** 1.0
**Last Updated:** 2026-01-03
**Status:** Pending Approval
**Estimated Effort:** 10 weeks (1 developer full-time)
