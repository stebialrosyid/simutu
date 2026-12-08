"use client";

import { ChangeEvent, FormEvent, useCallback, useEffect, useState } from "react";
import { useParams, useRouter } from "next/navigation";
import Link from "next/link";
import { ArrowLeft, Paperclip, Send, Plus, RefreshCw, Pencil, Trash2, Eye, Download } from "lucide-react";
import { api, downloadFile, previewFile } from "@/lib/api";

type Indicator = { id: number; code: string; statement: string; standard?: { code: string; title: string } };
type Standard = { id: number; code: string; title: string; working_version?: { indicators?: Indicator[] }; active_version?: { indicators?: Indicator[] } };
type Evidence = { id: number; original_name: string; description: string | null; file_size: number; mime_type?: string };
type Result = {
  id: number;
  achievement_status: string;
  score: string | null;
  narrative: string | null;
  strengths: string | null;
  weaknesses: string | null;
  follow_up_plan: string | null;
  indicator: Indicator;
  evidences: Evidence[];
};
type CurrentUser = { roles: { permissions: { name: string }[] }[] };
type Evaluation = {
  id: number;
  title: string;
  period_start: string;
  period_end: string;
  status: string;
  review_notes: string | null;
  institution?: { name: string };
  scope_type?: string;
  faculty?: { name: string };
  study_program?: { name: string };
  scope_unit?: { name: string };
  creator?: { name: string };
  results: Result[];
};


function formatPeriodDate(value: string) {
  return new Intl.DateTimeFormat("id-ID", {
    timeZone: "Asia/Jakarta", day: "numeric", month: "long", year: "numeric",
  }).format(new Date(value));
}

const statusLabels: Record<string, string> = {
  draft: "Draft", in_progress: "Berjalan", submitted: "Diajukan",
  returned: "Perlu perbaikan", verified: "Terverifikasi", closed: "Ditutup",
};
const achievementLabels: Record<string, string> = {
  not_achieved: "Belum tercapai", partially_achieved: "Tercapai sebagian",
  achieved: "Tercapai", exceeded: "Melampaui",
};

