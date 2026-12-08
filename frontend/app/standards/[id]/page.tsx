"use client";

import { useCallback, useEffect, useState } from "react";
import type { FormEvent } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { api, downloadFile } from "@/lib/api";
import { ArrowLeft, Plus, RefreshCw, Pencil, Trash2, FileUp, Download } from "lucide-react";

type Mapping = {
  id: number;
  source_type: string;
  source_name: string | null;
  reference_code: string;
  reference_title: string | null;
  study_program_code: string | null;
};

type Indicator = {
  id: number;
  code: string;
  statement: string;
  target: string | null;
  measurement_unit: string | null;
  evidence_required: boolean;
  mappings: Mapping[];
};

type Standard = {
  id: number;
  code: string;
  title: string;
  category: string | null;
  source_type: "sn_dikti" | "accreditation" | "institutional";
  source_name: string | null;
  reference_code: string | null;
  description: string | null;
  status: "draft" | "active" | "archived";
  effective_date: string | null;
  institution?: { id: number; name: string };
  indicators: Indicator[];
  creator?: { id: number; name: string } | null;
  version: number;
  working_version_id: number | null;
  active_version_id: number | null;
  display_version?: { id: number; version_number: number; status: string; revision_reason: string | null; effective_date: string | null } | null;
  versions?: { id: number; version_number: number; status: string; revision_reason: string | null; effective_date: string | null; activated_at: string | null; creator?: { name: string } | null; activator?: { name: string } | null }[];
};

const sourceLabel = (type: string) =>
  type === "sn_dikti" ? "SN Dikti" : type === "accreditation" ? "Akreditasi BAN-PT/LAM" : "Standar internal";

