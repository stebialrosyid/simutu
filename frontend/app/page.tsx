"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import { LayoutDashboard, Building2, GraduationCap, Users, ClipboardCheck, FileText, Settings, LogOut, Menu } from "lucide-react";

type CurrentUser = { name: string; roles: { name: string }[] };

type DashboardData = {
  institution: { name: string } | null;
  summary: { fakultas: number; program_studi: number; unit_kerja: number; pengguna: number | null };
  recent_activity: { action: string; entity_type: string | null; created_at: string; user_name: string | null }[] | null;
  note: string;
};

const menuPermissions:Record<string,string> = {
  "Master Data":"master-data.view",
  "Standar Mutu":"standards.view",
  "Evaluasi Diri":"self-evaluation.view",
  "Audit Mutu Internal":"audit.view",
  "Temuan & Tindak Lanjut":"audit.view",
  "Pengguna & Hak Akses":"users.view",
  "Laporan":"reports.view",
};

const menu = [
  ["Dashboard", LayoutDashboard],
  ["Master Data", Building2],
  ["Standar Mutu", FileText],
  ["Evaluasi Diri", ClipboardCheck],
  ["Audit Mutu Internal", ClipboardCheck],
  ["Temuan & Tindak Lanjut", FileText],
  ["RTM", Users],
  ["Monitoring PPEPP", GraduationCap],
  ["Laporan", FileText],
  ["Pengaturan", Settings],
  ["Pengguna & Hak Akses", Users],
] as const;

