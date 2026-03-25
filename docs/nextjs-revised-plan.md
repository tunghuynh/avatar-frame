# Next.js Implementation Plan (Revised) - Avatar Frame Creator

**Project:** Avatar Frame Creator Next.js Upgrade
**Plan Updated:** 2026-01-03
**Deployment:** Static export to PHP hosting at `/avatar`
**Status:** Ready for Implementation

---

## Key Changes from Original Plan

### Technology Adjustments

**REMOVED:**
- ❌ PostgreSQL → Using MySQL instead
- ❌ Redis caching → No caching layer needed
- ❌ Better Auth → Direct Google OAuth integration
- ❌ Vercel-specific features → Platform-agnostic static export

**SIMPLIFIED:**
- ✅ MySQL database (existing infrastructure)
- ✅ Direct Google OAuth 2.0 with NextAuth.js
- ✅ Static file export with custom basePath `/avatar`
- ✅ Compatible with PHP hosting environment
- ✅ Minimal external dependencies

### Deployment Strategy

**Build Process:**
```bash
npm run build    # Generate static files
# Output: /out directory with static HTML/CSS/JS
# Copy /out/* to PHP hosting at /public_html/avatar/
```

**URL Structure:**
```
https://domain.com/avatar/              # Home page
https://domain.com/avatar/frames        # Frame gallery
https://domain.com/avatar/frames/[id]   # Frame editor
https://domain.com/avatar/dashboard     # User dashboard
```

---

## Revised Technology Stack

### Frontend
- **Framework:** Next.js 16+ (Static Export mode)
- **Language:** TypeScript 5.x
- **UI:** Tailwind CSS 4.x + minimal UI components
- **Canvas:** Fabric.js 6.x
- **State:** React Context (no Zustand)
- **Forms:** React Hook Form + Zod
- **Icons:** Lucide React

### Backend (API Routes)
- **Runtime:** Node.js 20+ (development only)
- **Database:** MySQL 8+ (existing)
- **ORM:** Drizzle ORM (MySQL adapter)
- **Auth:** NextAuth.js v5 (Google OAuth only)
- **File Upload:** Native PHP endpoints (reuse existing)

### Database
- **Primary:** MySQL 8+ (existing database)
- **Migration:** Drizzle Kit for migrations
- **Strategy:** Add-only, preserve existing schema

### External Services
- **Authentication:** Google OAuth 2.0 (via NextAuth.js)
- **Background Removal:** @imgly/background-removal (client-side only)
- **Media Processing:** ffmpeg.wasm (client-side)

### DevOps
- **Build:** Static export (`next export`)
- **Deployment:** Manual copy to PHP hosting
- **Assets:** Served from `/avatar/` base path

---

## Revised Package.json

```json
{
  "name": "avatar-frame-creator-nextjs",
  "version": "1.0.0",
  "private": true,
  "scripts": {
    "dev": "next dev",
    "build": "next build",
    "export": "next export",
    "start": "next start",
    "lint": "next lint",
    "db:generate": "drizzle-kit generate",
    "db:migrate": "drizzle-kit migrate"
  },
  "dependencies": {
    "next": "^15.1.3",
    "react": "^19.0.0",
    "react-dom": "^19.0.0",
    "next-auth": "^5.0.0-beta.25",
    "drizzle-orm": "^0.38.3",
    "mysql2": "^3.11.5",
    "fabric": "^6.5.2",
    "react-hook-form": "^7.54.2",
    "zod": "^3.24.1",
    "@hookform/resolvers": "^3.9.1",
    "sharp": "^0.33.5",
    "qrcode": "^1.5.4",
    "lucide-react": "^0.468.0",
    "clsx": "^2.1.1",
    "tailwind-merge": "^2.6.0",
    "date-fns": "^4.1.0"
  },
  "devDependencies": {
    "@types/node": "^22",
    "@types/react": "^19",
    "@types/react-dom": "^19",
    "@types/qrcode": "^1.5.5",
    "typescript": "^5.7",
    "tailwindcss": "^3.4",
    "postcss": "^8.4",
    "autoprefixer": "^10.4",
    "drizzle-kit": "^0.30",
    "eslint": "^9",
    "eslint-config-next": "^15"
  }
}
```

