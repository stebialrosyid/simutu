"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { ArrowLeft, Plus, RefreshCw, Pencil, Trash2 } from "lucide-react";
import { api } from "@/lib/api";

type Institution = { id: number; name: string };
type ScopeOption = { id: number; name: string; institution_id?: number; faculty_id?: number; faculty?: { name: string } };
type ScopeOptions = { institutions: Institution[]; faculties: ScopeOption[]; study_programs: ScopeOption[]; units: ScopeOption[]; allowed_scope_types: string[] };
type CurrentUser = { roles: { permissions: { name: string }[] }[] };
type Evaluation = {
  id: number;
  title: string;
  period_start: string;
  period_end: string;
  status: string;
  results_count: number;
  institution?: Institution;
  scope_type?: string;
  scope_id?: number | null;
  faculty?: { name: string };
  study_program?: { name: string };
  scope_unit?: { name: string };
  creator?: { name: string };
};
type Page<T> = { data: T[]; total: number };


function dateInputValue(value: string) {
  const date = new Date(value);
  const parts = new Intl.DateTimeFormat("en-CA", { timeZone: "Asia/Jakarta", year: "numeric", month: "2-digit", day: "2-digit" }).formatToParts(date);
  const get = (type: string) => parts.find(part => part.type === type)?.value ?? "";
  return `${get("year")}-${get("month")}-${get("day")}`;
}

function formatPeriodDate(value: string) {
  return new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", day: "numeric", month: "long", year: "numeric" }).format(new Date(value));
}

const statusLabel: Record<string, string> = {
  draft: "Draft",
  in_progress: "Berjalan",
  submitted: "Diajukan",
  returned: "Perlu perbaikan",
  verified: "Terverifikasi",
  closed: "Ditutup",
};

