"use client";

import { useEffect, useState } from "react";
import type { ReactNode } from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import {
  Activity, Building2, CalendarDays, ClipboardCheck, FileText, LayoutDashboard,
  LogOut, Menu, ShieldCheck, Users, X, Palette, TrendingUp
} from "lucide-react";
import { api } from "@/lib/api";

type Profile = { user: { name: string; roles: Array<{ name: string; permissions: Array<{ name: string }> }> } };

const navigation = [
  { label: "Dashboard", href: "/", icon: LayoutDashboard, permission: "dashboard.view" },
  { label: "Master Data", href: "/master-data", icon: Building2, permission: "master-data.view" },
  { label: "Standar Mutu", href: "/standards", icon: FileText, permission: "standards.view" },
  { label: "Evaluasi Diri", href: "/self-evaluations", icon: ClipboardCheck, permission: "self-evaluation.view" },
  { label: "Audit Mutu Internal", href: "/ami", icon: ShieldCheck, permission: "audit.view" },
  { label: "Temuan & Tindak Lanjut", href: "/ami/findings", icon: Activity, permission: "audit.view" },
  { label: "Rapat Tinjauan Manajemen", href: "/rtm", icon: CalendarDays, permission: "rtm.view" },
  { label: "Peningkatan Mutu", href: "/quality-improvements", icon: TrendingUp, permission: "quality-improvement.view" },
  { label: "Pengguna & Hak Akses", href: "/users", icon: Users, permission: "users.view" },
  { label: "Pengaturan Tampilan", href: "/appearance", icon: Palette, permission: "users.manage" },
];

export default function AppShell({ children }: { children: ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const [profile, setProfile] = useState<Profile["user"] | null>(null);
  const [menuOpen, setMenuOpen] = useState(false);
  const [loadingProfile, setLoadingProfile] = useState(true);

  const isLogin = pathname === "/login";
  const isDashboard = pathname === "/";

  useEffect(() => {
    if (isLogin || isDashboard) { setLoadingProfile(false); return; }
    const token = localStorage.getItem("simutu_token");
    if (!token) { router.replace("/login"); return; }
    api<Profile>("/me")
      .then(result => setProfile(result.user))
      .catch(() => {
        localStorage.removeItem("simutu_token");
        router.replace("/login");
      })
      .finally(() => setLoadingProfile(false));
  }, [isLogin, isDashboard, pathname, router]);

  if (isLogin || isDashboard) return <>{children}</>;
  if (loadingProfile || !profile) {
    return <div className="simutu-shell-loading"><div className="simutu-loading-mark"><ShieldCheck size={25}/></div><div className="mt-4 text-sm font-semibold text-slate-700">Menyiapkan ruang kerja SATRIA</div><div className="mt-1 text-xs text-slate-400">Memverifikasi akun dan hak akses...</div></div>;
  }

  const permissions = profile.roles.flatMap(role => role.permissions.map(permission => permission.name));
  const isSuperAdmin = profile.roles.some(role => role.name === "Super Admin");
  const visibleNavigation = navigation.filter(item => (isSuperAdmin || permissions.includes(item.permission)) && (item.href !== "/appearance" || isSuperAdmin));
  const roleName = profile.roles.map(role => role.name).join(", ") || "Pengguna";
  const activeItem = [...visibleNavigation].sort((a, b) => b.href.length - a.href.length).find(item => pathname === item.href || (item.href !== "/" && pathname.startsWith(item.href + "/")));
  const pageTitle = activeItem?.label || "Ruang Kerja";
  const initials = profile.name.split(" ").slice(0, 2).map(part => part[0]).join("").toUpperCase();

  async function logout() {
    try { await api("/logout", { method: "POST" }); } catch {}
    localStorage.removeItem("simutu_token");
    router.replace("/login");
  }

  return (
    <div className="simutu-app">
      <aside className={"simutu-sidebar " + (menuOpen ? "simutu-sidebar-open" : "")}>
        <Link href="/" className="simutu-brand" onClick={() => setMenuOpen(false)}>
          <div className="simutu-brand-mark"><ShieldCheck size={22} strokeWidth={1.8}/></div>
          <div><div className="simutu-brand-name">SATRIA</div><div className="simutu-brand-sub">STEBIA · Tata Kelola Mutu</div></div>
        </Link>
        <div className="simutu-nav-label">NAVIGASI UTAMA</div>
        <nav className="simutu-nav">
          {visibleNavigation.map(item => {
            const Icon = item.icon;
            const active = item.href === "/" ? pathname === "/" : pathname === item.href || pathname.startsWith(item.href + "/");
            return <Link key={item.href} href={item.href} onClick={() => setMenuOpen(false)} aria-current={active ? "page" : undefined} className={active ? "simutu-nav-active" : ""}><Icon size={17}/>{item.label}</Link>;
          })}
        </nav>
        <div className="simutu-sidebar-foot">
          <div className="simutu-sidebar-profile"><div className="simutu-avatar">{initials}</div><div className="min-w-0"><div className="simutu-user-name truncate">{profile.name}</div><div className="simutu-user-role truncate">{roleName}</div></div></div>
          <button onClick={logout} className="simutu-logout"><LogOut size={17}/> Keluar dari sistem</button>
          <div className="text-[10px] text-slate-500 mt-2">SATRIA STEBIA · v0.1</div>
        </div>
      </aside>
      <main className="simutu-main">
        <header className="simutu-topbar">
          <div className="flex items-center gap-3">
            <button className="simutu-mobile-toggle" aria-label={menuOpen ? "Tutup navigasi" : "Buka navigasi"} onClick={() => setMenuOpen(value => !value)}>{menuOpen ? <X size={21}/> : <Menu size={21}/>}</button>
            <div><div className="simutu-topbar-title">{pageTitle}</div><div className="simutu-topbar-sub">SATRIA · Sistem Akuntabilitas dan Tata Kelola Mutu</div></div>
          </div>
          <div className="simutu-topbar-context hidden md:flex"><ShieldCheck size={14}/> SATRIA WORKSPACE</div>
          <div className="simutu-user-chip"><div className="simutu-avatar">{initials}</div><div className="hidden sm:block"><div className="simutu-user-name">{profile.name}</div><div className="simutu-user-role">{roleName}</div></div></div>
        </header>
        <div className="simutu-module-content">{children}</div>
      </main>
    </div>
  );
}