---

## Next.js Configuration for Static Export

### next.config.ts

```typescript
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "export", // Enable static export
  basePath: "/avatar", // Set base path for PHP hosting
  assetPrefix: "/avatar", // Prefix for all assets
  trailingSlash: true, // Add trailing slashes for better PHP compat
  images: {
    unoptimized: true, // Required for static export
  },
  // Disable features not supported in static export
  experimental: {
    // No server actions in static export
  },
};

export default nextConfig;
```

### Drizzle Config for MySQL

```typescript
import { defineConfig } from "drizzle-kit";

export default defineConfig({
  schema: "./lib/db/schema.ts",
  out: "./drizzle",
  dialect: "mysql",
  dbCredentials: {
    host: process.env.DATABASE_HOST!,
    user: process.env.DATABASE_USER!,
    password: process.env.DATABASE_PASSWORD!,
    database: process.env.DATABASE_NAME!,
  },
});
```

---

## Database Connection (MySQL)

### lib/db/index.ts

```typescript
import { drizzle } from "drizzle-orm/mysql2";
import mysql from "mysql2/promise";
import * as schema from "./schema";

// Create MySQL connection pool
const pool = mysql.createPool({
  host: process.env.DATABASE_HOST,
  user: process.env.DATABASE_USER,
  password: process.env.DATABASE_PASSWORD,
  database: process.env.DATABASE_NAME,
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0,
});

export const db = drizzle(pool, { schema, mode: "default" });
export type DB = typeof db;
```

---

## Authentication with NextAuth.js

### app/api/auth/[...nextauth]/route.ts

```typescript
import NextAuth from "next-auth";
import Google from "next-auth/providers/google";
import { DrizzleAdapter } from "@auth/drizzle-adapter";
import { db } from "@/lib/db";

export const { handlers, auth, signIn, signOut } = NextAuth({
  adapter: DrizzleAdapter(db),
  providers: [
    Google({
      clientId: process.env.GOOGLE_CLIENT_ID!,
      clientSecret: process.env.GOOGLE_CLIENT_SECRET!,
    }),
  ],
  basePath: "/avatar/api/auth",
  pages: {
    signIn: "/avatar/login",
    error: "/avatar/error",
  },
  session: {
    strategy: "database",
  },
  callbacks: {
    async session({ session, user }) {
      if (session?.user) {
        session.user.id = user.id;
        session.user.role = user.role;
      }
      return session;
    },
  },
});

export { handlers as GET, handlers as POST };
```

---

## MySQL Schema (Drizzle)

### lib/db/schema.ts (MySQL version)

