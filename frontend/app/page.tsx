"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import {
  LayoutDashboard, Building2, GraduationCap, Users, ClipboardCheck,
  FileText, Settings, LogOut, Menu, X, ShieldCheck, Activity, Sparkles
} from "lucide-react";

type CurrentUser = { name: string; roles: { name: string }[] };
type DashboardData = {
  institution: { name: string } | null;
  summary: { fakultas: number; program_studi: number; unit_kerja: number; pengguna: number | null };
  recent_activity: { action: string; entity_type: string | null; created_at: string; user_name: string | null }[] | null;
  note: string;
};

const menuPermissions: Record<string, string> = {
  "Master Data": "master-data.view",
  "Standar Mutu": "standards.view",
  "Evaluasi Diri": "self-evaluation.view",
  "Audit Mutu Internal": "audit.view",
  "Temuan & Tindak Lanjut": "audit.view",
  "Pengguna & Hak Akses": "users.view",
  "Laporan": "reports.view",
};

const menu = [
  ["Dashboard", LayoutDashboard, "/", null],
  ["Master Data", Building2, "/master-data", "master-data.view"],
  ["Standar Mutu", FileText, "/standards", "standards.view"],
  ["Evaluasi Diri", ClipboardCheck, "/self-evaluations", "self-evaluation.view"],
  ["Audit Mutu Internal", ClipboardCheck, "/ami", "audit.view"],
  ["Temuan & Tindak Lanjut", FileText, "/ami/findings", "audit.view"],
  ["RTM", Users, null, null],
  ["Monitoring PPEPP", GraduationCap, null, null],
  ["Laporan", FileText, null, "reports.view"],
  ["Pengaturan", Settings, null, null],
  ["Pengguna & Hak Akses", Users, "/users", "users.view"],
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
    api<{ user: { name: string; roles: Array<{ name: string; permissions: Array<{ name: string }> }> } }>("/me")
      .then(result => {
        setCurrentUser({ name: result.user.name, roles: result.user.roles.map(role => ({ name: role.name })) });
        setPermissions(result.user.roles.flatMap(role => role.permissions.map(permission => permission.name)));
      }).catch(() => {});
    api<DashboardData>("/dashboard")
      .then(setData)
      .catch((e: Error) => {
        setError(e.message);
        if (e.message.includes("Unauthenticated")) router.replace("/login");
      })
      .finally(() => setLoading(false));
  }, [router]);

  async function logout() {
    try { await api("/logout", { method: "POST" }); } catch {}
    localStorage.removeItem("simutu_token");
    router.replace("/login");
  }

  const cards = [
    { label: "Fakultas", value: data?.summary.fakultas ?? "—", icon: Building2, note: "Fakultas terdaftar" },
    { label: "Program Studi", value: data?.summary.program_studi ?? "—", icon: GraduationCap, note: "Program studi terdaftar" },
    { label: "Unit Kerja", value: data?.summary.unit_kerja ?? "—", icon: ClipboardCheck, note: "Unit kerja terdaftar" },
    ...(data?.summary.pengguna !== null && data?.summary.pengguna !== undefined
      ? [{ label: "Pengguna", value: data.summary.pengguna, icon: Users, note: "Akun pengguna aktif" }] : []),
  ];

  const initials = (currentUser?.name || "SIMUTU").split(" ").slice(0, 2).map(part => part[0]).join("").toUpperCase();

  return (
    <div className="simutu-app">
      <aside className={`simutu-sidebar ${mobileMenu ? "simutu-sidebar-open" : ""}`}>
        <div className="simutu-brand">
          <div className="simutu-brand-mark"><ShieldCheck size={23} /></div>
          <div><div className="simutu-brand-name">SIMUTU</div><div className="simutu-brand-sub">STEBIA · Quality System</div></div>
        </div>
        <div className="simutu-nav-label">Workspace</div>
        <nav className="simutu-nav">
          {menu.filter(([label]) => !menuPermissions[label] || permissions.includes(menuPermissions[label])).map(([label, Icon, href]) => {
            const active = label === "Dashboard";
            return href
              ? <a key={label} href={href} onClick={() => setMobileMenu(false)} className={active ? "simutu-nav-active" : ""}><Icon size={17} />{label}</a>
              : <div key={label} className="simutu-nav-static" style={{ opacity: .62, cursor: "default" }}><Icon size={17} />{label}</div>;
          })}
        </nav>
        <div className="simutu-sidebar-foot">
          <button onClick={logout} className="simutu-logout"><LogOut size={17} /> Keluar dari sistem</button>
          <div className="text-[10px] text-slate-500 mt-2">SIMUTU STEBIA · v0.1</div>
        </div>
      </aside>

      <main className="simutu-main">
        <header className="simutu-topbar">
          <div className="flex items-center gap-3">
            <button className="simutu-mobile-toggle" aria-label={mobileMenu ? "Tutup menu" : "Buka menu"} onClick={() => setMobileMenu(!mobileMenu)}>
              {mobileMenu ? <X size={21} /> : <Menu size={21} />}
            </button>
            <div><div className="simutu-topbar-title">Dashboard</div><div className="simutu-topbar-sub">Sistem Informasi Penjaminan Mutu Internal</div></div>
          </div>
          <div className="simutu-user-chip">
            <div className="simutu-avatar">{initials}</div>
            <div className="hidden sm:block"><div className="simutu-user-name">{currentUser?.name || "Memuat pengguna..."}</div><div className="simutu-user-role">{currentUser?.roles.map(role => role.name).join(", ") || "Memuat peran..."}</div></div>
          </div>
        </header>

        <div className="simutu-content">
          <div className="simutu-hero">
            <div className="simutu-hero-copy">
              <div className="simutu-hero-kicker"><Sparkles size={12} className="inline mr-2" /> Quality Assurance · STEBIA</div>
              <h1>Satu Sistem untuk Mutu yang Lebih Terukur.</h1>
              <p>{data?.institution?.name || "Sekolah Tinggi Ekonomi dan Bisnis Islam Al Rosyid Bojonegoro Jawa Timur"} · Pusat kendali penjaminan mutu, evaluasi, dan peningkatan berkelanjutan institusi.</p>
            </div>
            <div className="simutu-hero-icon"><Activity size={43} strokeWidth={1.5} /></div>
          </div>

          <div className="flex items-end justify-between gap-4 mt-8 mb-4">
            <div><div className="simutu-eyebrow">Institution overview</div><h2 className="text-lg font-extrabold text-slate-800 mt-1">Ringkasan Institusi</h2></div>
            <div className="text-[11px] text-slate-400">{loading ? "Memuat data..." : "Data terkini"}</div>
          </div>

          {error && <div className="simutu-alert">{error}</div>}
          <section className="simutu-stat-grid">
            {cards.map(({ label, value, icon: Icon, note }) => (
              <div key={label} className="simutu-stat-card">
                <div className="simutu-stat-top"><span>{label}</span><span className="simutu-stat-icon"><Icon size={19} /></span></div>
                <div className="simutu-stat-value">{value}</div>
                <div className="simutu-stat-note">{note}</div>
              </div>
            ))}
          </section>

          <section className="simutu-panel-grid">
            <div className="simutu-panel">
              <div className="flex items-start justify-between gap-3">
                <div><div className="simutu-panel-title">Siklus Penjaminan Mutu</div><div className="simutu-panel-subtitle">Kerangka kerja PPEPP · peningkatan mutu berkelanjutan</div></div>
                <div className="simutu-stat-icon"><ShieldCheck size={19} /></div>
              </div>
              <div className="simutu-ppepp-grid">
                {["Penetapan", "Pelaksanaan", "Evaluasi", "Pengendalian", "Peningkatan"].map((item, i) => (
                  <div key={item} className="simutu-ppepp-step"><div className="simutu-ppepp-number">0{i + 1} / PPEPP</div><div className="simutu-ppepp-name">{item}</div></div>
                ))}
              </div>
              <div className="mt-5 rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-xs leading-6 text-blue-800">
                Fondasi siklus mutu telah disiapkan. Modul operasional akan terus disempurnakan secara bertahap.
              </div>
            </div>

            <div className="simutu-panel">
              <div className="flex items-start justify-between gap-3"><div><div className="simutu-panel-title">Aktivitas Terbaru</div><div className="simutu-panel-subtitle">Jejak aktivitas pengelolaan sistem</div></div><div className="simutu-stat-icon"><Activity size={18} /></div></div>
              <div className="mt-3">
                {data?.recent_activity === null
                  ? <p className="text-xs text-slate-400 leading-6 mt-3">Riwayat aktivitas hanya tersedia untuk Super Admin.</p>
                  : data?.recent_activity?.length
                    ? data.recent_activity.map((a, i) => <div key={i} className="simutu-activity-item"><div className="flex gap-3"><span className="simutu-activity-dot" /><div><div className="simutu-activity-title">{a.action}</div><div className="simutu-activity-meta">{a.user_name || "Sistem"} · {a.entity_type || "Aktivitas"}</div></div></div></div>)
                    : <p className="text-xs text-slate-400 leading-6 mt-3">{loading ? "Memuat aktivitas..." : "Belum ada aktivitas tercatat."}</p>}
              </div>
            </div>
          </section>
          <div className="simutu-footer">SIMUTU STEBIA · Sistem Informasi Penjaminan Mutu Internal · Bahasa Indonesia</div>
        </div>
      </main>
    </div>
  );
}