export default function StandardDetailPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const [standard, setStandard] = useState<Standard | null>(null);
  const [loading, setLoading] = useState(true);
  const [canManage, setCanManage] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [showIndicatorForm, setShowIndicatorForm] = useState(false);
  const [editingIndicatorId, setEditingIndicatorId] = useState<number | null>(null);
  const [importing, setImporting] = useState(false);
  const [importMessage, setImportMessage] = useState("");
  const [revisionReason, setRevisionReason] = useState("");
  const [effectiveDate, setEffectiveDate] = useState(new Date().toISOString().slice(0, 10));
  const [mappingIndicatorId, setMappingIndicatorId] = useState<number | null>(null);
  const [editingMappingId, setEditingMappingId] = useState<number | null>(null);
  const [mappingForm, setMappingForm] = useState({ source_type: "accreditation", source_name: "", reference_code: "", reference_title: "", study_program_code: "" });
  const [indicatorForm, setIndicatorForm] = useState({
    code: "",
    statement: "",
    target: "",
    measurement_unit: "",
    evidence_required: true,
  });

  const load = useCallback(async (versionId?: number) => {
    setLoading(true);
    setError("");
    try {
      const [result, profile] = await Promise.all([
        api<Standard>(`/standards/${params.id}${versionId ? `?version_id=${versionId}` : ""}`),
        api<{ user: { roles: { permissions: { name: string }[] }[] } }>("/me"),
      ]);
      setStandard(result);
      setCanManage(profile.user.roles.some(role => role.permissions.some(permission => permission.name === "standards.manage")));
    } catch (e) {
      const message = e instanceof Error ? e.message : "Gagal memuat detail standar.";
      setError(message);
      if (message.toLowerCase().includes("unauthenticated")) router.replace("/login");
    } finally {
      setLoading(false);
    }
  }, [params.id, router]);

  useEffect(() => {
    if (!localStorage.getItem("simutu_token")) {
      router.replace("/login");
      return;
    }
    void load();
  }, [load, router]);

  async function createRevision(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setSaving(true); setError("");
    try {
      await api("/standards/" + params.id + "/revisions", { method: "POST", body: JSON.stringify({ revision_reason: revisionReason }) });
      setRevisionReason(""); setImportMessage("Draft revisi baru berhasil dibuat. Perubahan berikutnya tidak mengubah versi aktif."); await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Draft revisi gagal dibuat."); }
    finally { setSaving(false); }
  }

  async function activateVersion() {
    if (!standard?.working_version_id) return;
    if (!window.confirm("Aktifkan versi Draft ini? Versi aktif sebelumnya akan disimpan sebagai Arsip dan tetap dapat ditelusuri.")) return;
    setSaving(true); setError("");
    try {
      await api("/standards/" + params.id + "/versions/" + standard.working_version_id + "/activate", { method: "POST", body: JSON.stringify({ effective_date: effectiveDate }) });
      setImportMessage("Versi standar berhasil diaktifkan."); await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Versi standar gagal diaktifkan."); }
    finally { setSaving(false); }
  }
  function startEditIndicator(indicator: Indicator) {
    setEditingIndicatorId(indicator.id);
    setIndicatorForm({
      code: indicator.code,
      statement: indicator.statement,
      target: indicator.target ?? "",
      measurement_unit: indicator.measurement_unit ?? "",
      evidence_required: indicator.evidence_required,
    });
    setShowIndicatorForm(true);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  async function deleteIndicator(indicator: Indicator) {
    if (!window.confirm(`Hapus indikator ${indicator.code}? Tindakan ini tidak dapat dibatalkan.`)) return;
    setError("");
    try {
      await api<{ message: string }>(`/standards/${params.id}/indicators/${indicator.id}`, { method: "DELETE" });
      setImportMessage(`Indikator ${indicator.code} berhasil dihapus.`);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Indikator gagal dihapus.");
    }
  }

  function startAddMapping(indicator: Indicator) {
    setMappingIndicatorId(indicator.id);
    setEditingMappingId(null);
    setMappingForm({ source_type: "accreditation", source_name: "", reference_code: "", reference_title: "", study_program_code: "" });
  }

  function startEditMapping(indicator: Indicator, mapping: Mapping) {
    setMappingIndicatorId(indicator.id);
    setEditingMappingId(mapping.id);
    setMappingForm({ source_type: mapping.source_type, source_name: mapping.source_name ?? "", reference_code: mapping.reference_code, reference_title: mapping.reference_title ?? "", study_program_code: mapping.study_program_code ?? "" });
  }

  async function submitMapping(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!mappingIndicatorId) return;
    setSaving(true);
    setError("");
    try {
      const base = `/standards/${params.id}/indicators/${mappingIndicatorId}/mappings`;
      await api(editingMappingId ? `${base}/${editingMappingId}` : base, {
        method: editingMappingId ? "PUT" : "POST",
        body: JSON.stringify(mappingForm),
      });
      setMappingIndicatorId(null);
      setEditingMappingId(null);
      setImportMessage(editingMappingId ? "Pemetaan referensi berhasil diperbarui." : "Pemetaan referensi berhasil ditambahkan.");
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Pemetaan referensi gagal disimpan.");
    } finally {
      setSaving(false);
    }
  }

  async function deleteMapping(indicator: Indicator, mapping: Mapping) {
    if (!window.confirm(`Hapus pemetaan ${mapping.reference_code} dari indikator ${indicator.code}?`)) return;
    setError("");
    try {
      await api(`/standards/${params.id}/indicators/${indicator.id}/mappings/${mapping.id}`, { method: "DELETE" });
      setImportMessage(`Pemetaan ${mapping.reference_code} berhasil dihapus.`);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Pemetaan referensi gagal dihapus.");
    }
  }

  async function submitIndicatorImport(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const fileInput = form.elements.namedItem("indicator_file") as HTMLInputElement | null;
    const file = fileInput?.files?.[0];
    if (!file) {
      setError("Pilih file Excel indikator terlebih dahulu.");
      return;
    }
    const body = new FormData();
    body.append("file", file);
    setImporting(true);
    setError("");
    setImportMessage("");
    try {
      const result = await api<{ message: string; summary: { created: number; skipped: number; mappingsCreated: number } }>(
        `/standards/${params.id}/indicators/import`,
        { method: "POST", body },
      );
      setImportMessage(`${result.message} ${result.summary.created} indikator ditambahkan, ${result.summary.skipped} dilewati karena kode sudah ada, dan ${result.summary.mappingsCreated} pemetaan ditambahkan.`);
      form.reset();
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Impor indikator gagal.");
    } finally {
      setImporting(false);
    }
  }

  async function submitIndicator(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api<Indicator>(editingIndicatorId ? `/standards/${params.id}/indicators/${editingIndicatorId}` : `/standards/${params.id}/indicators`, {
        method: editingIndicatorId ? "PUT" : "POST",
        body: JSON.stringify(indicatorForm),
      });
      setIndicatorForm({ code: "", statement: "", target: "", measurement_unit: "", evidence_required: true });
      setShowIndicatorForm(false);
      setEditingIndicatorId(null);
      setImportMessage(editingIndicatorId ? "Indikator berhasil diperbarui." : "Indikator berhasil ditambahkan.");
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Indikator gagal disimpan.");
    } finally {
      setSaving(false);
    }
  }

  const canEditVersion = canManage && Boolean(standard?.working_version_id && standard.display_version?.id === standard.working_version_id);

  return (
    <main className="min-h-screen bg-slate-50">
      <header className="border-b bg-white px-5 py-4">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link href="/standards" className="rounded-lg border p-2 text-slate-600 hover:bg-slate-50" aria-label="Kembali ke daftar standar"><ArrowLeft size={18}/></Link>
            <div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Detail Standar Mutu</h1></div>
          </div>
          <button onClick={() => void load()} className="flex items-center gap-2 rounded-lg border bg-white px-3 py-2 text-sm"><RefreshCw size={16}/> Muat ulang</button>
        </div>
      </header>

      <div className="mx-auto max-w-6xl p-5 md:p-8">
        {error && <div className="mb-5 whitespace-pre-line rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
        {loading ? <div className="rounded-xl border bg-white p-8 text-center text-sm text-slate-500">Memuat detail standar...</div> :
          standard ? <>
            <section className="rounded-2xl border bg-white p-5 shadow-sm md:p-6">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div><p className="text-sm font-semibold text-blue-700">{standard.code}</p><h2 className="mt-1 text-2xl font-bold text-slate-900">{standard.title}</h2><p className="mt-2 text-sm text-slate-500">{standard.institution?.name ?? "Institusi"}</p></div>
                <span className={`rounded-full px-3 py-1 text-xs font-semibold ${standard.status === "active" ? "bg-green-50 text-green-700" : standard.status === "archived" ? "bg-slate-100 text-slate-600" : "bg-amber-50 text-amber-700"}`}>{standard.status === "active" ? "Aktif" : standard.status === "archived" ? "Arsip" : "Draft"}</span>
              </div>
              <div className="mt-6 grid gap-4 border-t pt-5 sm:grid-cols-2 lg:grid-cols-3">
                <div><p className="text-xs text-slate-500">Sumber standar</p><p className="mt-1 text-sm font-medium">{sourceLabel(standard.source_type)}</p></div>
                <div><p className="text-xs text-slate-500">Nama sumber</p><p className="mt-1 text-sm font-medium">{standard.source_name || "—"}</p></div>
                <div><p className="text-xs text-slate-500">Kode referensi</p><p className="mt-1 text-sm font-medium">{standard.reference_code || "—"}</p></div>
                <div><p className="text-xs text-slate-500">Kategori</p><p className="mt-1 text-sm font-medium">{standard.category || "—"}</p></div>
                <div><p className="text-xs text-slate-500">Tanggal berlaku</p><p className="mt-1 text-sm font-medium">{standard.effective_date || "Belum ditetapkan"}</p></div>
                <div><p className="text-xs text-slate-500">Jumlah indikator</p><p className="mt-1 text-sm font-medium">{standard.indicators?.length ?? 0} indikator</p></div>
              </div>
              {standard.description && <div className="mt-5 border-t pt-4"><p className="text-xs text-slate-500">Deskripsi</p><p className="mt-1 whitespace-pre-wrap text-sm text-slate-700">{standard.description}</p></div>}
            </section>

            <section className="mt-6 rounded-2xl border bg-white p-5 shadow-sm">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div><h2 className="font-semibold">Riwayat Versi Standar</h2><p className="mt-1 text-sm text-slate-500">Versi aktif dan versi sebelumnya disimpan agar jejak Evaluasi Diri tetap utuh.</p><p className="mt-2 text-sm font-medium">Versi yang ditampilkan: v{standard.display_version?.version_number ?? standard.version} · {standard.working_version_id ? "Draft revisi" : standard.active_version_id ? "Versi aktif" : "Draft awal"}</p></div>
                {canManage && canEditVersion && <div className="flex flex-col gap-2"><label className="text-xs font-medium text-slate-600">Tanggal mulai berlaku<input type="date" value={effectiveDate} onChange={e => setEffectiveDate(e.target.value)} className="mt-1 block rounded-lg border p-2 text-sm"/></label><button type="button" disabled={saving} onClick={() => void activateVersion()} className="rounded-lg bg-green-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Aktifkan Versi Draft</button></div>}
              </div>
              {canManage && standard.active_version_id && !standard.working_version_id && <form onSubmit={createRevision} className="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-[1fr_auto]"><label className="text-sm font-medium">Alasan revisi<textarea required minLength={5} maxLength={3000} value={revisionReason} onChange={e => setRevisionReason(e.target.value)} rows={2} placeholder="Contoh: Penyesuaian indikator berdasarkan hasil AMI dan perubahan ketentuan." className="mt-1 w-full rounded-lg border p-2.5 text-sm"/></label><div className="flex items-end"><button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Buat Draft Revisi</button></div></form>}
              <div className="mt-4 divide-y rounded-lg border">{(standard.versions ?? []).map(version => <div key={version.id} className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm"><div><p className="font-semibold">Versi {version.version_number} {version.id === standard.display_version?.id ? "· Sedang ditampilkan" : ""}</p><p className="text-xs text-slate-500">{version.revision_reason || "Versi awal"}{version.effective_date ? " · Berlaku " + version.effective_date : ""}</p><p className="text-xs text-slate-500">{version.creator?.name ? "Dibuat oleh " + version.creator.name : ""}{version.activator?.name ? " · Diaktifkan oleh " + version.activator.name : ""}</p></div><div className="flex items-center gap-2"><span className={"rounded-full px-2.5 py-1 text-xs font-semibold " + (version.status === "active" ? "bg-green-50 text-green-700" : version.status === "draft" ? "bg-amber-50 text-amber-700" : "bg-slate-100 text-slate-600")}>{version.status === "active" ? "Aktif" : version.status === "draft" ? "Draft" : "Arsip"}</span><button type="button" onClick={() => void load(version.id)} disabled={version.id === standard.display_version?.id} className="rounded-md border px-2 py-1 text-xs disabled:opacity-40">Lihat</button></div></div>)}</div>
            </section>
            <section className="mt-6 overflow-hidden rounded-2xl border bg-white shadow-sm">
              <div className="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
                <div><h2 className="font-semibold">Indikator Standar</h2><p className="mt-1 text-xs text-slate-500">{standard.indicators?.length ?? 0} indikator terdaftar</p></div>
                {canManage && <div className="flex flex-wrap gap-2"><button onClick={() => { setEditingIndicatorId(null); setIndicatorForm({ code: "", statement: "", target: "", measurement_unit: "", evidence_required: true }); setShowIndicatorForm(value => !value); }} disabled={!canEditVersion} className="flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-40"><Plus size={16}/> Tambah Indikator</button><button type="button" onClick={() => void downloadFile(`/standards/${params.id}/indicators/import-template`, "template-indikator-simutu.xlsx").catch(e => setError(e instanceof Error ? e.message : "Template gagal diunduh."))} className="flex items-center gap-2 rounded-lg border bg-white px-3 py-2 text-sm font-medium"><Download size={16}/> Template Excel</button></div>}
              </div>

              {importMessage && <div className="border-b bg-green-50 px-5 py-3 text-sm text-green-800">{importMessage}</div>}
              <form onSubmit={submitIndicatorImport} className="flex flex-col gap-3 border-b bg-slate-50 p-5 sm:flex-row sm:items-end">
                <label className="flex-1 text-sm font-medium">Impor banyak indikator dari Excel (.xlsx/.csv)
                  <input name="indicator_file" type="file" accept=".xlsx,.csv,.txt" disabled={!canEditVersion} required className="mt-1 block w-full rounded-lg border bg-white p-2 text-sm font-normal"/>
                </label>
                <button disabled={importing || !canEditVersion} className="flex items-center justify-center gap-2 rounded-lg border bg-white px-4 py-2.5 text-sm font-semibold disabled:opacity-50">
                  <FileUp size={16}/>{importing ? "Mengimpor..." : "Impor Excel"}
                </button>
              </form>

              {showIndicatorForm && canEditVersion && <form onSubmit={submitIndicator} className="grid gap-4 border-b bg-slate-50 p-5 md:grid-cols-2">
                <label className="text-sm font-medium">Kode indikator
                  <input required maxLength={50} value={indicatorForm.code} onChange={e => setIndicatorForm({ ...indicatorForm, code: e.target.value })} placeholder="Contoh: IKU-001" className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium">Target
                  <input value={indicatorForm.target} onChange={e => setIndicatorForm({ ...indicatorForm, target: e.target.value })} placeholder="Contoh: 80%" className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium md:col-span-2">Pernyataan indikator
                  <textarea required rows={3} value={indicatorForm.statement} onChange={e => setIndicatorForm({ ...indicatorForm, statement: e.target.value })} placeholder="Tuliskan rumusan indikator yang terukur" className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium">Satuan pengukuran
                  <input value={indicatorForm.measurement_unit} onChange={e => setIndicatorForm({ ...indicatorForm, measurement_unit: e.target.value })} placeholder="Persen, orang, dokumen, dll." className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={indicatorForm.evidence_required} onChange={e => setIndicatorForm({ ...indicatorForm, evidence_required: e.target.checked })}/> Memerlukan bukti dukung</label>
                <div className="flex justify-end gap-2 md:col-span-2">
                  <button type="button" onClick={() => { setShowIndicatorForm(false); setEditingIndicatorId(null); }} className="rounded-lg border bg-white px-4 py-2 text-sm">Batal</button>
                  <button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editingIndicatorId ? "Simpan Perubahan" : "Simpan Indikator"}</button>
                </div>
              </form>}

              {standard.indicators?.length ? <div className="divide-y">{standard.indicators.map((indicator, index) => <article key={indicator.id} className="p-5">
                <div className="flex flex-wrap items-start justify-between gap-2"><div><p className="text-xs font-semibold text-blue-700">{indicator.code || `Indikator ${index + 1}`}</p><p className="mt-1 font-medium text-slate-900">{indicator.statement}</p></div><div className="flex flex-wrap items-center gap-2"><span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{indicator.evidence_required ? "Bukti dukung wajib" : "Bukti dukung opsional"}</span>{canManage && <><button type="button" onClick={() => startEditIndicator(indicator)} disabled={!canEditVersion} className="flex items-center gap-1 rounded-md border px-2 py-1 text-xs hover:bg-slate-50 disabled:opacity-40"><Pencil size={13}/> Edit</button><button type="button" onClick={() => void deleteIndicator(indicator)} disabled={!canEditVersion} className="flex items-center gap-1 rounded-md border border-red-200 px-2 py-1 text-xs text-red-700 hover:bg-red-50 disabled:opacity-40"><Trash2 size={13}/> Hapus</button></>}</div></div>
                <div className="mt-3 grid gap-3 text-sm sm:grid-cols-2"><div><span className="text-slate-500">Target: </span><span className="font-medium">{indicator.target || "Belum ditetapkan"}</span></div><div><span className="text-slate-500">Satuan: </span><span className="font-medium">{indicator.measurement_unit || "Belum ditetapkan"}</span></div></div>
                <div className="mt-4 rounded-lg bg-slate-50 p-3">
                  <div className="mb-2 flex flex-wrap items-center justify-between gap-2"><p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Pemetaan referensi</p>{canManage && <button type="button" onClick={() => startAddMapping(indicator)} disabled={!standard.working_version_id} className="rounded-md border bg-white px-2 py-1 text-xs font-medium hover:bg-slate-100 disabled:opacity-40">Tambah Pemetaan</button>}</div>
                  {indicator.mappings?.length ? <div className="space-y-2">{indicator.mappings.map(mapping => <div key={mapping.id} className="flex flex-wrap items-center justify-between gap-2 rounded-md border border-slate-200 bg-white p-2 text-sm"><div><span className="font-medium">{mapping.source_name || sourceLabel(mapping.source_type)} · {mapping.reference_code}</span>{mapping.reference_title && <span className="text-slate-600"> — {mapping.reference_title}</span>}{mapping.study_program_code && <span className="ml-1 text-xs text-slate-500">(Prodi: {mapping.study_program_code})</span>}</div>{canManage && <div className="flex gap-1"><button type="button" onClick={() => startEditMapping(indicator, mapping)} disabled={!standard.working_version_id} className="rounded border px-2 py-1 text-xs hover:bg-slate-50 disabled:opacity-40">Edit</button><button type="button" onClick={() => void deleteMapping(indicator, mapping)} disabled={!standard.working_version_id} className="rounded border border-red-200 px-2 py-1 text-xs text-red-700 hover:bg-red-50 disabled:opacity-40">Hapus</button></div>}</div>)}</div> : <p className="text-xs text-slate-500">Belum ada pemetaan referensi.</p>}
                  {mappingIndicatorId === indicator.id && canEditVersion && <form onSubmit={submitMapping} className="mt-3 grid gap-3 border-t pt-3 sm:grid-cols-2">
                    <label className="text-xs font-medium">Jenis sumber<select value={mappingForm.source_type} onChange={e => setMappingForm({ ...mappingForm, source_type: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2"><option value="sn_dikti">SN Dikti</option><option value="accreditation">Akreditasi</option><option value="institutional">Internal</option></select></label>
                    <label className="text-xs font-medium">Nama sumber<input required value={mappingForm.source_name} onChange={e => setMappingForm({ ...mappingForm, source_name: e.target.value })} placeholder="BAN-PT / LAMEMBA" className="mt-1 w-full rounded-lg border bg-white p-2"/></label>
                    <label className="text-xs font-medium">Kode referensi<input required value={mappingForm.reference_code} onChange={e => setMappingForm({ ...mappingForm, reference_code: e.target.value })} placeholder="LED-01" className="mt-1 w-full rounded-lg border bg-white p-2"/></label>
                    <label className="text-xs font-medium">Judul/kriteria<input value={mappingForm.reference_title} onChange={e => setMappingForm({ ...mappingForm, reference_title: e.target.value })} placeholder="Nama kriteria" className="mt-1 w-full rounded-lg border bg-white p-2"/></label>
                    <label className="text-xs font-medium sm:col-span-2">Kode program studi (opsional)<input value={mappingForm.study_program_code} onChange={e => setMappingForm({ ...mappingForm, study_program_code: e.target.value })} placeholder="ES, PS, MPI, HKI, HES" className="mt-1 w-full rounded-lg border bg-white p-2"/></label>
                    <div className="flex justify-end gap-2 sm:col-span-2"><button type="button" onClick={() => { setMappingIndicatorId(null); setEditingMappingId(null); }} className="rounded-lg border bg-white px-3 py-2 text-xs">Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editingMappingId ? "Simpan Perubahan" : "Simpan Pemetaan"}</button></div>
                  </form>}
                </div>
              </article>)}</div> : <div className="p-10 text-center"><p className="font-medium text-slate-700">Belum ada indikator</p><p className="mt-1 text-sm text-slate-500">Tambahkan indikator agar standar dapat digunakan sebagai dasar evaluasi mutu.</p></div>}
            </section>
          </> : <div className="rounded-xl border bg-white p-8 text-center text-sm text-slate-500">Standar tidak ditemukan.</div>}
      </div>
    </main>
  );
}