```typescript
import { relations } from "drizzle-orm";
import {
  mysqlTable,
  varchar,
  text,
  timestamp,
  boolean,
  int,
  decimal,
  index,
  uniqueIndex,
} from "drizzle-orm/mysql-core";

// Users Table (NextAuth compatible)
export const users = mysqlTable(
  "users",
  {
    id: varchar("id", { length: 255 }).primaryKey(),
    name: varchar("name", { length: 255 }),
    email: varchar("email", { length: 255 }).notNull().unique(),
    emailVerified: timestamp("emailVerified"),
    image: varchar("image", { length: 500 }),
    role: varchar("role", { length: 20 }).default("user").notNull(),
    createdAt: timestamp("created_at").defaultNow().notNull(),
    updatedAt: timestamp("updated_at").defaultNow().onUpdateNow().notNull(),
  },
  (table) => ({
    emailIdx: uniqueIndex("email_idx").on(table.email),
  })
);

// NextAuth Sessions
export const sessions = mysqlTable(
  "sessions",
  {
    sessionToken: varchar("sessionToken", { length: 255 }).primaryKey(),
    userId: varchar("userId", { length: 255 })
      .notNull()
      .references(() => users.id, { onDelete: "cascade" }),
    expires: timestamp("expires").notNull(),
  },
  (table) => ({
    userIdIdx: index("userId_idx").on(table.userId),
  })
);

// NextAuth Accounts
export const accounts = mysqlTable(
  "accounts",
  {
    id: varchar("id", { length: 255 }).primaryKey(),
    userId: varchar("userId", { length: 255 })
      .notNull()
      .references(() => users.id, { onDelete: "cascade" }),
    type: varchar("type", { length: 255 }).notNull(),
    provider: varchar("provider", { length: 255 }).notNull(),
    providerAccountId: varchar("providerAccountId", { length: 255 }).notNull(),
    refresh_token: text("refresh_token"),
    access_token: text("access_token"),
    expires_at: int("expires_at"),
    token_type: varchar("token_type", { length: 255 }),
    scope: varchar("scope", { length: 255 }),
    id_token: text("id_token"),
    session_state: varchar("session_state", { length: 255 }),
  },
  (table) => ({
    userIdIdx: index("userId_idx").on(table.userId),
    providerProviderAccountIdIdx: uniqueIndex("provider_providerAccountId_idx").on(
      table.provider,
      table.providerAccountId
    ),
  })
);

// Avatar Frames (preserve existing structure)
export const avatarFrames = mysqlTable(
  "avatar_frames",
  {
    uuid: varchar("uuid", { length: 32 }).primaryKey(),
    title: varchar("title", { length: 100 }).notNull(),
    description: varchar("description", { length: 255 }).notNull(),
    author: varchar("author", { length: 100 }).notNull(),
    created_at: int("created_at").notNull(),
    expire_date: int("expire_date").notNull(),
    image: varchar("image", { length: 255 }).notNull(),
    ip: varchar("ip", { length: 45 }),
    pass_delete: varchar("pass_delete", { length: 32 }),

    // New fields
    user_id: varchar("user_id", { length: 255 }).references(() => users.id, {
      onDelete: "set null",
    }),
    is_published: boolean("is_published").default(true).notNull(),
    is_animated: boolean("is_animated").default(false).notNull(),
    frame_type: varchar("frame_type", { length: 20 }).default("static").notNull(),
    view_count: int("view_count").default(0).notNull(),
    updated_at: timestamp("updated_at").defaultNow().onUpdateNow(),
  },
  (table) => ({
    userIdIdx: index("user_id_idx").on(table.user_id),
    isPublishedIdx: index("is_published_idx").on(table.is_published),
    createdAtIdx: index("created_at_idx").on(table.created_at),
  })
);

// Avatar History (preserve existing structure)
export const avatarHistory = mysqlTable(
  "avatar_history",
  {
    id: int("id").primaryKey().autoincrement(),
    uuid: varchar("uuid", { length: 32 })
      .notNull()
      .references(() => avatarFrames.uuid, { onDelete: "cascade" }),
    event_time: timestamp("event_time").notNull(),
    ip: varchar("ip", { length: 45 }),
    user_agent: text("user_agent"),
    latitude: decimal("latitude", { precision: 10, scale: 8 }),
    longitude: decimal("longitude", { precision: 11, scale: 8 }),

    // New fields
    event_type: varchar("event_type", { length: 20 }).default("download").notNull(),
    session_id: varchar("session_id", { length: 255 }),
    referrer: varchar("referrer", { length: 500 }),
    device_type: varchar("device_type", { length: 50 }),
  },
  (table) => ({
    uuidIdx: index("uuid_idx").on(table.uuid),
    eventTimeIdx: index("event_time_idx").on(table.event_time),
  })
);
```

---

## API Integration Strategy

