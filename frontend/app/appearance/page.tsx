"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { Check, Palette, ShieldCheck } from "lucide-react";
import { api } from "@/lib/api";

type Theme = "forest" | "apex" | "veltrix-dark" | "satria-signature";

const themes = [
  { id: "forest" as const, name: "STEBIA Forest", description: "Tema hijau institusional yang sudah menjadi identitas awal SATRIA.", sidebar: "#244936", accent: "#315d43", surface: "#f3f5f2", highlight: "#e6ede3" },
  { id: "apex" as const, name: "Apex Inspired", description: "Adaptasi gaya Apex Dashboard: navy modern, aksen teal-biru, panel bersih, dan hierarki visual yang tegas.", sidebar: "#202d43", accent: "#287d86", surface: "#f3f6f9", highlight: "#e5f0f2" },
  { id: "veltrix-dark" as const, name: "Veltrix Dark", description: "Tema gelap bergaya dashboard Veltrix: sidebar gelap, panel slate, kontras nyaman, dan aksen biru-teal.", sidebar: "#111827", accent: "#3b82f6", surface: "#0f172a", highlight: "#24344d" },
  { id: "satria-signature" as const, name: "SATRIA Signature", description: "Tema baru SATRIA: midnight navy, biru safir, teal, dan aksen emas hangat dengan tampilan premium-institusional.", sidebar: "#142440", accent: "#168b91", surface: "#f3f6fb", highlight: "#e8f1f7" },
] as const;

export default function AppearancePage() {
  const router = useRouter();
  const [theme, setTheme] = useState<Theme>("forest");
  const [selected, setSelected] = useState<Theme>("forest");
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState("");

  useEffect(() => {
    api<{user:{roles:{name:string}[]}}>("/me")
      .then(userResult => {
        if (!userResult.user.roles.some(role => role.name === "Super Admin")) { router.replace("/"); return null; }
        return api<{theme: Theme}>("/appearance");
      })
      .then(result => { if (result) { setTheme(result.theme); setSelected(result.theme); document.documentElement.dataset.simutuTheme = result.theme; } })
      .catch((error: Error) => setMessage(error.message))
      .finally(() => setLoading(false));
  }, [router]);

  async function applyTheme() {
    setSaving(true); setMessage("");
    try {
      const result = await api<{theme: Theme; message: string}>("/appearance", { method: "PUT", body: JSON.stringify({theme: selected}) });
      setTheme(result.theme);
      document.documentElement.dataset.simutuTheme = result.theme;
      setMessage(result.message);
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Tema gagal diterapkan.");
    } finally { setSaving(false); }
  }

  return (
    <main className="min-h-screen">
      <header><div className="mx-auto flex max-w-6xl items-center justify-between gap-4"><div><h1>Pengaturan Tampilan</h1><p className="mt-1 text-sm text-slate-500">Pilih identitas visual yang digunakan oleh seluruh pengguna SATRIA.</p></div><div className="rounded-xl bg-emerald-50 p-3 text-emerald-700"><Palette size={22}/></div></div></header>
      <div className="mx-auto max-w-6xl space-y-6 p-6">
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="flex items-start gap-3"><ShieldCheck className="mt-1 text-emerald-700" size={21}/><div><h2 className="font-bold text-slate-800">Tema global institusi</h2><p className="mt-1 text-sm leading-6 text-slate-500">Tema yang diterapkan akan digunakan pada dashboard dan seluruh halaman internal, termasuk ketika pengguna lain masuk dari perangkat berbeda.</p></div></div>
        </section>
        <section className="grid gap-5 md:grid-cols-2">
          {themes.map(item => <button type="button" key={item.id} onClick={() => setSelected(item.id)} className={"overflow-hidden rounded-2xl border bg-white p-3 text-left transition "+(selected===item.id?"border-emerald-600 ring-2 ring-emerald-100":"border-slate-200 hover:border-slate-300")}>
            <div className="overflow-hidden rounded-xl border border-slate-200" style={{background:item.surface}}>
              <div className="flex h-36">
                <div className="w-[27%] p-3" style={{background:item.sidebar}}><div className="mb-5 h-4 w-14 rounded bg-white/80"/><div className="space-y-2"><div className="h-2 rounded bg-white/50"/><div className="h-2 rounded bg-white/25"/><div className="h-2 rounded bg-white/25"/></div></div>
                <div className="flex-1 p-3"><div className="mb-3 h-3 w-24 rounded bg-slate-300"/><div className="mb-3 h-10 rounded-lg" style={{background:item.highlight}}/><div className="grid grid-cols-3 gap-2"><div className="h-12 rounded-lg bg-white shadow-sm"/><div className="h-12 rounded-lg bg-white shadow-sm"/><div className="h-12 rounded-lg bg-white shadow-sm"/></div><div className="mt-2 h-7 rounded-lg" style={{background:item.accent}}/></div>
              </div>
            </div>
            <div className="flex items-start justify-between gap-3 px-1 pt-4"><div><div className="font-bold text-slate-800">{item.name}</div><p className="mt-1 text-xs leading-5 text-slate-500">{item.description}</p></div><span className={"mt-1 grid h-6 w-6 shrink-0 place-items-center rounded-full border "+(selected===item.id?"border-emerald-600 bg-emerald-600 text-white":"border-slate-300 text-transparent")}><Check size={15}/></span></div>
          </button>)}
        </section>
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
          <div className="text-sm text-slate-500">{loading ? "Memuat pengaturan..." : message || "Pilih tema, lalu terapkan untuk seluruh pengguna."}</div>
          <button type="button" disabled={loading || saving || selected===theme} onClick={applyTheme} className="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">{saving?"Menerapkan...":"Terapkan Tema"}</button>
        </div>
      </div>
    </main>
  );
}
