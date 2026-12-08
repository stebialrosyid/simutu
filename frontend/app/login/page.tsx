"use client";

import { FormEvent, useState } from "react";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import { ShieldCheck, LockKeyhole, Fingerprint } from "lucide-react";

type LoginResponse = { token: string; user: { name: string } };

export default function LoginPage() {
  const router = useRouter();
  const [email, setEmail] = useState("admin@simutu.test");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function submit(e: FormEvent) {
    e.preventDefault(); setError(""); setBusy(true);
    try {
      const result = await api<LoginResponse>("/login", {
        method: "POST",
        body: JSON.stringify({ email, password }),
      });
      localStorage.setItem("simutu_token", result.token);
      router.replace("/");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Login gagal.");
    } finally { setBusy(false); }
  }

  return (
    <main className="simutu-login-bg">
      <div className="simutu-login-card">
        <div className="simutu-login-mark"><ShieldCheck size={28} /></div>
        <div className="simutu-login-title">SIMUTU STEBIA</div>
        <p className="simutu-login-sub">Sistem Informasi Penjaminan Mutu Internal</p>
        <div className="mt-8 mb-6 flex items-center gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-3">
          <div className="grid h-9 w-9 place-items-center rounded-lg bg-white text-blue-700 shadow-sm"><Fingerprint size={19} /></div>
          <div><div className="text-xs font-bold text-slate-700">Akses Terproteksi</div><div className="mt-1 text-[10px] text-slate-500">Masuk menggunakan akun institusi Anda.</div></div>
        </div>
        <form onSubmit={submit} className="space-y-4">
          <div><label className="simutu-login-label" htmlFor="email">Alamat Email</label><input id="email" type="email" required value={email} onChange={e => setEmail(e.target.value)} className="simutu-login-input" autoComplete="username" /></div>
          <div><label className="simutu-login-label" htmlFor="password">Kata Sandi</label><div className="relative"><LockKeyhole size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" /><input id="password" type="password" required value={password} onChange={e => setPassword(e.target.value)} className="simutu-login-input pl-10" autoComplete="current-password" /></div></div>
          {error && <div className="rounded-xl border border-red-100 bg-red-50 p-3 text-xs leading-5 text-red-700">{error}</div>}
          <button disabled={busy} className="simutu-login-button disabled:cursor-not-allowed disabled:opacity-60">{busy ? "Memverifikasi akses..." : "Masuk ke SIMUTU"}</button>
        </form>
        <div className="simutu-login-foot">Akses hanya diberikan kepada pengguna yang telah terdaftar dan memperoleh kewenangan dari pengelola sistem.</div>
        <div className="mt-7 border-t border-slate-100 pt-5 text-center text-[10px] tracking-wide text-slate-400">STEBIA · BOJONEGORO · QUALITY ASSURANCE</div>
      </div>
    </main>
  );
}