Since we're deploying as static files, API calls will go to PHP endpoints:

### Client-side API calls

```typescript
// lib/api/client.ts
const API_BASE = process.env.NEXT_PUBLIC_API_URL || "";

export async function createFrame(data: FormData) {
  const res = await fetch(`${API_BASE}/avatar/frames/save_frame.php`, {
    method: "POST",
    body: data,
  });
  return res.json();
}

export async function getFrames(params: { search?: string; sort?: string }) {
  const query = new URLSearchParams(params).toString();
  const res = await fetch(`${API_BASE}/avatar/frames/create.php?${query}`);
  return res.json();
}

// etc...
```

### Hybrid Approach

- **Static Pages:** Home, frame gallery (pre-rendered)
- **Dynamic Pages:** Frame editor, dashboard (client-side rendering)
- **API Calls:** Use existing PHP endpoints
- **Auth:** NextAuth.js with database sessions

---

## Deployment Process

### 1. Build Static Files

```bash
# Install dependencies
npm install

# Build for production
npm run build

# Static files generated in /out directory
```

### 2. File Structure After Build

```
/out/
├── avatar/
│   ├── index.html
│   ├── frames.html
│   ├── frames/
│   │   └── [id].html
│   ├── dashboard.html
│   ├── login.html
│   ├── _next/
│   │   ├── static/
│   │   │   ├── chunks/
│   │   │   └── css/
│   │   └── data/
│   └── api/
│       └── auth/
```

### 3. Deploy to PHP Hosting

```bash
# Copy files to hosting
cp -r out/avatar/* /public_html/avatar/

# Or via FTP
# Upload /out/avatar/* to hosting at /public_html/avatar/
```

### 4. Apache .htaccess Configuration

```apache
# /public_html/avatar/.htaccess
RewriteEngine On
RewriteBase /avatar/

# Handle client-side routing
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.html [L]

# Enable CORS for API calls
Header set Access-Control-Allow-Origin "*"
Header set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"
```

---

## Environment Variables

### .env.local (Development)

```env
# Database
DATABASE_HOST=localhost
DATABASE_USER=root
DATABASE_PASSWORD=password
DATABASE_NAME=avatar_db

# NextAuth.js
NEXTAUTH_URL=http://localhost:3000/avatar
NEXTAUTH_SECRET=your-secret-key-here-min-32-chars

# Google OAuth
GOOGLE_CLIENT_ID=your-google-client-id
GOOGLE_CLIENT_SECRET=your-google-client-secret

# API Base URL (for production API calls)
NEXT_PUBLIC_API_URL=https://yourdomain.com
```

### .env.production (Production Build)

```env
# Use production database
DATABASE_HOST=production-db-host
DATABASE_USER=production-user
DATABASE_PASSWORD=production-password
DATABASE_NAME=avatar_db

# Production URL
NEXTAUTH_URL=https://yourdomain.com/avatar
NEXTAUTH_SECRET=production-secret-key

# Google OAuth (production credentials)
GOOGLE_CLIENT_ID=production-google-client-id
GOOGLE_CLIENT_SECRET=production-google-client-secret

# API Base
NEXT_PUBLIC_API_URL=https://yourdomain.com
```

---

## Migration SQL Scripts (MySQL)

### 001_add_nextauth_tables.sql

