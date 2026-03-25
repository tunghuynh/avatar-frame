import { relations } from "drizzle-orm";
import {
  pgTable,
  varchar,
  text,
  timestamp,
  boolean,
  integer,
  decimal,
  serial,
  index,
  uniqueIndex,
} from "drizzle-orm/pg-core";

// ============================================================================
// Users Table (New for Next.js)
// ============================================================================

export const users = pgTable(
  "users",
  {
    id: varchar("id", { length: 32 }).primaryKey(),
    email: varchar("email", { length: 255 }).notNull().unique(),
    name: varchar("name", { length: 100 }),
    avatarUrl: varchar("avatar_url", { length: 500 }),
    provider: varchar("provider", { length: 50 }).notNull().default("email"),
    providerId: varchar("provider_id", { length: 255 }),
    createdAt: timestamp("created_at").defaultNow().notNull(),
    updatedAt: timestamp("updated_at").defaultNow().notNull(),
    lastLogin: timestamp("last_login"),
    isActive: boolean("is_active").default(true).notNull(),
    role: varchar("role", { length: 20 }).default("user").notNull(),
  },
  (table) => ({
    emailIdx: uniqueIndex("idx_users_email").on(table.email),
    providerIdx: index("idx_users_provider").on(table.provider, table.providerId),
    createdAtIdx: index("idx_users_created_at").on(table.createdAt),
  })
);

// ============================================================================
// Sessions Table (Better Auth)
// ============================================================================

export const sessions = pgTable(
  "sessions",
  {
    id: varchar("id", { length: 255 }).primaryKey(),
    userId: varchar("user_id", { length: 32 })
      .notNull()
      .references(() => users.id, { onDelete: "cascade" }),
    expiresAt: timestamp("expires_at").notNull(),
    createdAt: timestamp("created_at").defaultNow().notNull(),
    ipAddress: varchar("ip_address", { length: 45 }),
    userAgent: text("user_agent"),
  },
  (table) => ({
    userIdIdx: index("idx_sessions_user_id").on(table.userId),
    expiresAtIdx: index("idx_sessions_expires_at").on(table.expiresAt),
  })
);

// ============================================================================
// Accounts Table (OAuth Providers)
// ============================================================================

export const accounts = pgTable(
  "accounts",
  {
    id: varchar("id", { length: 255 }).primaryKey(),
    userId: varchar("user_id", { length: 32 })
      .notNull()
      .references(() => users.id, { onDelete: "cascade" }),
    provider: varchar("provider", { length: 50 }).notNull(),
    providerAccountId: varchar("provider_account_id", { length: 255 }).notNull(),
    accessToken: text("access_token"),
    refreshToken: text("refresh_token"),
    expiresAt: timestamp("expires_at"),
    tokenType: varchar("token_type", { length: 50 }),
    scope: text("scope"),
    createdAt: timestamp("created_at").defaultNow().notNull(),
    updatedAt: timestamp("updated_at").defaultNow().notNull(),
  },
  (table) => ({
    userIdIdx: index("idx_accounts_user_id").on(table.userId),
    providerIdx: index("idx_accounts_provider").on(table.provider),
    uniqueProviderAccount: uniqueIndex("unique_provider_account").on(
      table.provider,
      table.providerAccountId
    ),
  })
);

// ============================================================================
// Avatar Frames Table (Extended from PHP)
// ============================================================================

