import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "SIMUTU Institut",
  description: "Sistem Informasi Penjaminan Mutu Internal Perguruan Tinggi",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="id"><body>{children}</body></html>;
}
