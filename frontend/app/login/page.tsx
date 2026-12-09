"use client";

import { FormEvent, useState } from "react";
import { useRouter } from "next/navigation";
import { api } from "@/lib/api";
import { LockKeyhole, ShieldCheck, Fingerprint, ArrowRight, CheckCircle2 } from "lucide-react";

type LoginResponse = { token: string; user: { name: string } };

export default function LoginPage() {
  const router = useRouter();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function submit(e: FormEvent) {
    e.preventDefault();
    setError("");
    setBusy(true);
    try {
      const result = await api<LoginResponse>("/login", {
        method: "POST",
        body: JSON.stringify({ email, password }),
      });
      localStorage.setItem("simutu_token", result.token);
      router.replace("/");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Login gagal. Periksa kembali akun Anda.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="simutu-login-page">
      <div className="simutu-login-layout">
        <section className="simutu-login-brand-panel">
          <div className="simutu-login-brand-top">
            <div className="simutu-login-logo-wrap">
              <img
                src="https://raw.githubusercontent.com/stebialrosyid/simutu/main/logo%20stebia.png"
                alt="Logo STEBIA"
                className="simutu-login-logo"
              />
            </div>
            <div className="simutu-login-institution">
              <span>SEKOLAH TINGGI</span>
              <strong>EKONOMI DAN BISNIS ISLAM</strong>
              <span>AL ROSYID · BOJONEGORO</span>
            </div>
          </div>

          <div className="simutu-login-brand-copy">
            <div className="simutu-login-overline">QUALITY ASSURANCE SYSTEM</div>
            <h1>SATRIA</h1>
            <h2>Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi</h2>
            <p>
              Ruang kerja terpadu untuk mengelola standar, evaluasi diri,
              audit mutu internal, rapat tinjauan manajemen, dan peningkatan mutu berkelanjutan STEBIA.
            </p>
            <div className="simutu-login-points">
              <div><CheckCircle2 size={17} /> Standar mutu terintegrasi</div>
              <div><CheckCircle2 size={17} /> Evaluasi dan audit terdokumentasi</div>
              <div><CheckCircle2 size={17} /> Tindak lanjut yang terpantau</div>
            </div>
          </div>
          <div className="simutu-login-brand-footer">
            <span>SATRIA STEBIA</span>
            <span>Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi</span>
          </div>
        </section>

        <section className="simutu-login-form-panel">
          <div className="simutu-login-form-inner">
            <div className="simutu-login-mobile-brand">
              <img src="https://raw.githubusercontent.com/stebialrosyid/simutu/main/logo%20stebia.png" alt="Logo STEBIA" />
              <div><strong>SATRIA STEBIA</strong><span>Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi</span></div>
            </div>
            <div className="simutu-login-form-heading">
              <div className="simutu-login-form-icon"><Fingerprint size={22} /></div>
              <div className="simutu-login-overline">PORTAL PENGGUNA</div>
              <h2>Selamat datang</h2>
              <p>Silakan masuk menggunakan akun institusi Anda.</p>
            </div>

            <form onSubmit={submit} className="simutu-login-form">
              <div>
                <label className="simutu-login-label" htmlFor="email">Alamat email</label>
                <input
                  id="email"
                  type="email"
                  required
                  value={email}
                  onChange={e => setEmail(e.target.value)}
                  className="simutu-login-input"
                  placeholder="nama@stebi-alrosyid.ac.id"
                  autoComplete="username"
                />
              </div>
              <div>
                <label className="simutu-login-label" htmlFor="password">Kata sandi</label>
                <div className="simutu-login-password-wrap">
                  <LockKeyhole size={17} />
                  <input
                    id="password"
                    type="password"
                    required
                    value={password}
                    onChange={e => setPassword(e.target.value)}
                    className="simutu-login-input"
                    placeholder="Masukkan kata sandi"
                    autoComplete="current-password"
                  />
                </div>
              </div>
              {error && <div className="simutu-login-error" role="alert">{error}</div>}
              <button disabled={busy} className="simutu-login-button">
                {busy ? "Memverifikasi akses..." : <>Masuk ke SATRIA <ArrowRight size={17} /></>}
              </button>
            </form>

            <div className="simutu-login-security">
              <ShieldCheck size={17} />
              <span>Akses terbatas untuk pengguna terdaftar sesuai peran dan kewenangan masing-masing.</span>
            </div>
            <div className="simutu-login-copyright">
              <span>STEBIA · BOJONEGORO · JAWA TIMUR</span>
              <span>© {new Date().getFullYear()} SATRIA</span>
            </div>
          </div>
        </section>
      </div>
    </main>
  );
}