```sql
-- Create NextAuth.js tables for MySQL

CREATE TABLE IF NOT EXISTS `users` (
  `id` VARCHAR(255) PRIMARY KEY,
  `name` VARCHAR(255),
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `emailVerified` TIMESTAMP NULL,
  `image` VARCHAR(500),
  `role` VARCHAR(20) NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
  INDEX `email_idx` (`email`)
);

CREATE TABLE IF NOT EXISTS `sessions` (
  `sessionToken` VARCHAR(255) PRIMARY KEY,
  `userId` VARCHAR(255) NOT NULL,
  `expires` TIMESTAMP NOT NULL,
  FOREIGN KEY (`userId`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `userId_idx` (`userId`)
);

CREATE TABLE IF NOT EXISTS `accounts` (
  `id` VARCHAR(255) PRIMARY KEY,
  `userId` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL,
  `provider` VARCHAR(255) NOT NULL,
  `providerAccountId` VARCHAR(255) NOT NULL,
  `refresh_token` TEXT,
  `access_token` TEXT,
  `expires_at` INT,
  `token_type` VARCHAR(255),
  `scope` VARCHAR(255),
  `id_token` TEXT,
  `session_state` VARCHAR(255),
  FOREIGN KEY (`userId`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE INDEX `provider_providerAccountId_idx` (`provider`, `providerAccountId`),
  INDEX `userId_idx` (`userId`)
);

CREATE TABLE IF NOT EXISTS `verification_tokens` (
  `identifier` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires` TIMESTAMP NOT NULL,
  PRIMARY KEY (`identifier`, `token`)
);
```

### 002_extend_avatar_frames.sql

```sql
-- Extend avatar_frames table (preserve existing columns)

ALTER TABLE `avatar_frames`
ADD COLUMN `user_id` VARCHAR(255) NULL,
ADD COLUMN `is_published` BOOLEAN DEFAULT TRUE NOT NULL,
ADD COLUMN `is_animated` BOOLEAN DEFAULT FALSE NOT NULL,
ADD COLUMN `frame_type` VARCHAR(20) DEFAULT 'static' NOT NULL,
ADD COLUMN `view_count` INT DEFAULT 0 NOT NULL,
ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Add foreign key
ALTER TABLE `avatar_frames`
ADD CONSTRAINT `fk_avatar_frames_user_id`
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- Add indexes
CREATE INDEX `user_id_idx` ON `avatar_frames`(`user_id`);
CREATE INDEX `is_published_idx` ON `avatar_frames`(`is_published`);
CREATE INDEX `created_at_idx` ON `avatar_frames`(`created_at`);
```

### 003_extend_avatar_history.sql

```sql
-- Extend avatar_history table

ALTER TABLE `avatar_history`
ADD COLUMN `event_type` VARCHAR(20) DEFAULT 'download' NOT NULL,
ADD COLUMN `session_id` VARCHAR(255) NULL,
ADD COLUMN `referrer` VARCHAR(500) NULL,
ADD COLUMN `device_type` VARCHAR(50) NULL;

-- Add indexes
CREATE INDEX `event_type_idx` ON `avatar_history`(`event_type`);
CREATE INDEX `session_id_idx` ON `avatar_history`(`session_id`);
```

---

## Simplified Timeline

| Phase | Duration | Key Deliverables |
|-------|----------|------------------|
| **Phase 1:** Setup | 2 days | Next.js + MySQL + NextAuth configured |
| **Phase 2:** Core UI | 3 days | Pages, layouts, basic components |
| **Phase 3:** Canvas Editor | 5 days | Fabric.js integration, layers, export |
| **Phase 4:** API Integration | 3 days | Connect to PHP endpoints |
| **Phase 5:** Testing | 2 days | Test static export, fix issues |
| **Phase 6:** Deploy | 1 day | Build & deploy to PHP hosting |

**Total: ~16 days (3 weeks)**

---

## Key Advantages of Revised Approach

✅ **Simpler Stack:** MySQL + NextAuth.js + Static export
✅ **No Vendor Lock-in:** Platform-agnostic static files
✅ **Reuse Infrastructure:** Existing MySQL database and PHP hosting
✅ **Cost Effective:** No Vercel/PostgreSQL costs
✅ **Easy Deployment:** Just copy files to hosting
✅ **Backward Compatible:** Coexist with existing PHP app

---

**Plan Version:** 2.0 (Revised)
**Last Updated:** 2026-01-03
**Status:** Ready for Implementation
