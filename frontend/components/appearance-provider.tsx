"use client";

import { useEffect } from "react";
import { usePathname } from "next/navigation";
import { api } from "@/lib/api";

export default function AppearanceProvider({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();

  useEffect(() => {
    if (!localStorage.getItem("simutu_token")) return;
    api<{ theme: string }>("/appearance")
      .then(({ theme }) => {
        document.documentElement.dataset.simutuTheme = ["forest", "apex", "veltrix-dark", "satria-signature"].includes(theme) ? theme : "forest";
      })
      .catch(() => {
        document.documentElement.dataset.simutuTheme = "forest";
      });
  }, [pathname]);
  return <>{children}</>;
}
