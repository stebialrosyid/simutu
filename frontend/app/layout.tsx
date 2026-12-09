import type { Metadata } from "next";
import "./globals.css";
import AppShell from "@/components/app-shell";
import AppearanceProvider from "@/components/appearance-provider";

export const metadata: Metadata = {
  title: "SATRIA | STEBIA",
  description: "Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi — Sekolah Tinggi Ekonomi Bisnis Islam Al Rosyid.",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="id"><body><AppearanceProvider><AppShell>{children}</AppShell></AppearanceProvider></body></html>;
}
