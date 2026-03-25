import type { Metadata } from "next";
import { Inter } from "next/font/google";
import "./globals.css";

const inter = Inter({ subsets: ["latin"] });

export const metadata: Metadata = {
  title: "Avatar Frame Creator - Create Custom Avatar Frames",
  description: "Create, customize, and share beautiful avatar frames with AI-powered background removal and professional editing tools.",
  keywords: ["avatar", "frame", "photo editor", "canvas", "background removal", "profile picture"],
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.Node;
}>) {
  return (
    <html lang="en" suppressHydrationWarning>
      <body className={inter.className}>{children}</body>
    </html>
  );
}