export default function SelfEvaluationDetailPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const id = params.id;
  const [evaluation, setEvaluation] = useState<Evaluation | null>(null);
  const [canManage, setCanManage] = useState(false);
  const [canReview, setCanReview] = useState(false);
  const [standards, setStandards] = useState<Standard[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [showForm, setShowForm] = useState(false);
  const [editingResultId, setEditingResultId] = useState<number | null>(null);
  const [reviewNotes, setReviewNotes] = useState("");
  const [form, setForm] = useState({
    standard_indicator_id: "", achievement_status: "not_achieved", score: "",
    narrative: "", strengths: "", weaknesses: "", follow_up_plan: "",
  });

  const load = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const [record, me] = await Promise.all([
        api<Evaluation>(`/self-evaluations/${id}`),
        api<{ user: CurrentUser }>("/me"),
      ]);
      const permissions = me.user.roles.flatMap(role => role.permissions.map(permission => permission.name));
      const mayManage = permissions.includes("self-evaluation.manage");
      setEvaluation(record);
      setCanManage(mayManage);
      setCanReview(permissions.includes("self-evaluation.review"));
      if (mayManage) {
        const standardData = await api<{ data: Standard[] }>("/standards?per_page=100");
        setStandards(standardData.data);
      } else {
        setStandards([]);
      }
    } catch (e) {
      const message = e instanceof Error ? e.message : "Gagal memuat detail evaluasi.";
      setError(message);
      if (message.toLowerCase().includes("unauthenticated")) router.replace("/login");
    } finally {
      setLoading(false);
    }
  }, [id, router]);

  useEffect(() => {
    if (!localStorage.getItem("simutu_token")) {
      router.replace("/login");
      return;
    }
    void load();
  }, [load, router]);

  function startEditResult(result: Result) {
    setEditingResultId(result.id);
    setForm({
      standard_indicator_id: String(result.indicator.id),
      achievement_status: result.achievement_status,
      score: result.score ?? "",
      narrative: result.narrative ?? "",
      strengths: result.strengths ?? "",
      weaknesses: result.weaknesses ?? "",
      follow_up_plan: result.follow_up_plan ?? "",
    });
    setShowForm(true);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function cancelResultEdit() {
    setEditingResultId(null);
    setForm({ standard_indicator_id: "", achievement_status: "not_achieved", score: "", narrative: "", strengths: "", weaknesses: "", follow_up_plan: "" });
    setShowForm(false);
  }

  async function deleteResult(result: Result) {
    if (!window.confirm("Hapus penilaian indikator ini beserta dokumen bukti pendukungnya? Tindakan ini tidak dapat dibatalkan.")) return;
    setSaving(true);
    setError("");
    try {
      await api(`/self-evaluations/${id}/results/${result.id}`, { method: "DELETE" });
      if (editingResultId === result.id) cancelResultEdit();
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Penilaian gagal dihapus.");
    } finally {
      setSaving(false);
    }
  }

  async function saveResult(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api<Result>(`/self-evaluations/${id}/results`, {
        method: "POST",
        body: JSON.stringify({ ...form, score: form.score === "" ? null : Number(form.score) }),
      });
      setForm({ standard_indicator_id: "", achievement_status: "not_achieved", score: "", narrative: "", strengths: "", weaknesses: "", follow_up_plan: "" });
      setEditingResultId(null);
      setShowForm(false);
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Hasil evaluasi gagal disimpan.");
    } finally {
      setSaving(false);
    }
  }

  async function downloadEvidence(evidence: Evidence) {
    try {
      await downloadFile(`/self-evaluations/${id}/evidences/${evidence.id}/download`, evidence.original_name);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Unduhan bukti gagal.");
    }
  }

  async function viewEvidence(evidence: Evidence) {
    try {
      await previewFile(`/self-evaluations/${id}/evidences/${evidence.id}/download?inline=1`);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Pratinjau dokumen gagal.");
    }
  }

  async function deleteEvidence(evidence: Evidence) {
    if (!window.confirm(`Hapus dokumen "${evidence.original_name}"? File yang dihapus tidak dapat dipulihkan.`)) return;
    setSaving(true);
    setError("");
    try {
      await api(`/self-evaluations/${id}/evidences/${evidence.id}`, { method: "DELETE" });
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Bukti pendukung gagal dihapus.");
    } finally {
      setSaving(false);
    }
  }

  async function uploadEvidence(resultId: number, event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    if (!file) return;
    const data = new FormData();
    data.append("file", file);
    data.append("description", file.name);
    setError("");
    try {
      await api(`/self-evaluations/${id}/results/${resultId}/evidences`, { method: "POST", body: data });
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Unggah bukti gagal.");
    } finally {
      event.target.value = "";
    }
  }

  async function submitEvaluation() {
    if (!window.confirm("Ajukan evaluasi diri ini untuk ditinjau? Setelah diajukan, isian akan dikunci sampai dikembalikan oleh peninjau.")) return;
    setSaving(true);
    setError("");
    try {
      await api(`/self-evaluations/${id}/submit`, { method: "POST" });
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Pengajuan gagal.");
    } finally {
      setSaving(false);
    }
  }

  async function reviewEvaluation(decision: "verified" | "returned") {
    if (decision === "returned" && reviewNotes.trim().length < 5) {
      setError("Catatan wajib diisi minimal 5 karakter jika evaluasi dikembalikan.");
      return;
    }
    setSaving(true);
    setError("");
    try {
      await api(`/self-evaluations/${id}/review`, {
        method: "POST",
        body: JSON.stringify({ decision, review_notes: reviewNotes }),
      });
      setReviewNotes("");
      await load();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Tinjauan gagal disimpan.");
    } finally {
      setSaving(false);
    }
  }

  const editable = canManage && evaluation ? ["draft", "in_progress", "returned"].includes(evaluation.status) : false;
  const indicatorOptions = standards.flatMap(standard => {
    // Evaluations use the active version. A draft standard without an active
    // version may use its initial working draft.
    const indicators = standard.active_version?.indicators ?? standard.working_version?.indicators ?? [];
    return indicators.map(indicator => ({
      id: indicator.id,
      label: `${standard.code} · ${indicator.code} — ${indicator.statement}`,
    }));
  });

  return (
    <main className="min-h-screen bg-slate-50">
      <header className="border-b bg-white px-5 py-4">
        <div className="mx-auto flex max-w-6xl items-center justify-between">
          <div className="flex items-center gap-3">
            <Link href="/self-evaluations" className="rounded-lg border p-2 text-slate-600 hover:bg-slate-50" aria-label="Kembali"><ArrowLeft size={18}/></Link>
            <div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Detail Evaluasi</h1></div>
          </div>
          <button onClick={() => void load()} className="flex items-center gap-2 rounded-lg border bg-white px-3 py-2 text-sm"><RefreshCw size={16}/> Muat ulang</button>
        </div>
      </header>

      <div className="mx-auto max-w-6xl p-5 md:p-8">
        {error && <div className="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
        {loading || !evaluation ? <p className="p-8 text-center text-sm text-slate-500">Memuat detail evaluasi...</p> : <>
          <section className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div><p className="text-sm text-slate-500">{evaluation.institution?.name}</p><h2 className="mt-1 text-2xl font-bold">{evaluation.title}</h2><p className="mt-2 text-sm text-slate-500">Periode: {formatPeriodDate(evaluation.period_start)} – {formatPeriodDate(evaluation.period_end)}</p><p className="mt-1 text-sm text-slate-500">Lingkup: {evaluation.scope_type === "faculty" ? "Fakultas · " + (evaluation.faculty?.name ?? "") : evaluation.scope_type === "study_program" ? "Program Studi · " + (evaluation.study_program?.name ?? "") : evaluation.scope_type === "unit" ? "Unit Kerja · " + (evaluation.scope_unit?.name ?? "") : "Institusi"}</p><p className="mt-1 text-xs text-slate-400">Dibuat oleh {evaluation.creator?.name ?? "—"}</p></div>
              <span className="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700">{statusLabels[evaluation.status] ?? evaluation.status}</span>
            </div>
            {evaluation.review_notes && <div className="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Catatan peninjau: {evaluation.review_notes}</div>}
            {evaluation.status === "submitted" && canReview && <div className="mt-5 border-t pt-4">
              <label className="block text-sm font-medium">Catatan peninjau
                <textarea rows={2} value={reviewNotes} onChange={e => setReviewNotes(e.target.value)} placeholder="Isi catatan jika perlu mengembalikan evaluasi..." className="mt-1 w-full rounded-lg border p-2.5"/>
              </label>
              <div className="mt-3 flex flex-wrap justify-end gap-2">
                <button disabled={saving} onClick={() => void reviewEvaluation("returned")} className="rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-amber-800 disabled:opacity-50">Kembalikan untuk Perbaikan</button>
                <button disabled={saving} onClick={() => void reviewEvaluation("verified")} className="rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Verifikasi Evaluasi</button>
              </div>
            </div>}
          </section>

          <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
              <div><h2 className="font-semibold">Hasil Evaluasi Indikator</h2><p className="mt-1 text-xs text-slate-500">{evaluation.results.length} indikator telah dinilai</p></div>
              {editable && <button onClick={() => setShowForm(value => !value)} className="flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white"><Plus size={16}/> Tambah Penilaian</button>}
            </div>

            {showForm && editable && <form onSubmit={saveResult} className="border-b bg-slate-50 p-5">
              <h3 className="mb-4 font-semibold">{editingResultId ? "Edit Penilaian Indikator" : "Penilaian Indikator"}</h3>
              <div className="grid gap-4 md:grid-cols-2">
                <label className="text-sm font-medium md:col-span-2">Indikator standar
                  <select required value={form.standard_indicator_id} onChange={e => setForm({ ...form, standard_indicator_id: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5">
                    <option value="">Pilih indikator</option>{indicatorOptions.map(option => <option key={option.id} value={option.id}>{option.label}</option>)}
                  </select>
                </label>
                <label className="text-sm font-medium">Status capaian
                  <select value={form.achievement_status} onChange={e => setForm({ ...form, achievement_status: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5">
                    <option value="not_achieved">Belum tercapai</option><option value="partially_achieved">Tercapai sebagian</option><option value="achieved">Tercapai</option><option value="exceeded">Melampaui</option>
                  </select>
                </label>
                <label className="text-sm font-medium">Skor (0–100)
                  <input type="number" min="0" max="100" step="0.01" value={form.score} onChange={e => setForm({ ...form, score: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium md:col-span-2">Uraian evaluasi
                  <textarea rows={3} value={form.narrative} onChange={e => setForm({ ...form, narrative: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium">Kekuatan
                  <textarea rows={2} value={form.strengths} onChange={e => setForm({ ...form, strengths: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium">Kelemahan
                  <textarea rows={2} value={form.weaknesses} onChange={e => setForm({ ...form, weaknesses: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
                <label className="text-sm font-medium md:col-span-2">Rencana tindak lanjut
                  <textarea rows={2} value={form.follow_up_plan} onChange={e => setForm({ ...form, follow_up_plan: e.target.value })} className="mt-1 w-full rounded-lg border bg-white p-2.5"/>
                </label>
              </div>
              <div className="mt-4 flex justify-end gap-2">
                <button type="button" onClick={cancelResultEdit} className="rounded-lg border bg-white px-4 py-2 text-sm">Batal</button>
                <button disabled={saving || !indicatorOptions.length} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editingResultId ? "Simpan Perubahan" : "Simpan Penilaian"}</button>
              </div>
            </form>}

            {evaluation.results.length ? <div className="divide-y">{evaluation.results.map(result => <article key={result.id} className="p-5">
              {editable && <div className="mb-3 flex justify-end gap-2">
                <button onClick={() => startEditResult(result)} className="flex items-center gap-1 rounded-lg border px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50"><Pencil size={14}/> Edit</button>
                <button onClick={() => void deleteResult(result)} disabled={saving} className="flex items-center gap-1 rounded-lg border px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50 disabled:opacity-50"><Trash2 size={14}/> Hapus</button>
              </div>}
              <div className="flex flex-wrap items-start justify-between gap-2"><div><p className="text-xs font-semibold text-blue-700">{result.indicator?.standard?.code} · {result.indicator?.code}</p><h3 className="mt-1 font-semibold">{result.indicator?.statement}</h3></div><span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium">{achievementLabels[result.achievement_status] ?? result.achievement_status}</span></div>
              {result.score !== null && <p className="mt-2 text-sm text-slate-600">Skor: <strong>{result.score}</strong>/100</p>}
              {result.narrative && <p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{result.narrative}</p>}
              <div className="mt-3 grid gap-3 text-sm md:grid-cols-2">
                {result.strengths && <div className="rounded-lg bg-green-50 p-3"><strong className="text-green-800">Kekuatan</strong><p className="mt-1 whitespace-pre-wrap text-green-900">{result.strengths}</p></div>}
                {result.weaknesses && <div className="rounded-lg bg-amber-50 p-3"><strong className="text-amber-800">Kelemahan</strong><p className="mt-1 whitespace-pre-wrap text-amber-900">{result.weaknesses}</p></div>}
              </div>
              {result.follow_up_plan && <p className="mt-3 text-sm text-slate-600"><strong>Rencana tindak lanjut:</strong> {result.follow_up_plan}</p>}
              <div className="mt-4 flex flex-wrap items-center gap-3">
                {result.evidences.length ? <div className="flex flex-wrap gap-2">{result.evidences.map(evidence => <div key={evidence.id} className="flex flex-wrap items-center gap-1 rounded-lg border bg-slate-50 p-1.5">
                  <span className="px-2 text-xs font-medium text-slate-700">{evidence.original_name}</span>
                  {/\.(pdf|jpe?g|png|gif|webp)$/i.test(evidence.original_name) && <button type="button" onClick={() => void viewEvidence(evidence)} className="flex items-center gap-1 rounded-md border bg-white px-2 py-1.5 text-xs text-blue-700 hover:bg-blue-50"><Eye size={13}/> View</button>}
                  <button type="button" onClick={() => void downloadEvidence(evidence)} className="flex items-center gap-1 rounded-md border bg-white px-2 py-1.5 text-xs text-green-700 hover:bg-green-50"><Download size={13}/> Download</button>
                  {editable && <button type="button" onClick={() => void deleteEvidence(evidence)} disabled={saving} aria-label={`Hapus ${evidence.original_name}`} title="Hapus dokumen" className="rounded-lg border border-red-200 bg-white p-1.5 text-red-700 hover:bg-red-50 disabled:opacity-50"><Trash2 size={13}/></button>}
                </div>)}</div> : <div className="text-xs text-slate-500">Belum ada bukti pendukung.</div>}
                {editable && <label className="flex cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium hover:bg-slate-50"><Paperclip size={14}/> Unggah bukti<input type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" className="hidden" onChange={event => void uploadEvidence(result.id, event)}/></label>}
              </div>
            </article>)}</div> : <div className="p-10 text-center text-sm text-slate-500">Belum ada indikator yang dinilai. Tambahkan penilaian untuk memulai.</div>}
          </section>

          {editable && <div className="mt-6 flex justify-end">
            <button disabled={saving || !evaluation.results.length} onClick={() => void submitEvaluation()} className="flex items-center gap-2 rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50"><Send size={16}/> Ajukan untuk Ditinjau</button>
          </div>}
        </>}
      </div>
    </main>
  );
}
