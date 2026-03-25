import { z } from "zod";
import {
  MAX_TITLE_LENGTH,
  MAX_DESCRIPTION_LENGTH,
  MAX_AUTHOR_LENGTH,
  MAX_FILE_SIZE,
  ALLOWED_IMAGE_TYPES,
} from "./constants";

/**
 * Validation schemas using Zod
 */

// Frame Creation Schema
export const createFrameSchema = z.object({
  title: z
    .string()
    .min(1, "Title is required")
    .max(MAX_TITLE_LENGTH, `Title must not exceed ${MAX_TITLE_LENGTH} characters`),
  description: z
    .string()
    .min(1, "Description is required")
    .max(MAX_DESCRIPTION_LENGTH, `Description must not exceed ${MAX_DESCRIPTION_LENGTH} characters`),
  author: z
    .string()
    .min(1, "Author name is required")
    .max(MAX_AUTHOR_LENGTH, `Author name must not exceed ${MAX_AUTHOR_LENGTH} characters`),
  isPublished: z.boolean().default(true),
  isAnimated: z.boolean().default(false),
  frameType: z.enum(["static", "webp"]).default("static"),
});

export type CreateFrameInput = z.infer<typeof createFrameSchema>;

// Frame Update Schema
export const updateFrameSchema = createFrameSchema.partial().extend({
  uuid: z.string().length(32, "Invalid UUID"),
});

export type UpdateFrameInput = z.infer<typeof updateFrameSchema>;

// User Registration Schema
export const registerSchema = z.object({
  email: z.string().email("Invalid email address"),
  name: z.string().min(1, "Name is required").max(100, "Name too long"),
  password: z.string().min(8, "Password must be at least 8 characters"),
  confirmPassword: z.string(),
}).refine((data) => data.password === data.confirmPassword, {
  message: "Passwords do not match",
  path: ["confirmPassword"],
});

export type RegisterInput = z.infer<typeof registerSchema>;

// User Login Schema
export const loginSchema = z.object({
  email: z.string().email("Invalid email address"),
  password: z.string().min(1, "Password is required"),
});

export type LoginInput = z.infer<typeof loginSchema>;

// Profile Update Schema
export const updateProfileSchema = z.object({
  name: z.string().min(1, "Name is required").max(100, "Name too long"),
  avatarUrl: z.string().url().optional(),
});

export type UpdateProfileInput = z.infer<typeof updateProfileSchema>;

// Analytics Query Schema
export const analyticsQuerySchema = z.object({
  uuid: z.string().length(32, "Invalid UUID"),
  startDate: z.string().datetime().optional(),
  endDate: z.string().datetime().optional(),
  timeUnit: z.enum(["hour", "day", "week", "month"]).default("day"),
});

export type AnalyticsQueryInput = z.infer<typeof analyticsQuerySchema>;

// File Upload Schema
export const fileUploadSchema = z.object({
  file: z
    .instanceof(File)
    .refine((file) => file.size <= MAX_FILE_SIZE, "File size exceeds 10MB limit")
    .refine(
      (file) => ALLOWED_IMAGE_TYPES.includes(file.type),
      "Invalid file type. Only PNG, JPG, GIF, and WebP are allowed"
    ),
});

export type FileUploadInput = z.infer<typeof fileUploadSchema>;

// Frame Search Schema
export const frameSearchSchema = z.object({
  query: z.string().optional(),
  sortBy: z.enum(["newest", "popular"]).default("newest"),
  page: z.number().int().positive().default(1),
  limit: z.number().int().positive().max(50).default(10),
  isPublished: z.boolean().optional(),
  userId: z.string().length(32).optional(),
});

export type FrameSearchInput = z.infer<typeof frameSearchSchema>;

// Event Tracking Schema
export const trackEventSchema = z.object({
  uuid: z.string().length(32, "Invalid UUID"),
  eventType: z.enum(["download", "view", "share"]).default("download"),
  timestamp: z.string().datetime(),
  latitude: z.number().min(-90).max(90).optional(),
  longitude: z.number().min(-180).max(180).optional(),
  sessionId: z.string().optional(),
  referrer: z.string().optional(),
  deviceType: z.enum(["mobile", "tablet", "desktop"]).optional(),
});

export type TrackEventInput = z.infer<typeof trackEventSchema>;

// QR Code Generation Schema
export const qrCodeSchema = z.object({
  uuid: z.string().length(32, "Invalid UUID"),
  size: z.number().int().positive().max(1000).default(300),
  format: z.enum(["png", "svg"]).default("png"),
});

export type QRCodeInput = z.infer<typeof qrCodeSchema>;
