"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { api, downloadFile } from "@/lib/api";
import { ArrowLeft, Plus, RefreshCw, Search, FileSpreadsheet, Download, Upload, Pencil, Trash2 } from "lucide-react";

type Institution = { id: number; name: string };
type Standard = {
  id: number;
  code: string;
  title: string;
  category: string | null;
  status: "draft" | "active" | "archived";
  indicators_count?: number;
  source_type?: "sn_dikti" | "accreditation" | "institutional";
  source_name?: string | null;
  reference_code?: string | null;
  description?: string | null;
  institution?: Institution;
};
type Paginated<T> = { data: T[]; current_page: number; last_page: number; total: number };

export default function StandardsPage() {
  const router = useRouter();
  const [items, setItems] = useState<Standard[]>([]);
  const [institutions, setInstitutions] = useState<Institution[]>([]);
  const [search, setSearch] = useState("");
  const [categoryFilter, setCategoryFilter] = useState("");
  const [sourceFilter, setSourceFilter] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [canManage, setCanManage] = useState(false);
  const [error, setError] = useState("");
  const [showForm, setShowForm] = useState(false);
  const [saving, setSaving] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [showImport, setShowImport] = useState(false);
  const [importFile, setImportFile] = useState<File | null>(null);
  const [importing, setImporting] = useState(false);
  const [importMessage, setImportMessage] = useState("");
  const [importInstitutionId, setImportInstitutionId] = useState("");
  const [form, setForm] = useState({ institution_id: "", code: "", title: "", category: "", source_type: "institutional", source_name: "", reference_code: "", description: "" });

  const load = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const [standards, orgs, profile] = await Promise.all([
        api<Paginated<Standard>>("/standards?per_page=100"),
        api<Institution[]>("/institutions"),
        api<{ user: { roles: { permissions: { name: string }[] }[] } }>("/me"),
      ]);
      setCanManage(profile.user.roles.some(role => role.permissions.some(permission => permission.name === "standards.manage")));
      setItems(standards.data);
      setInstitutions(orgs);
      if (!form.institution_id && orgs.length) {
        setForm(current => ({ ...current, institution_id: String(orgs[0].id) }));
        setImportInstitutionId(String(orgs[0].id));
      }
    } catch (e) {
      const message = e instanceof Error ? e.message : "Gagal memuat standar.";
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
      await api<Standard>(editingId ? `/standards/${editingId}` : "/standards", {
        method: editingId ? "PUT" : "POST",
        body: JSON.stringify({ ...form, institution_id: Number(form.institution_id) }),
      });
      setForm(current => ({ ...current, code: "", title: "", category: "", source_name: "", reference_code: "", description: "" }));
      setEditingId(null);
      setShowForm(false);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Standar gagal disimpan.");
    } finally {
      setSaving(false);
    }
  }

  function startEdit(item: Standard) {
    if (item.status !== "draft") {
      setError("Standar Aktif/Arsip harus diubah melalui proses revisi agar riwayat mutu terjaga.");
      return;
    }
    setEditingId(item.id);
    setForm({
      institution_id: String(item.institution?.id ?? institutions[0]?.id ?? ""),
      code: item.code,
      title: item.title,
      category: item.category ?? "",
      source_type: item.source_type ?? "institutional",
      source_name: item.source_name ?? "",
      reference_code: item.reference_code ?? "",
      description: item.description ?? "",
    });
    setShowForm(true);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  async function deleteStandard(item: Standard) {
    if (!window.confirm(`Hapus standar ${item.code} — ${item.title}? Penghapusan hanya berhasil jika belum dipakai dalam Evaluasi Diri.`)) return;
    setError("");
    try {
      await api<{ message: string }>(`/standards/${item.id}`, { method: "DELETE" });
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Standar gagal dihapus.");
    }
  }

  async function submitImport(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!importFile || !importInstitutionId) return;
    setImporting(true);
    setError("");
    setImportMessage("");
    try {
      const payload = new FormData();
      payload.append("institution_id", importInstitutionId);
      payload.append("file", importFile);
      const result = await api<{ message: string; rows_processed: number; summary: { standardsCreated: number; indicatorsCreated: number; mappingsCreated: number } }>("/standards/import", {
        method: "POST",
        body: payload,
      });
      setImportMessage(`${result.message} ${result.summary.standardsCreated} standar, ${result.summary.indicatorsCreated} indikator, dan ${result.summary.mappingsCreated} pemetaan baru dari ${result.rows_processed} baris.`);
      setImportFile(null);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Impor gagal. Periksa kembali file Excel atau CSV.");
    } finally {
      setImporting(false);
    }
  }

  const categories = ["Pendidikan", "Penelitian", "Pengabdian kepada Masyarakat", "Tata Kelola"];
  const visible = items.filter(item => {
    const matchesSearch = `${item.code} ${item.title} ${item.category ?? ""}`.toLowerCase().includes(search.toLowerCase());
    return matchesSearch
      && (!categoryFilter || item.category === categoryFilter)
      && (!sourceFilter || item.source_type === sourceFilter)
      && (!statusFilter || item.status === statusFilter);
  });
  const categoryCounts = categories.map(category => ({
    category,
    count: items.filter(item => item.category?.toLowerCase() === category.toLowerCase()).length,
  }));

  return (
    <main className="min-h-screen bg-slate-50">
      <header className="border-b bg-white px-5 py-4">
        <div className="mx-auto flex max-w-6xl items-center justify-between">
          <div className="flex items-center gap-3">
            <Link href="/" className="rounded-lg border p-2 text-slate-600 hover:bg-slate-50" aria-label="Kembali ke dashboard"><ArrowLeft size={18}/></Link>
            <div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Standar Mutu</h1></div>
          </div>
          {canManage && <div className="flex flex-wrap gap-2">
            <button onClick={() => setShowImport(value => !value)} className="flex items-center gap-2 rounded-lg border border-emerald-700 px-3 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"><FileSpreadsheet size={17}/> Impor Excel/CSV</button>
            <button onClick={() => setShowForm(value => !value)} className="flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"><Plus size={17}/> Tambah Standar</button>
          </div>}
        </div>
      </header>

      <div className="mx-auto max-w-6xl p-5 md:p-8">
        <p className="mb-6 text-sm text-slate-600">Kelola standar institusi dan pantau indikator yang menjadi dasar evaluasi diri serta Audit Mutu Internal.</p>

        {error && <div className="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        {canManage && showImport && <form onSubmit={submitImport} className="mb-6 rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
          <div className="mb-3 flex items-center gap-2"><FileSpreadsheet className="text-emerald-700" size={20}/><h2 className="font-semibold">Impor Standar Mutu secara Massal</h2></div>
          <p className="mb-4 text-sm text-slate-600">Unduh template, isi data menggunakan Microsoft Excel atau aplikasi spreadsheet lain, lalu unggah langsung dalam format Excel (.xlsx). CSV UTF-8 juga tetap didukung sebagai alternatif. Satu baris mewakili satu indikator atau satu pemetaan.</p>
          <div className="grid gap-4 md:grid-cols-2">
            <label className="text-sm font-medium">Institusi tujuan
              <select required value={importInstitutionId} onChange={e => setImportInstitutionId(e.target.value)} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="">Pilih institusi</option>{institutions.map(org => <option key={org.id} value={org.id}>{org.name}</option>)}
              </select>
            </label>
            <label className="text-sm font-medium">File Excel atau CSV (maks. 10 MB)
              <input required type="file" accept=".xlsx,.csv,.txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" onChange={e => setImportFile(e.target.files?.[0] ?? null)} className="mt-1 block w-full rounded-lg border p-2 text-sm"/>
            </label>
          </div>
          <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
            <button type="button" onClick={() => void downloadFile("/standards/import-template", "template-impor-standar-simutu.xlsx")} className="flex items-center gap-2 text-sm font-semibold text-blue-700 hover:underline"><Download size={16}/> Unduh Template Excel (.xlsx)</button>
            <div className="flex gap-2">
              <button type="button" onClick={() => setShowImport(false)} className="rounded-lg border px-4 py-2 text-sm">Tutup</button>
              <button disabled={importing || !importFile || !importInstitutionId} className="flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><Upload size={16}/>{importing ? "Memproses..." : "Upload dan Impor"}</button>
            </div>
          </div>
          {importMessage && <p className="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{importMessage}</p>}
        </form>}

        {canManage && showForm && <form onSubmit={submit} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
          <h2 className="mb-4 font-semibold">{editingId ? "Edit Standar" : "Standar Baru"}</h2>
          <div className="grid gap-4 md:grid-cols-2">
            <label className="text-sm font-medium">Institusi
              <select required value={form.institution_id} onChange={e => setForm({ ...form, institution_id: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="">Pilih institusi</option>{institutions.map(org => <option key={org.id} value={org.id}>{org.name}</option>)}
              </select>
            </label>
            <label className="text-sm font-medium">Kode standar
              <input required maxLength={50} value={form.code} onChange={e => setForm({ ...form, code: e.target.value })} placeholder="Contoh: STD-PEND-01" className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium md:col-span-2">Nama standar
              <input required maxLength={200} value={form.title} onChange={e => setForm({ ...form, title: e.target.value })} placeholder="Masukkan nama standar" className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium">Sumber standar
              <select value={form.source_type} onChange={e => setForm({ ...form, source_type: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="sn_dikti">SN Dikti</option><option value="accreditation">Akreditasi BAN-PT/LAM</option><option value="institutional">Standar internal institusi</option>
              </select>
            </label>
            <label className="text-sm font-medium">Nama sumber / lembaga
              <input value={form.source_name} onChange={e => setForm({ ...form, source_name: e.target.value })} placeholder="Contoh: Permendikbudristek / LAMEMBA" className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium">Kode referensi
              <input value={form.reference_code} onChange={e => setForm({ ...form, reference_code: e.target.value })} placeholder="Nomor standar / kriteria" className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
            <label className="text-sm font-medium">Bidang standar
              <select required value={form.category} onChange={e => setForm({ ...form, category: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5">
                <option value="">Pilih bidang standar</option>
                {categories.map(category => <option key={category} value={category}>{category}</option>)}
              </select>
            </label>
            <label className="text-sm font-medium md:col-span-2">Deskripsi
              <textarea rows={3} value={form.description} onChange={e => setForm({ ...form, description: e.target.value })} className="mt-1 w-full rounded-lg border p-2.5"/>
            </label>
          </div>
          <div className="mt-4 flex justify-end gap-2">
            <button type="button" onClick={() => { setShowForm(false); setEditingId(null); }} className="rounded-lg border px-4 py-2 text-sm">Batal</button>
            <button disabled={saving || !institutions.length} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editingId ? "Simpan Perubahan" : "Simpan Standar"}</button>
          </div>
        </form>}

        <div className="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          {categoryCounts.map(({ category, count }) => <div key={category} className="rounded-xl border bg-white p-4">
            <p className="text-xs font-medium text-slate-500">{category}</p>
            <p className="mt-1 text-2xl font-bold text-slate-800">{count}</p>
            <p className="text-xs text-slate-500">standar terdaftar</p>
          </div>)}
        </div>

        <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <div className="relative sm:col-span-2"><Search className="absolute left-3 top-3 text-slate-400" size={17}/><input value={search} onChange={e => setSearch(e.target.value)} placeholder="Cari kode, nama, atau bidang standar..." className="w-full rounded-lg border bg-white py-2.5 pl-10 pr-3 text-sm"/></div>
          <select aria-label="Filter bidang standar" value={categoryFilter} onChange={e => setCategoryFilter(e.target.value)} className="rounded-lg border bg-white px-3 py-2.5 text-sm">
            <option value="">Semua bidang</option>{categories.map(category => <option key={category} value={category}>{category}</option>)}
          </select>
          <select aria-label="Filter sumber standar" value={sourceFilter} onChange={e => setSourceFilter(e.target.value)} className="rounded-lg border bg-white px-3 py-2.5 text-sm">
            <option value="">Semua sumber</option><option value="sn_dikti">SN Dikti</option><option value="accreditation">BAN-PT/LAM</option><option value="institutional">Internal</option>
          </select>
          <select aria-label="Filter status standar" value={statusFilter} onChange={e => setStatusFilter(e.target.value)} className="rounded-lg border bg-white px-3 py-2.5 text-sm">
            <option value="">Semua status</option><option value="draft">Draft</option><option value="active">Aktif</option><option value="archived">Arsip</option>
          </select>
          <button onClick={() => { setSearch(""); setCategoryFilter(""); setSourceFilter(""); setStatusFilter(""); }} className="rounded-lg border bg-white px-4 py-2.5 text-sm">Reset filter</button>
          <button onClick={() => void load()} className="flex items-center justify-center gap-2 rounded-lg border bg-white px-4 py-2.5 text-sm"><RefreshCw size={16}/> Muat ulang</button>
        </div>

        <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
          <div className="border-b px-5 py-4"><h2 className="font-semibold">Daftar Standar</h2><p className="mt-1 text-xs text-slate-500">{visible.length} standar ditampilkan</p></div>
          {loading ? <p className="p-8 text-center text-sm text-slate-500">Memuat data standar...</p> : visible.length ? <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-5 py-3">Kode</th><th className="px-5 py-3">Standar</th><th className="px-5 py-3">Sumber</th><th className="px-5 py-3">Kategori</th><th className="px-5 py-3">Indikator</th><th className="px-5 py-3">Status</th>{canManage && <th className="px-5 py-3">Tindakan</th>}</tr></thead>
              <tbody className="divide-y">{visible.map(item => <tr key={item.id} className="hover:bg-slate-50"><td className="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{item.code}</td><td className="min-w-64 px-5 py-4"><Link href={`/standards/${item.id}`} className="font-medium text-blue-700 hover:underline">{item.title}</Link><div className="mt-1 text-xs text-slate-500">{item.institution?.name ?? "Institusi"}</div></td><td className="px-5 py-4 text-slate-600">{item.source_type === "sn_dikti" ? "SN Dikti" : item.source_type === "accreditation" ? "BAN-PT/LAM" : "Internal"}</td><td className="px-5 py-4 text-slate-600">{item.category || "—"}</td><td className="px-5 py-4">{item.indicators_count ?? 0}</td><td className="px-5 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-medium ${item.status === "active" ? "bg-green-50 text-green-700" : item.status === "archived" ? "bg-slate-100 text-slate-600" : "bg-amber-50 text-amber-700"}`}>{item.status === "active" ? "Aktif" : item.status === "archived" ? "Arsip" : "Draft"}</span></td>{canManage && <td className="px-5 py-4"><div className="flex gap-2"><button type="button" onClick={() => startEdit(item)} disabled={item.status !== "draft"} title={item.status !== "draft" ? "Standar aktif/arsip perlu proses revisi" : "Edit standar"} className="flex items-center gap-1 rounded-md border px-2 py-1 text-xs disabled:cursor-not-allowed disabled:opacity-40"><Pencil size={13}/> Edit</button><button type="button" onClick={() => void deleteStandard(item)} className="flex items-center gap-1 rounded-md border border-red-200 px-2 py-1 text-xs text-red-700 hover:bg-red-50"><Trash2 size={13}/> Hapus</button></div></td>}</tr>)}</tbody>
            </table>
          </div> : <div className="p-10 text-center"><p className="font-medium text-slate-700">Belum ada standar mutu</p><p className="mt-1 text-sm text-slate-500">Tambahkan standar pertama untuk mulai mengelola indikator mutu.</p></div>}
        </div>
      </div>
    </main>
  );
}
