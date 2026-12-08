"use client";

import { useEffect } from "react";\nimport { usePathname } from "next/navigation";
import { api } from "@/lib/api";

export default function AppearanceProvider({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();\n\n  useEffect(() => {
    if (!localStorage.getItem("simutu_token")) return;
    api<{ theme: string }>("/appearance")
      .then(({ theme }) => {
        document.documentElement.dataset.simutuTheme = theme === "apex" ? "apex" : "forest";
      })
      .catch(() => {
        document.documentElement.dataset.simutuTheme = "forest";
      });
  }, [pathname]);
  return <>{children}</>;
}