export const avatarFrames = pgTable(
  "avatar_frames",
  {
    uuid: varchar("uuid", { length: 32 }).primaryKey(),
    title: varchar("title", { length: 100 }).notNull(),
    description: varchar("description", { length: 255 }).notNull(),
    author: varchar("author", { length: 100 }).notNull(),

    // Legacy timestamp fields (preserved from PHP)
    createdAt: integer("created_at").notNull(), // UNIX timestamp
    expireDate: integer("expire_date").notNull(), // UNIX timestamp

    // New timestamp fields (for Next.js)
    createdAtTs: timestamp("created_at_ts"),
    expireDateTs: timestamp("expire_date_ts"),
    updatedAt: timestamp("updated_at").defaultNow(),

    // File paths
    image: varchar("image", { length: 255 }).notNull(), // Legacy local path
    imageUrl: varchar("image_url", { length: 500 }), // Cloud storage URL

    // Metadata
    ip: varchar("ip", { length: 45 }),
    passDelete: varchar("pass_delete", { length: 32 }), // Legacy MD5 hash

    // New fields for Next.js
    userId: varchar("user_id", { length: 32 }).references(() => users.id, {
      onDelete: "set null",
    }),
    isPublished: boolean("is_published").default(true).notNull(),
    isAnimated: boolean("is_animated").default(false).notNull(),
    frameType: varchar("frame_type", { length: 20 }).default("static").notNull(),
    viewCount: integer("view_count").default(0).notNull(),
  },
  (table) => ({
    createdAtIdx: index("idx_avatar_frames_created_at").on(table.createdAt),
    expireDateIdx: index("idx_avatar_frames_expire_date").on(table.expireDate),
    userIdIdx: index("idx_avatar_frames_user_id").on(table.userId),
    isPublishedIdx: index("idx_avatar_frames_is_published").on(table.isPublished),
    frameTypeIdx: index("idx_avatar_frames_frame_type").on(table.frameType),
    createdAtTsIdx: index("idx_avatar_frames_created_at_ts").on(table.createdAtTs),
    expireDateTsIdx: index("idx_avatar_frames_expire_date_ts").on(table.expireDateTs),
  })
);

// ============================================================================
// Avatar History Table (Analytics - Extended from PHP)
// ============================================================================

export const avatarHistory = pgTable(
  "avatar_history",
  {
    id: serial("id").primaryKey(),
    uuid: varchar("uuid", { length: 32 })
      .notNull()
      .references(() => avatarFrames.uuid, { onDelete: "cascade" }),
    eventTime: timestamp("event_time").notNull(),
    ip: varchar("ip", { length: 45 }),
    userAgent: text("user_agent"),
    latitude: decimal("latitude", { precision: 10, scale: 8 }),
    longitude: decimal("longitude", { precision: 11, scale: 8 }),

    // New fields for enhanced analytics
    eventType: varchar("event_type", { length: 20 }).default("download").notNull(),
    sessionId: varchar("session_id", { length: 255 }),
    referrer: varchar("referrer", { length: 500 }),
    deviceType: varchar("device_type", { length: 50 }),
  },
  (table) => ({
    uuidIdx: index("idx_avatar_history_uuid").on(table.uuid),
    eventTimeIdx: index("idx_avatar_history_event_time").on(table.eventTime),
    uuidEventIdx: index("idx_avatar_history_uuid_event").on(table.uuid, table.eventTime),
    eventTypeIdx: index("idx_avatar_history_event_type").on(table.eventType),
    sessionIdIdx: index("idx_avatar_history_session_id").on(table.sessionId),
  })
);

// ============================================================================
// Relations
// ============================================================================

export const usersRelations = relations(users, ({ many }) => ({
  sessions: many(sessions),
  accounts: many(accounts),
  frames: many(avatarFrames),
}));

export const sessionsRelations = relations(sessions, ({ one }) => ({
  user: one(users, {
    fields: [sessions.userId],
    references: [users.id],
  }),
}));

export const accountsRelations = relations(accounts, ({ one }) => ({
  user: one(users, {
    fields: [accounts.userId],
    references: [users.id],
  }),
}));

export const avatarFramesRelations = relations(avatarFrames, ({ one, many }) => ({
  user: one(users, {
    fields: [avatarFrames.userId],
    references: [users.id],
  }),
  history: many(avatarHistory),
}));

export const avatarHistoryRelations = relations(avatarHistory, ({ one }) => ({
  frame: one(avatarFrames, {
    fields: [avatarHistory.uuid],
    references: [avatarFrames.uuid],
  }),
}));

// ============================================================================
// Types
// ============================================================================

export type User = typeof users.$inferSelect;
export type NewUser = typeof users.$inferInsert;

export type Session = typeof sessions.$inferSelect;
export type NewSession = typeof sessions.$inferInsert;

export type Account = typeof accounts.$inferSelect;
export type NewAccount = typeof accounts.$inferInsert;

export type AvatarFrame = typeof avatarFrames.$inferSelect;
export type NewAvatarFrame = typeof avatarFrames.$inferInsert;

export type AvatarHistoryRecord = typeof avatarHistory.$inferSelect;
export type NewAvatarHistoryRecord = typeof avatarHistory.$inferInsert;
