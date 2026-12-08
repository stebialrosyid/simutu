import type { Metadata } from "next";
import "./globals.css";
import AppShell from "@/components/app-shell";\nimport AppearanceProvider from "@/components/appearance-provider";

export const metadata: Metadata = {
  title: "SIMUTU STEBIA",
  description: "Sistem Informasi Penjaminan Mutu Internal STEBIA",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="id"><body><AppearanceProvider><AppShell>{children}</AppShell></AppearanceProvider></body></html>;
}
