import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "SIMUTU STEBIA",
  description: "Sistem Informasi Penjaminan Mutu Internal STEBIA",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="id"><body>{children}</body></html>;
}
