import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Enable static export for PHP hosting deployment
  output: "export",

  // Set base path for deployment at /avatar
  basePath: "/avatar",
  assetPrefix: "/avatar",

  // Add trailing slashes for better PHP server compatibility
  trailingSlash: true,

  // Image optimization not supported in static export
  images: {
    unoptimized: true,
  },

  // TypeScript and ESLint
  typescript: {
    // !! WARN !!
    // Allow production builds to complete even if there are type errors.
    // ignoreBuildErrors: false,
  },
  eslint: {
    // Allow production builds to complete even if there are ESLint errors.
    // ignoreDuringBuilds: false,
  },
};

export default nextConfig;
