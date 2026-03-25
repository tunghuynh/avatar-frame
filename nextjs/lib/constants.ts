/**
 * Application Constants
 */

// Canvas Settings
export const CANVAS_SIZE = 1080;
export const CANVAS_MIN_ZOOM = 0.1;
export const CANVAS_MAX_ZOOM = 5;

// File Upload Settings
export const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB
export const ALLOWED_IMAGE_TYPES = ["image/png", "image/jpeg", "image/gif", "image/webp"];
export const ALLOWED_EXTENSIONS = [".png", ".jpg", ".jpeg", ".gif", ".webp"];

// Frame Settings
export const DEFAULT_FRAME_EXPIRATION_DAYS = 30;
export const MAX_TITLE_LENGTH = 100;
export const MAX_DESCRIPTION_LENGTH = 255;
export const MAX_AUTHOR_LENGTH = 100;

// Pagination
export const FRAMES_PER_PAGE = 10;
export const MAX_FRAMES_PER_PAGE = 50;

// Analytics
export const ANALYTICS_DATE_RANGE_DAYS = 30;
export const TIME_UNITS = ["hour", "day", "week", "month"] as const;
export type TimeUnit = (typeof TIME_UNITS)[number];

// Event Types
export const EVENT_TYPES = {
  DOWNLOAD: "download",
  VIEW: "view",
  SHARE: "share",
} as const;

// Frame Types
export const FRAME_TYPES = {
  STATIC: "static",
  WEBP: "webp",
} as const;

// Export Formats
export const EXPORT_FORMATS = {
  PNG: "png",
  JPG: "jpg",
  MP4: "mp4",
  GIF: "gif",
  WEBP: "webp",
} as const;

// Preview Modes
export const PREVIEW_MODES = {
  CIRCLE: "circle",
  SQUARE: "square",
} as const;

// Layer Types
export const LAYER_TYPES = {
  BACKGROUND: "background",
  USER_IMAGE: "user_image",
  FOREGROUND: "foreground",
  TEXT: "text",
  STICKER: "sticker",
} as const;

// User Roles
export const USER_ROLES = {
  USER: "user",
  ADMIN: "admin",
} as const;

// Auth Providers
export const AUTH_PROVIDERS = {
  GOOGLE: "google",
  EMAIL: "email",
} as const;

// Activity Levels
export const ACTIVITY_LEVELS = {
  LOW: "Low",
  MODERATE: "Moderate",
  HIGH: "High",
} as const;

// Device Types
export const DEVICE_TYPES = {
  MOBILE: "mobile",
  TABLET: "tablet",
  DESKTOP: "desktop",
} as const;

// Google Fonts (same as PHP version)
export const GOOGLE_FONTS = [
  "Roboto",
  "Open Sans",
  "Lato",
  "Montserrat",
  "Oswald",
  "Source Sans Pro",
  "Raleway",
  "PT Sans",
  "Merriweather",
  "Nunito",
  "Playfair Display",
  "Dancing Script",
  "Pacifico",
  "Lobster",
  "Great Vibes",
  "Satisfy",
  "Comfortaa",
] as const;

// Image Filters
export const IMAGE_FILTERS = {
  NONE: "none",
  GRAYSCALE: "grayscale",
  SEPIA: "sepia",
  BRIGHTNESS: "brightness",
  CONTRAST: "contrast",
  SATURATE: "saturate",
  HUE_ROTATE: "hue-rotate",
} as const;

// Routes
export const ROUTES = {
  HOME: "/",
  LOGIN: "/login",
  REGISTER: "/register",
  DASHBOARD: "/dashboard",
  PROFILE: "/profile",
  FRAMES: "/frames",
  FRAME_DETAIL: "/frames/[id]",
  ABOUT: "/about",
  API_FRAMES: "/api/frames",
  API_UPLOAD: "/api/upload",
  API_ANALYTICS: "/api/analytics",
  API_QR: "/api/qr",
} as const;

// Error Messages
export const ERROR_MESSAGES = {
  INVALID_FILE_TYPE: "Invalid file type. Please upload PNG, JPG, or WebP images.",
  FILE_TOO_LARGE: `File size exceeds ${MAX_FILE_SIZE / 1024 / 1024}MB limit.`,
  UPLOAD_FAILED: "File upload failed. Please try again.",
  INVALID_UUID: "Invalid frame ID.",
  FRAME_NOT_FOUND: "Frame not found.",
  UNAUTHORIZED: "You are not authorized to perform this action.",
  AUTHENTICATION_REQUIRED: "Please sign in to continue.",
  INVALID_CREDENTIALS: "Invalid email or password.",
  NETWORK_ERROR: "Network error. Please check your connection.",
  UNKNOWN_ERROR: "An unexpected error occurred.",
} as const;

// Success Messages
export const SUCCESS_MESSAGES = {
  FRAME_CREATED: "Frame created successfully!",
  FRAME_UPDATED: "Frame updated successfully!",
  FRAME_DELETED: "Frame deleted successfully!",
  FRAME_PUBLISHED: "Frame published successfully!",
  FRAME_UNPUBLISHED: "Frame unpublished successfully!",
  PROFILE_UPDATED: "Profile updated successfully!",
  LOGOUT_SUCCESS: "Logged out successfully!",
} as const;

// API Rate Limits
export const RATE_LIMITS = {
  FRAME_CREATION: 10, // per hour
  FRAME_DELETION: 5, // per hour
  FILE_UPLOAD: 20, // per hour
} as const;

// Cache TTL (seconds)
export const CACHE_TTL = {
  FRAME_LIST: 300, // 5 minutes
  FRAME_DETAIL: 3600, // 1 hour
  ANALYTICS: 900, // 15 minutes
  USER_PROFILE: 1800, // 30 minutes
} as const;

// URLs
export const EXTERNAL_URLS = {
  REMOVE_BG_API: "https://api.remove.bg/v1.0/removebg",
  GOOGLE_FONTS_API: "https://fonts.googleapis.com/css2",
} as const;