export default function SelfEvaluationsPage() {
  const router = useRouter();
  const [items, setItems] = useState<Evaluation[]>([]);
  const [scopeOptions, setScopeOptions] = useState<ScopeOptions>({ institutions: [], faculties: [], study_programs: [], units: [], allowed_scope_types: [] });
  const [canManage, setCanManage] = useState(false);
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [form, setForm] = useState({ institution_id: "", scope_type: scopeOptions.allowed_scope_types[0] ?? "institution", scope_id: "", title: "", period_start: "", period_end: "" });

  const load = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const [evaluations, options, me] = await Promise.all([
        api<Page<Evaluation>>("/self-evaluations?per_page=100"),
        api<ScopeOptions>("/self-evaluations/options"),
        api<{ user: CurrentUser }>("/me"),
      ]);
      setItems(evaluations.data);
      setScopeOptions(options);
      setCanManage(me.user.roles.some(role => role.permissions.some(permission => permission.name === "self-evaluation.manage")));
      if (options.institutions.length) {
        setForm(current => ({ ...current, institution_id: current.institution_id || String(options.institutions[0].id), scope_type: options.allowed_scope_types.includes(current.scope_type) ? current.scope_type : (options.allowed_scope_types[0] ?? "institution") }));
      }
    } catch (e) {
      const message = e instanceof Error ? e.message : "Gagal memuat evaluasi diri.";
      setError(message);
      if (message.toLowerCase().includes("unauthenticated")) router.replace("/login");
    } finally {
      setLoading(false);
    }
  }, [form.institution_id, router]);

  useEffect(() => {
    if (!localStorage.getItem("simutu_token")) {
      router.replace("/login");
      return;
    }
    void load();
  }, [load, router]);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api(editingId ? `/self-evaluations/${editingId}` : "/self-evaluations", {
        method: editingId ? "PUT" : "POST",
        body: JSON.stringify({ ...form, institution_id: Number(form.institution_id), scope_id: form.scope_type === "institution" ? null : Number(form.scope_id) }),
      });
      setForm(current => ({ ...current, title: "", period_start: "", period_end: "" }));
      setEditingId(null);
      setShowForm(false);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Evaluasi diri gagal dibuat.");
    } finally {
      setSaving(false);
    }
  }

  function startEdit(item: Evaluation) {
    if (item.status !== "draft") return;
    setEditingId(item.id);
    setForm({ institution_id: String(item.institution?.id ?? ""), scope_type: item.scope_type ?? "institution", scope_id: item.scope_id ? String(item.scope_id) : "", title: item.title, period_start: dateInputValue(item.period_start), period_end: dateInputValue(item.period_end) });
    setShowForm(true);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  async function deleteEvaluation(item: Evaluation) {
    if (item.status !== "draft") return;
    if (!window.confirm(`Hapus evaluasi "${item.title}"? Seluruh penilaian dan bukti di dalam evaluasi ini juga akan dihapus.`)) return;
    setError("");
    try {
      await api(`/self-evaluations/${item.id}`, { method: "DELETE" });
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Evaluasi diri gagal dihapus.");
    }
  }

  return (
    <main className="min-h-screen bg-slate-50">
      <header className="border-b bg-white px-5 py-4">
        <div className="mx-auto flex max-w-6xl items-center justify-between">
          <div className="flex items-center gap-3">
            <Link href="/" className="rounded-lg border p-2 text-slate-600 hover:bg-slate-50" aria-label="Kembali ke dashboard"><ArrowLeft size={18}/></Link>
            <div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Evaluasi Diri</h1></div>
          </div>
          {canManage && <button onClick={() => { setEditingId(null); setForm(current => ({ ...current, scope_type: scopeOptions.allowed_scope_types[0] ?? "institution", scope_id: "", title: "", period_start: "", period_end: "" })); setShowForm(value => !value); }} className="flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"><Plus size={17}/> Buat Evaluasi</button>}
        </div>
      </header>

      <div className="mx-auto max-w-6xl p-5 md:p-8">
        <p className="mb-6 text-sm text-slate-600">Catat evaluasi capaian indikator mutu, narasi, dan bukti pendukung sebelum proses verifikasi.</p>
        {error && <div className="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        {showForm && <form onSubmit={submit} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
          <h2 className="mb-4 font-semibold">{editingId ? "Edit Periode Evaluasi" : "Periode Evaluasi Baru"}</h2>
          <div className="grid gap-4 md:grid-cols-2">
            <label className="text-sm font-medium">Institusi
              <select required value={form.institution_id} onChange={e => setForm({ ...form, institution_id: e.target.value, scope_id: "" })} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="">Pilih institusi</option>{scopeOptions.institutions.map(org => <option key={org.id} value={org.id}>{org.name}</option>)}
              </select>
            </label>
            <label className="text-sm font-medium">Lingkup evaluasi
              <select required value={form.scope_type} onChange={e => setForm({ ...form, scope_type: e.target.value, scope_id: "" })} className="mt-1 w-full rounded-lg border p-2.5">
                {scopeOptions.allowed_scope_types.map(type => <option key={type} value={type}>{type === "institution" ? "Institusi" : type === "faculty" ? "Fakultas" : type === "study_program" ? "Program Studi" : "Unit Kerja"}</option>)}
              </select>
            </label>
            {form.scope_type !== "institution" && <label className="text-sm font-medium md:col-span-2">Pilih {form.scope_type === "faculty" ? "fakultas" : form.scope_type === "study_program" ? "program studi" : "unit kerja"}
              <select required value={form.scope_id} onChange={e => setForm({ ...form, scope_id: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="">Pilih ruang lingkup</option>
                {(form.scope_type === "faculty" ? scopeOptions.faculties.filter(x => x.institution_id === Number(form.institution_id)) : form.scope_type === "study_program" ? scopeOptions.study_programs.filter(x => scopeOptions.faculties.some(f => f.id === x.faculty_id && f.institution_id === Number(form.institution_id))) : scopeOptions.units.filter(x => x.institution_id === Number(form.institution_id))).map(option => <option key={option.id} value={option.id}>{option.name}{option.faculty?.name ? " · " + option.faculty.name : ""}</option>)}
              </select>
            </label>}
            <label className="text-sm font-medium md:col-span-2">Nama evaluasi
              <input required maxLength={200} value={form.title} onChange={e => setForm({ ...form, title: e.target.value })} placeholder="Contoh: Evaluasi Diri Tahun Akademik 2026/2027" className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium">Tanggal mulai
              <input type="date" required value={form.period_start} onChange={e => setForm({ ...form, period_start: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium">Tanggal selesai
              <input type="date" required min={form.period_start || undefined} value={form.period_end} onChange={e => setForm({ ...form, period_end: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
          </div>
          <div className="mt-4 flex justify-end gap-2">
            <button type="button" onClick={() => { setShowForm(false); setEditingId(null); }} className="rounded-lg border px-4 py-2 text-sm">Batal</button>
            <button disabled={saving || !scopeOptions.institutions.length || (form.scope_type !== "institution" && !form.scope_id)} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editingId ? "Simpan Perubahan" : "Buat Evaluasi"}</button>
          </div>
        </form>}

        <div className="mb-4 flex justify-end">
          <button onClick={() => void load()} className="flex items-center gap-2 rounded-lg border bg-white px-4 py-2.5 text-sm"><RefreshCw size={16}/> Muat ulang</button>
        </div>

        <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
          <div className="border-b px-5 py-4"><h2 className="font-semibold">Daftar Evaluasi Diri</h2><p className="mt-1 text-xs text-slate-500">{items.length} evaluasi tercatat</p></div>
          {loading ? <p className="p-8 text-center text-sm text-slate-500">Memuat evaluasi...</p> : items.length ? <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-5 py-3">Nama Evaluasi</th><th className="px-5 py-3">Periode</th><th className="px-5 py-3">Indikator Dinilai</th><th className="px-5 py-3">Status</th><th className="px-5 py-3">Dibuat oleh</th><th className="px-5 py-3">Tindakan</th></tr></thead>
              <tbody className="divide-y">{items.map(item => <tr key={item.id} className="hover:bg-slate-50"><td className="min-w-64 px-5 py-4"><Link href={`/self-evaluations/${item.id}`} className="font-semibold text-blue-700 hover:underline">{item.title}</Link><div className="mt-1 text-xs text-slate-500">{item.institution?.name ?? "Institusi"} · {item.scope_type === "faculty" ? item.faculty?.name : item.scope_type === "study_program" ? item.study_program?.name : item.scope_type === "unit" ? item.scope_unit?.name : "Tingkat Institusi"}</div></td><td className="whitespace-nowrap px-5 py-4 text-slate-600">{formatPeriodDate(item.period_start)} – {formatPeriodDate(item.period_end)}</td><td className="px-5 py-4">{item.results_count}</td><td className="px-5 py-4"><span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{statusLabel[item.status] ?? item.status}</span></td><td className="px-5 py-4 text-slate-600">{item.creator?.name ?? "—"}</td><td className="whitespace-nowrap px-5 py-4"><div className="flex gap-2"><button disabled={!canManage || item.status !== "draft"} onClick={() => startEdit(item)} className="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-medium text-slate-700 disabled:cursor-not-allowed disabled:opacity-40"><Pencil size={13}/> Edit</button><button disabled={!canManage || item.status !== "draft"} onClick={() => void deleteEvaluation(item)} className="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-medium text-red-700 disabled:cursor-not-allowed disabled:opacity-40"><Trash2 size={13}/> Hapus</button></div></td></tr>)}</tbody>
            </table>
          </div> : <div className="p-10 text-center"><p className="font-medium text-slate-700">Belum ada evaluasi diri</p><p className="mt-1 text-sm text-slate-500">Buat periode evaluasi untuk mulai menilai capaian standar mutu.</p></div>}
        </div>
      </div>
    </main>
  );
}
