"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import { api } from "@/lib/api";
import { Building2, GraduationCap, Landmark, Plus, RefreshCw, Users, Pencil, Trash2, X } from "lucide-react";

type Institution = { id: number; name: string };
type Faculty = { id: number; institution_id: number; code: string; name: string; institution?: Institution };
type Program = { id: number; faculty_id: number; code: string; pddikti_code: string | null; name: string; degree_level: string | null; accreditation_status: string | null; faculty?: { id: number; name: string } };
type Unit = { id: number; institution_id: number; code: string; name: string; unit_type: string | null; institution?: Institution };
type Page<T> = { data: T[] };
type Tab = "program" | "faculty" | "unit";
type Editable = Program | Faculty | Unit;
const field = "w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100";

export default function MasterDataPage() {
  const [institutions, setInstitutions] = useState<Institution[]>([]);
  const [faculties, setFaculties] = useState<Faculty[]>([]);
  const [programs, setPrograms] = useState<Program[]>([]);
  const [units, setUnits] = useState<Unit[]>([]);
  const [tab, setTab] = useState<Tab>("program");
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [deleting, setDeleting] = useState<number | null>(null);
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState<Editable | null>(null);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  const load = useCallback(async () => {
    setLoading(true); setError("");
    try {
      const [i, f, p, u] = await Promise.all([
        api<Institution[]>("/institutions"),
        api<Page<Faculty>>("/faculties"),
        api<Page<Program>>("/study-programs"),
        api<Page<Unit>>("/units"),
      ]);
      setInstitutions(i); setFaculties(f.data); setPrograms(p.data); setUnits(u.data);
    } catch (e) { setError(e instanceof Error ? e.message : "Gagal memuat data master."); }
    finally { setLoading(false); }
  }, []);
  useEffect(() => { void load(); }, [load]);

  function closeForm() { setShowForm(false); setEditing(null); }

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    const value = (key: string) => String(form.get(key) || "").trim();
    let endpoint = "";
    let payload: Record<string, unknown> = {};
    if (tab === "program") {
      endpoint = "/study-programs";
      payload = { faculty_id: Number(value("faculty_id")), code: value("code").toUpperCase(), pddikti_code: value("pddikti_code") || null, name: value("name"), degree_level: value("degree_level") || "S1", accreditation_status: value("accreditation_status") || null };
    } else if (tab === "faculty") {
      endpoint = "/faculties";
      payload = { institution_id: Number(value("institution_id")), code: value("code").toUpperCase(), name: value("name") };
    } else {
      endpoint = "/units";
      payload = { institution_id: Number(value("institution_id")), code: value("code").toUpperCase(), name: value("name"), unit_type: value("unit_type") || null };
    }
    setSaving(true); setError(""); setNotice("");
    try {
      await api(editing ? `${endpoint}/${editing.id}` : endpoint, { method: editing ? "PUT" : "POST", body: JSON.stringify(payload) });
      setNotice((tab === "program" ? "Program studi" : tab === "faculty" ? "Fakultas" : "Unit kerja") + (editing ? " berhasil diperbarui." : " berhasil ditambahkan."));
      closeForm(); await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Data gagal disimpan."); }
    finally { setSaving(false); }
  }

  function editRecord(record: Editable) {
    setEditing(record); setError(""); setNotice(""); setShowForm(true);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  async function deleteRecord(record: Editable) {
    const kind = tab === "program" ? "program studi" : tab === "faculty" ? "fakultas" : "unit kerja";
    if (!window.confirm(`Yakin ingin menghapus ${kind} "${record.name}"? Tindakan ini tidak dapat dibatalkan.`)) return;
    setDeleting(record.id); setError(""); setNotice("");
    const endpoint = tab === "program" ? "/study-programs" : tab === "faculty" ? "/faculties" : "/units";
    try {
      await api(`${endpoint}/${record.id}`, { method: "DELETE" });
      setNotice(`${kind[0].toUpperCase() + kind.slice(1)} berhasil dihapus.`);
      await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Data gagal dihapus."); }
    finally { setDeleting(null); }
  }

  function changeTab(next: Tab) { setTab(next); closeForm(); setError(""); setNotice(""); }
  const title = tab === "program" ? "Program Studi" : tab === "faculty" ? "Fakultas" : "Unit Kerja";
  const count = tab === "program" ? programs.length : tab === "faculty" ? faculties.length : units.length;
  const editingProgram = tab === "program" ? editing as Program | null : null;
  const editingFaculty = tab === "faculty" ? editing as Faculty | null : null;
  const editingUnit = tab === "unit" ? editing as Unit | null : null;

  return <div className="min-h-screen bg-slate-50">
    <header className="border-b border-slate-200 bg-white px-5 py-4 md:px-8"><div className="mx-auto flex max-w-7xl items-center justify-between gap-3">
      <div><a href="/" className="text-xs font-medium text-blue-700 hover:underline">← Kembali ke Dashboard</a><h1 className="mt-1 text-2xl font-bold text-slate-900">Master Data</h1><p className="mt-1 text-sm text-slate-500">Kelola identitas institusi dan struktur organisasi STEBIA.</p></div>
      <button onClick={() => void load()} disabled={loading} className="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50 disabled:opacity-50"><RefreshCw size={16}/> Muat ulang</button>
    </div></header>
    <main className="mx-auto max-w-7xl p-5 md:p-8">
      <section className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Summary icon={Landmark} label="Institusi" value={institutions.length}/><Summary icon={Building2} label="Fakultas" value={faculties.length}/><Summary icon={GraduationCap} label="Program Studi" value={programs.length}/><Summary icon={Users} label="Unit Kerja" value={units.length}/>
      </section>
      {error && <div role="alert" className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
      {notice && <div role="status" className="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{notice}</div>}
      <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div className="flex flex-col justify-between gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:p-5">
          <div className="flex flex-wrap gap-2">
            <Tab active={tab === "program"} onClick={() => changeTab("program")}>Program Studi</Tab>
            <Tab active={tab === "faculty"} onClick={() => changeTab("faculty")}>Fakultas</Tab>
            <Tab active={tab === "unit"} onClick={() => changeTab("unit")}>Unit Kerja</Tab>
          </div>
          <button onClick={() => { setError(""); setNotice(""); if (showForm) closeForm(); else { setEditing(null); setShowForm(true); } }} className="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"><Plus size={17}/>{showForm && !editing ? "Tutup Formulir" : "Tambah " + title}</button>
        </div>
        {showForm && <div className="border-b border-slate-200 bg-slate-50 p-4 sm:p-6">
          <div className="mb-4 flex items-center justify-between"><h3 className="font-semibold text-slate-900">{editing ? "Edit " + title : "Tambah " + title}</h3><button type="button" onClick={closeForm} className="rounded p-1 text-slate-500 hover:bg-slate-200" aria-label="Tutup"><X size={18}/></button></div>
          <form key={`${tab}-${editing?.id ?? "new"}`} onSubmit={save} className="grid gap-4 md:grid-cols-2">
            {tab === "program" ? <>
              <Field label="Fakultas"><select name="faculty_id" required className={field} defaultValue={editingProgram?.faculty_id ?? ""}><option value="" disabled>Pilih fakultas</option>{faculties.map(f => <option key={f.id} value={f.id}>{f.name}</option>)}</select></Field>
              <Field label="Nama program studi"><input name="name" required maxLength={150} className={field} defaultValue={editingProgram?.name ?? ""} placeholder="Contoh: S1 Ekonomi Syariah"/></Field>
              <Field label="Kode internal SIMUTU"><input name="code" required maxLength={30} className={field} defaultValue={editingProgram?.code ?? ""} placeholder="Contoh: ES"/></Field>
              <Field label="Kode PDDikti (opsional)"><input name="pddikti_code" inputMode="numeric" pattern="[0-9]*" maxLength={20} className={field} defaultValue={editingProgram?.pddikti_code ?? ""} placeholder="Kosongkan jika belum tersedia"/></Field>
              <Field label="Jenjang"><select name="degree_level" className={field} defaultValue={editingProgram?.degree_level ?? "S1"}><option>S1</option><option>D3</option><option>D4</option><option>S2</option><option>S3</option></select></Field>
              <Field label="Status akreditasi (opsional)"><input name="accreditation_status" maxLength={50} className={field} defaultValue={editingProgram?.accreditation_status ?? ""} placeholder="Contoh: Baik Sekali"/></Field>
            </> : tab === "faculty" ? <>
              <Field label="Institusi"><select name="institution_id" required className={field} defaultValue={editingFaculty?.institution_id ?? ""}><option value="" disabled>Pilih institusi</option>{institutions.map(i => <option key={i.id} value={i.id}>{i.name}</option>)}</select></Field>
              <Field label="Nama fakultas"><input name="name" required maxLength={150} className={field} defaultValue={editingFaculty?.name ?? ""} placeholder="Nama fakultas"/></Field>
              <Field label="Kode fakultas"><input name="code" required maxLength={30} className={field} defaultValue={editingFaculty?.code ?? ""} placeholder="Contoh: FEBI"/></Field>
            </> : <>
              <Field label="Institusi"><select name="institution_id" required className={field} defaultValue={editingUnit?.institution_id ?? ""}><option value="" disabled>Pilih institusi</option>{institutions.map(i => <option key={i.id} value={i.id}>{i.name}</option>)}</select></Field>
              <Field label="Nama unit kerja"><input name="name" required maxLength={150} className={field} defaultValue={editingUnit?.name ?? ""} placeholder="Contoh: Lembaga Penjaminan Mutu"/></Field>
              <Field label="Kode unit"><input name="code" required maxLength={30} className={field} defaultValue={editingUnit?.code ?? ""} placeholder="Contoh: LPM"/></Field>
              <Field label="Jenis unit (opsional)"><input name="unit_type" maxLength={50} className={field} defaultValue={editingUnit?.unit_type ?? ""} placeholder="Contoh: Lembaga"/></Field>
            </>}
            <div className="md:col-span-2 flex justify-end gap-2"><button type="button" onClick={closeForm} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-white">Batal</button><button disabled={saving || (tab === "program" && faculties.length === 0)} className="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{saving ? "Menyimpan..." : editing ? "Simpan Perubahan" : "Simpan " + title}</button></div>
          </form>
          {tab === "program" && faculties.length === 0 && <p className="mt-3 text-sm text-amber-700">Tambahkan fakultas terlebih dahulu sebelum menambahkan program studi.</p>}
        </div>}
        <div className="p-4 sm:p-5"><div className="mb-4"><h2 className="font-semibold text-slate-900">{title}</h2><p className="text-xs text-slate-500">{count} data terdaftar</p></div>
          {loading ? <p className="py-10 text-center text-sm text-slate-500">Memuat data...</p> : tab === "program" ?
            <div className="overflow-x-auto"><table className="w-full min-w-[900px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-3 py-3">Kode internal</th><th className="px-3 py-3">Kode PDDikti</th><th className="px-3 py-3">Program Studi</th><th className="px-3 py-3">Jenjang</th><th className="px-3 py-3">Fakultas</th><th className="px-3 py-3">Akreditasi</th><th className="px-3 py-3">Aksi</th></tr></thead><tbody className="divide-y divide-slate-100">{programs.map(p => <tr key={p.id}><td className="px-3 py-3 font-semibold">{p.code}</td><td className="px-3 py-3">{p.pddikti_code || <span className="text-amber-700">Belum tersedia</span>}</td><td className="px-3 py-3 font-medium">{p.name}</td><td className="px-3 py-3">{p.degree_level || "—"}</td><td className="px-3 py-3">{p.faculty?.name || "—"}</td><td className="px-3 py-3">{p.accreditation_status || "—"}</td><Actions onEdit={() => editRecord(p)} onDelete={() => void deleteRecord(p)} deleting={deleting === p.id}/></tr>)}</tbody></table>{programs.length === 0 && <Empty/>}</div> :
            tab === "faculty" ? <div className="overflow-x-auto"><table className="w-full min-w-[620px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-3 py-3">Kode</th><th className="px-3 py-3">Nama Fakultas</th><th className="px-3 py-3">Institusi</th><th className="px-3 py-3">Aksi</th></tr></thead><tbody className="divide-y divide-slate-100">{faculties.map(f => <tr key={f.id}><td className="px-3 py-3 font-semibold">{f.code}</td><td className="px-3 py-3">{f.name}</td><td className="px-3 py-3">{f.institution?.name || "—"}</td><Actions onEdit={() => editRecord(f)} onDelete={() => void deleteRecord(f)} deleting={deleting === f.id}/></tr>)}</tbody></table>{faculties.length === 0 && <Empty/>}</div> :
            <div className="overflow-x-auto"><table className="w-full min-w-[620px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500"><tr><th className="px-3 py-3">Kode</th><th className="px-3 py-3">Nama Unit</th><th className="px-3 py-3">Jenis</th><th className="px-3 py-3">Institusi</th><th className="px-3 py-3">Aksi</th></tr></thead><tbody className="divide-y divide-slate-100">{units.map(u => <tr key={u.id}><td className="px-3 py-3 font-semibold">{u.code}</td><td className="px-3 py-3">{u.name}</td><td className="px-3 py-3">{u.unit_type || "—"}</td><td className="px-3 py-3">{u.institution?.name || "—"}</td><Actions onEdit={() => editRecord(u)} onDelete={() => void deleteRecord(u)} deleting={deleting === u.id}/></tr>)}</tbody></table>{units.length === 0 && <Empty/>}</div>
          }
        </div>
      </section>
      <p className="mt-5 text-xs text-slate-400">SIMUTU · Master Data · Data ditampilkan langsung dari server.</p>
    </main>
  </div>;
}

function Actions({ onEdit, onDelete, deleting }: { onEdit: () => void; onDelete: () => void; deleting: boolean }) {
  return <td className="whitespace-nowrap px-3 py-3"><div className="flex items-center gap-2"><button type="button" onClick={onEdit} className="inline-flex items-center gap-1 rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><Pencil size={13}/> Edit</button><button type="button" onClick={onDelete} disabled={deleting} className="inline-flex items-center gap-1 rounded-md border border-red-200 px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50 disabled:opacity-50"><Trash2 size={13}/> {deleting ? "Menghapus..." : "Hapus"}</button></div></td>;
}
function Field({ label, children }: { label: string; children: React.ReactNode }) { return <label className="block text-sm font-medium text-slate-700"><span className="mb-1.5 block">{label}</span>{children}</label>; }
function Summary({ icon: Icon, label, value }: { icon: typeof Landmark; label: string; value: number }) { return <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><div className="flex items-center justify-between text-sm text-slate-500"><span>{label}</span><Icon size={19} className="text-blue-700"/></div><div className="mt-2 text-2xl font-bold text-slate-900">{value}</div></div>; }
function Tab({ active, onClick, children }: { active: boolean; onClick: () => void; children: React.ReactNode }) { return <button onClick={onClick} className={"rounded-lg px-3 py-2 text-sm font-medium " + (active ? "bg-blue-700 text-white" : "bg-slate-100 text-slate-600 hover:bg-slate-200")}>{children}</button>; }
function Empty() { return <p className="py-8 text-center text-sm text-slate-500">Belum ada data pada bagian ini.</p>; }
