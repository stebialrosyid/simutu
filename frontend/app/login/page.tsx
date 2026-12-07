"use client";

import { FormEvent, useState } from "react";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import { ShieldCheck } from "lucide-react";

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
    <main className="min-h-screen flex items-center justify-center p-5 bg-slate-100">
      <div className="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div className="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center"><ShieldCheck/></div>
        <h1 className="text-2xl font-bold mt-5">SIMUTU Institut</h1>
        <p className="text-sm text-slate-500 mt-1">Silakan masuk untuk melanjutkan.</p>
        <form onSubmit={submit} className="mt-7 space-y-4">
          <div><label className="text-sm font-medium">Email</label><input type="email" required value={email} onChange={e=>setEmail(e.target.value)} className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-blue-500"/></div>
          <div><label className="text-sm font-medium">Kata sandi</label><input type="password" required value={password} onChange={e=>setPassword(e.target.value)} className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:ring-2 focus:ring-blue-500"/></div>
          {error && <div className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</div>}
          <button disabled={busy} className="w-full rounded-lg bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-semibold py-3">{busy ? "Memproses..." : "Masuk"}</button>
        </form>
        <p className="text-xs text-slate-400 mt-6">Akses awal hanya untuk administrator yang telah dibuat oleh pengelola sistem.</p>
      </div>
    </main>
  );
}