export default function Home() {
  const router = useRouter();
  const [data, setData] = useState<DashboardData | null>(null);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [permissions, setPermissions] = useState<string[]>([]);
  const [currentUser, setCurrentUser] = useState<CurrentUser | null>(null);

  useEffect(() => {
    const token = localStorage.getItem("simutu_token");
    if (!token) { router.replace("/login"); return; }
    api<{user: {name: string; roles: Array<{name: string; permissions: Array<{name: string}>}>}}>("/me").then(result => {
      setCurrentUser({ name: result.user.name, roles: result.user.roles.map(role => ({ name: role.name })) });
      setPermissions(result.user.roles.flatMap(role => role.permissions.map(permission => permission.name)));
    }).catch(() => {});
    api<DashboardData>("/dashboard")
      .then(setData)
      .catch((e: Error) => { setError(e.message); if (e.message.includes("Unauthenticated")) router.replace("/login"); })
      .finally(() => setLoading(false));
  }, [router]);

  async function logout() {
    try { await api("/logout", { method: "POST" }); } catch {}
    localStorage.removeItem("simutu_token");
    router.replace("/login");
  }

  const cards = [
    { label: "Fakultas", value: data?.summary.fakultas ?? "—", icon: Building2 },
    { label: "Program Studi", value: data?.summary.program_studi ?? "—", icon: GraduationCap },
    { label: "Unit Kerja", value: data?.summary.unit_kerja ?? "—", icon: ClipboardCheck },
    ...(data?.summary.pengguna !== null && data?.summary.pengguna !== undefined ? [{ label: "Pengguna", value: data.summary.pengguna, icon: Users }] : []),
  ];

  return (
    <div className="min-h-screen md:flex">
      <aside className={`${mobileMenu ? "block" : "hidden"} md:flex w-full md:w-64 bg-slate-950 text-white p-5 flex-col`}>
        <div className="mb-8"><div className="text-2xl font-bold tracking-wide">SIMUTU</div><div className="text-xs text-slate-400 mt-1">STEBIA · Penjaminan Mutu</div></div>
        <nav className="space-y-1 flex-1">
          {menu.filter(([label]) => !menuPermissions[label] || permissions.includes(menuPermissions[label])).map(([label, Icon], i) => label === "Master Data" ? <a key={label} href="/master-data" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : label === "Standar Mutu" ? <a key={label} href="/standards" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : label === "Evaluasi Diri" ? <a key={label} href="/self-evaluations" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : label === "Audit Mutu Internal" ? <a key={label} href="/ami" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : label === "Temuan & Tindak Lanjut" ? <a key={label} href="/ami/findings" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : label === "Pengguna & Hak Akses" ? <a key={label} href="/users" className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-slate-800"><Icon size={17}/>{label}</a> : <div key={label} className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm ${i === 0 ? "bg-blue-600 text-white" : "text-slate-300"}`}><Icon size={17}/>{label}</div>)}
        </nav>
        <button onClick={logout} className="flex items-center gap-3 text-sm text-slate-300 hover:text-white py-3"><LogOut size={17}/> Keluar</button>
      </aside>

      <main className="flex-1 min-w-0">
        <header className="bg-white border-b border-slate-200 px-5 md:px-8 py-4 flex items-center justify-between">
          <div className="flex items-center gap-3"><button className="md:hidden" onClick={() => setMobileMenu(!mobileMenu)}><Menu/></button><div><div className="font-semibold">Dashboard</div><div className="text-xs text-slate-500">Sistem Informasi Penjaminan Mutu Internal</div></div></div>
          <div className="text-right"><div className="text-sm font-medium text-slate-700">{currentUser?.name || "Memuat pengguna..."}</div><div className="text-xs text-slate-500">{currentUser?.roles.map(role => role.name).join(", ") || "Memuat peran..."}</div></div>
        </header>

        <div className="p-5 md:p-8 max-w-7xl mx-auto">
          <div className="mb-7">
            <p className="text-sm text-blue-700 font-semibold">Selamat Datang</p>
            <h1 className="text-2xl md:text-3xl font-bold mt-1">{"Sekolah Tinggi Ekonomi dan Bisnis Islam Al Rosyid Bojonegoro Jawa Timur"}</h1>
            <p className="text-slate-500 text-sm mt-2">Ringkasan pengelolaan penjaminan mutu perguruan tinggi.</p>
          </div>

          {error && <div className="mb-5 rounded-xl bg-red-50 text-red-700 p-4 text-sm">{error}</div>}
          {loading && <div className="mb-5 text-sm text-slate-500">Memuat data dashboard...</div>}

          <section className="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
            {cards.map(({label, value, icon: Icon}) => <div key={label} className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm"><div className="flex items-center justify-between"><span className="text-sm text-slate-500">{label}</span><span className="rounded-xl bg-blue-50 text-blue-700 p-2"><Icon size={20}/></span></div><div className="text-3xl font-bold mt-4">{value}</div><div className="text-xs text-slate-400 mt-1">Data master terdaftar</div></div>)}
          </section>

          <section className="grid lg:grid-cols-3 gap-5 mt-6">
            <div className="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
              <h2 className="font-semibold">Siklus Penjaminan Mutu</h2>
              <p className="text-xs text-slate-500 mt-1">Kerangka kerja PPEPP STEBIA</p>
              <div className="grid grid-cols-1 sm:grid-cols-5 gap-2 mt-5">
                {["Penetapan","Pelaksanaan","Evaluasi","Pengendalian","Peningkatan"].map((item, i) => <div key={item} className="rounded-xl bg-slate-50 border border-slate-200 p-3"><div className="text-xs text-blue-700 font-bold">0{i+1}</div><div className="text-sm font-semibold mt-2">{item}</div></div>)}
              </div>
              <div className="mt-5 rounded-xl bg-amber-50 border border-amber-100 p-4 text-sm text-amber-800">Modul operasional PPEPP akan diaktifkan pada tahap pengembangan berikutnya.</div>
            </div>
            <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
              <h2 className="font-semibold">Aktivitas Terbaru</h2>
              <div className="mt-4 space-y-4">
                {data?.recent_activity === null ? <p className="text-sm text-slate-400">Riwayat aktivitas hanya tersedia untuk Super Admin.</p> : data?.recent_activity?.length ? data.recent_activity.map((a, i) => <div key={i} className="border-b border-slate-100 pb-3"><div className="text-sm font-medium">{a.action}</div><div className="text-xs text-slate-500 mt-1">{a.user_name || "Sistem"} · {a.entity_type || "Aktivitas"}</div></div>) : <p className="text-sm text-slate-400">Belum ada aktivitas tercatat.</p>}
              </div>
            </div>
          </section>

          <div className="text-xs text-slate-400 mt-8">SIMUTU v0.1 · Fondasi aplikasi · Bahasa Indonesia</div>
        </div>
      </main>
    </div>
  );
}
