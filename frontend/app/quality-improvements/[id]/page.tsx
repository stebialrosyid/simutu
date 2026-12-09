"use client";

import { ChangeEvent, FormEvent, useCallback, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { ArrowLeft, Pencil, RefreshCw, Send, X, Paperclip, Eye, Download, Trash2 } from "lucide-react";
import { api, downloadFile, previewFile } from "@/lib/api";

type Person={id:number;name:string};
type Progress={id:number;progress_date:string;progress_percent:number;notes:string;creator?:Person|null};
type Evidence={id:number;original_name:string;description:string|null;file_size:number;mime_type?:string|null;uploader?:Person|null};
type Program={id:number;institution_id:number;scope_type:string;scope_id:number|null;code:string;title:string;problem_statement:string;improvement_plan:string;source_type:string;source_id:number|null;source_label:string|null;standard_id:number|null;baseline:string|null;target:string|null;success_indicator:string|null;responsible_user_id:number|null;start_date:string|null;due_date:string|null;status:string;result_description:string|null;effectiveness_evaluation:string|null;target_achieved:boolean|null;institution?:{id:number;name:string};responsible?:Person|null;standard?:{id:number;code:string;title:string}|null;creator?:Person|null;evaluator?:Person|null;progress_updates:Progress[];evidences:Evidence[]};
type Me={user:{roles:Array<{name:string;permissions:Array<{name:string}>}>}};
type Source={id:number;type:string;code:string;title:string;institution_id:number|null};
type Standard={id:number;code:string;title:string};
type ScopeOption={id:number;institution_id?:number;faculty_id?:number;code:string;name:string};
type Options={institutions:{id:number;name:string}[];faculties:ScopeOption[];study_programs:ScopeOption[];units:ScopeOption[];users:Person[];standards:Standard[];findings:Source[];rtm_actions:Source[];self_evaluations:Source[]};
type EditForm={institution_id:string;scope_type:string;scope_id:string;code:string;title:string;problem_statement:string;improvement_plan:string;source_type:string;source_id:string;source_label:string;standard_id:string;responsible_user_id:string;baseline:string;target:string;success_indicator:string;start_date:string;due_date:string};
const labels:Record<string,string>={proposed:"Diusulkan",approved:"Disetujui",in_progress:"Dalam Pelaksanaan",completed:"Selesai",evaluated:"Dievaluasi",cancelled:"Dibatalkan"};
const sourceLabels:Record<string,string>={ami_finding:"Temuan AMI",rtm_action:"Keputusan RTM",self_evaluation:"Evaluasi Diri",institutional_initiative:"Inisiatif Institusi"};
const date=(v:string|null|undefined)=>v?new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",day:"numeric",month:"long",year:"numeric"}).format(new Date(v)):"—";
const emptyEdit:EditForm={institution_id:"",scope_type:"institution",scope_id:"",code:"",title:"",problem_statement:"",improvement_plan:"",source_type:"institutional_initiative",source_id:"",source_label:"",standard_id:"",responsible_user_id:"",baseline:"",target:"",success_indicator:"",start_date:"",due_date:""};

export default function QualityImprovementDetailPage(){
 const params=useParams<{id:string}>();const router=useRouter();
 const [program,setProgram]=useState<Program|null>(null);const [canManage,setCanManage]=useState(false);
 const [loading,setLoading]=useState(true);const [saving,setSaving]=useState(false);const [error,setError]=useState("");const [notice,setNotice]=useState("");
 const [form,setForm]=useState({progress_date:new Date().toLocaleDateString("en-CA"),progress_percent:"",notes:""});
 const [editing,setEditing]=useState(false);const [editForm,setEditForm]=useState<EditForm>(emptyEdit);const [options,setOptions]=useState<Options|null>(null);
 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{
   const [result,me]=await Promise.all([api<{data:Program}>(`/quality-improvements/${params.id}`),api<Me>("/me")]);
   setProgram(result.data);
   const permissions=me.user.roles.flatMap(r=>r.permissions.map(p=>p.name));
   setCanManage(me.user.roles.some(r=>r.name==="Super Admin")||permissions.includes("quality-improvement.manage"));
  }catch(e){const m=e instanceof Error?e.message:"Gagal memuat detail program.";setError(m);if(m.toLowerCase().includes("unauthenticated"))router.replace("/login");}
  finally{setLoading(false);}
 },[params.id,router]);
 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);
 const availableSources=useMemo(()=>options?[...options.findings,...options.rtm_actions,...options.self_evaluations].filter(s=>!editForm.institution_id||!s.institution_id||String(s.institution_id)===editForm.institution_id):[],[options,editForm.institution_id]);
 function beginEdit(){
  if(!program)return;
  setError("");setNotice("");
  setEditForm({institution_id:String(program.institution_id),scope_type:program.scope_type||"institution",scope_id:program.scope_id?String(program.scope_id):"",code:program.code,title:program.title,problem_statement:program.problem_statement,improvement_plan:program.improvement_plan,source_type:program.source_type,source_id:program.source_id?String(program.source_id):"",source_label:program.source_label||"",standard_id:program.standard_id?String(program.standard_id):"",responsible_user_id:program.responsible_user_id?String(program.responsible_user_id):"",baseline:program.baseline||"",target:program.target||"",success_indicator:program.success_indicator||"",start_date:program.start_date?.slice(0,10)||"",due_date:program.due_date?.slice(0,10)||""});
  setEditing(true);
  if(!options)void api<Options>("/quality-improvements/options").then(setOptions).catch(e=>setError(e instanceof Error?e.message:"Gagal memuat pilihan formulir."));
 }
 function selectSource(value:string){
  const source=availableSources.find(s=>s.type===editForm.source_type&&String(s.id)===value);
  setEditForm(v=>({...v,source_id:source?String(source.id):"",source_label:source?source.code+" · "+source.title:""}));
 }
 async function saveEdit(e:FormEvent<HTMLFormElement>){
  e.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   await api(`/quality-improvements/${params.id}`,{method:"PUT",body:JSON.stringify({...editForm,institution_id:Number(editForm.institution_id),scope_type:editForm.scope_type,scope_id:editForm.scope_type==="institution"?null:Number(editForm.scope_id),source_id:editForm.source_id?Number(editForm.source_id):null,standard_id:editForm.standard_id?Number(editForm.standard_id):null,responsible_user_id:editForm.responsible_user_id?Number(editForm.responsible_user_id):null})});
   setEditing(false);setNotice("Informasi program berhasil diperbarui.");await load();
  }catch(e){setError(e instanceof Error?e.message:"Program gagal diperbarui.");}
  finally{setSaving(false);}
 }

 async function uploadEvidence(event:ChangeEvent<HTMLInputElement>){
  const file=event.target.files?.[0];if(!file)return;
  const data=new FormData();data.append("file",file);data.append("description",file.name);
  setSaving(true);setError("");setNotice("");
  try{await api(`/quality-improvements/${params.id}/evidences`,{method:"POST",body:data});setNotice("Bukti pendukung berhasil diunggah.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Unggah bukti gagal.");}
  finally{setSaving(false);event.target.value="";}
 }
 async function deleteEvidence(evidence:Evidence){
  if(!window.confirm(`Hapus bukti "${evidence.original_name}"?`))return;
  setSaving(true);setError("");setNotice("");
  try{await api(`/quality-improvements/${params.id}/evidences/${evidence.id}`,{method:"DELETE"});setNotice("Bukti pendukung berhasil dihapus.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Bukti gagal dihapus.");}
  finally{setSaving(false);}
 }
 async function viewEvidence(evidence:Evidence){
  try{await previewFile(`/quality-improvements/${params.id}/evidences/${evidence.id}/download?inline=1`);}
  catch(e){setError(e instanceof Error?e.message:"Pratinjau dokumen gagal.");}
 }
 async function downloadEvidence(evidence:Evidence){
  try{await downloadFile(`/quality-improvements/${params.id}/evidences/${evidence.id}/download`,evidence.original_name);}
  catch(e){setError(e instanceof Error?e.message:"Unduhan bukti gagal.");}
 }
 async function addProgress(e:FormEvent<HTMLFormElement>){
  e.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   await api(`/quality-improvements/${params.id}/progress`,{method:"POST",body:JSON.stringify({...form,progress_percent:Number(form.progress_percent)})});
   setForm(v=>({...v,progress_percent:"",notes:""}));setNotice("Riwayat progres berhasil ditambahkan.");await load();
  }catch(err){setError(err instanceof Error?err.message:"Catatan progres gagal disimpan.");}
  finally{setSaving(false);}
 }
 if(loading)return <main className="p-8 text-sm text-slate-500">Memuat detail program...</main>;
 if(!program)return <main className="p-8"><p className="text-red-700">{error||"Program tidak ditemukan."}</p><Link href="/quality-improvements" className="text-blue-700 underline">Kembali</Link></main>;
 const canEdit=canManage&&["proposed","approved","in_progress"].includes(program.status);
 const field="mt-1 w-full rounded-lg border bg-white p-2.5 text-sm";
 return <main className="min-h-screen bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto max-w-5xl"><Link href="/quality-improvements" className="inline-flex items-center gap-2 text-sm text-blue-700"><ArrowLeft size={16}/> Kembali ke daftar program</Link><p className="mt-3 text-xs font-semibold text-blue-700">{program.code} · {sourceLabels[program.source_type]||program.source_type}</p><h1 className="mt-1 text-xl font-bold">{program.title}</h1><p className="mt-1 text-sm text-slate-500">{program.institution?.name||"Institusi"} · {labels[program.status]||program.status}</p></div></header>
  <div className="mx-auto max-w-5xl space-y-6 p-5 md:p-8">
   {error&&<div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">{notice}</div>}
   <section className="rounded-2xl border bg-white p-5 shadow-sm"><div className="flex items-center justify-between gap-3"><h2 className="font-semibold">Informasi Program</h2><div className="flex gap-2">{canEdit&&<button onClick={beginEdit} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white"><Pencil size={15}/> Edit Program</button>}<button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={16}/></button></div></div>
    {editing?<form onSubmit={saveEdit} className="mt-4 grid gap-4 md:grid-cols-2">
     <label className="text-sm font-medium">Institusi<select required value={editForm.institution_id} onChange={e=>setEditForm(v=>({...v,institution_id:e.target.value,source_id:"",source_label:""}))} className={field}><option value="">Pilih institusi</option>{options?.institutions.map(x=><option key={x.id} value={x.id}>{x.name}</option>)}</select></label>
     <label className="text-sm font-medium">Ruang lingkup<select value={editForm.scope_type} onChange={e=>setEditForm(v=>({...v,scope_type:e.target.value,scope_id:""}))} className={field}><option value="institution">Institusi</option><option value="faculty">Fakultas</option><option value="study_program">Program Studi</option><option value="unit">Unit Kerja</option></select></label>
     {editForm.scope_type!=="institution"&&<label className="text-sm font-medium">Pilih {editForm.scope_type==="faculty"?"fakultas":editForm.scope_type==="study_program"?"program studi":"unit kerja"}<select required value={editForm.scope_id} onChange={e=>setEditForm(v=>({...v,scope_id:e.target.value}))} className={field}><option value="">Pilih ruang lingkup</option>{(editForm.scope_type==="faculty"?options?.faculties.filter(x=>String(x.institution_id)===editForm.institution_id):editForm.scope_type==="study_program"?options?.study_programs.filter(x=>options?.faculties.some(f=>f.id===x.faculty_id&&String(f.institution_id)===editForm.institution_id)):options?.units.filter(x=>String(x.institution_id)===editForm.institution_id))?.map(x=><option key={x.id} value={x.id}>{x.code} · {x.name}</option>)}</select></label>}
     <label className="text-sm font-medium">Kode program<input required maxLength={50} value={editForm.code} onChange={e=>setEditForm(v=>({...v,code:e.target.value.toUpperCase()}))} className={field}/></label>
     <label className="text-sm font-medium md:col-span-2">Nama program<input required maxLength={200} value={editForm.title} onChange={e=>setEditForm(v=>({...v,title:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium">Sumber peningkatan<select value={editForm.source_type} onChange={e=>setEditForm(v=>({...v,source_type:e.target.value,source_id:"",source_label:""}))} className={field}><option value="institutional_initiative">Inisiatif Institusi</option><option value="self_evaluation">Evaluasi Diri</option><option value="ami_finding">Temuan AMI</option><option value="rtm_action">Keputusan RTM</option></select></label>
     <label className="text-sm font-medium">Referensi sumber{editForm.source_type==="institutional_initiative"?<input value={editForm.source_label} onChange={e=>setEditForm(v=>({...v,source_label:e.target.value}))} placeholder="Referensi atau dasar inisiatif" className={field}/>:<select required value={editForm.source_id} onChange={e=>selectSource(e.target.value)} className={field}><option value="">Pilih sumber</option>{availableSources.filter(s=>s.type===editForm.source_type).map(s=><option key={s.type+":"+s.id} value={s.id}>{s.code} · {s.title}</option>)}</select>}</label>
     <label className="text-sm font-medium md:col-span-2">Permasalahan atau peluang peningkatan<textarea required rows={3} value={editForm.problem_statement} onChange={e=>setEditForm(v=>({...v,problem_statement:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium md:col-span-2">Rencana peningkatan<textarea required rows={3} value={editForm.improvement_plan} onChange={e=>setEditForm(v=>({...v,improvement_plan:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium">Standar terkait<select value={editForm.standard_id} onChange={e=>setEditForm(v=>({...v,standard_id:e.target.value}))} className={field}><option value="">Tidak ditentukan</option>{options?.standards.map(s=><option key={s.id} value={s.id}>{s.code} · {s.title}</option>)}</select></label>
     <label className="text-sm font-medium">Penanggung jawab<select value={editForm.responsible_user_id} onChange={e=>setEditForm(v=>({...v,responsible_user_id:e.target.value}))} className={field}><option value="">Belum ditentukan</option>{options?.users.map(u=><option key={u.id} value={u.id}>{u.name}</option>)}</select></label>
     <label className="text-sm font-medium">Kondisi awal / baseline<input value={editForm.baseline} onChange={e=>setEditForm(v=>({...v,baseline:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium">Target peningkatan<input value={editForm.target} onChange={e=>setEditForm(v=>({...v,target:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium md:col-span-2">Indikator keberhasilan<input value={editForm.success_indicator} onChange={e=>setEditForm(v=>({...v,success_indicator:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium">Tanggal mulai<input type="date" value={editForm.start_date} onChange={e=>setEditForm(v=>({...v,start_date:e.target.value}))} className={field}/></label>
     <label className="text-sm font-medium">Target selesai<input type="date" value={editForm.due_date} onChange={e=>setEditForm(v=>({...v,due_date:e.target.value}))} className={field}/></label>
     <div className="flex justify-end gap-2 md:col-span-2"><button type="button" onClick={()=>setEditing(false)} className="inline-flex items-center gap-2 rounded-lg border px-4 py-2 text-sm"><X size={15}/> Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving?"Menyimpan...":"Simpan Perubahan"}</button></div>
    </form>:<dl className="mt-4 grid gap-4 sm:grid-cols-2"><div><dt className="text-xs text-slate-500">Ruang lingkup</dt><dd className="mt-1 text-sm">{program.scope_type==="institution"?"Institusi":program.scope_type==="faculty"?"Fakultas":program.scope_type==="study_program"?"Program Studi":"Unit Kerja"}{program.scope_id?` · ID ${program.scope_id}`:""}</dd></div><div><dt className="text-xs text-slate-500">Sumber peningkatan</dt><dd className="mt-1 text-sm font-medium">{sourceLabels[program.source_type]||program.source_type}</dd></div><div><dt className="text-xs text-slate-500">Referensi sumber</dt><dd className="mt-1 text-sm">{program.source_label||"—"}</dd></div><div><dt className="text-xs text-slate-500">Penanggung jawab</dt><dd className="mt-1 text-sm">{program.responsible?.name||"Belum ditentukan"}</dd></div><div><dt className="text-xs text-slate-500">Standar terkait</dt><dd className="mt-1 text-sm">{program.standard?program.standard.code+" · "+program.standard.title:"—"}</dd></div><div><dt className="text-xs text-slate-500">Tanggal mulai</dt><dd className="mt-1 text-sm">{date(program.start_date)}</dd></div><div><dt className="text-xs text-slate-500">Target selesai</dt><dd className="mt-1 text-sm">{date(program.due_date)}</dd></div><div><dt className="text-xs text-slate-500">Baseline</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.baseline||"—"}</dd></div><div><dt className="text-xs text-slate-500">Target peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.target||"—"}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Indikator keberhasilan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.success_indicator||"—"}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Permasalahan atau peluang peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.problem_statement}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Rencana peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.improvement_plan}</dd></div></dl>}
   </section>
   <section className="rounded-2xl border bg-white p-5 shadow-sm"><div><h2 className="font-semibold">Riwayat Progres Pelaksanaan</h2><p className="mt-1 text-xs text-slate-500">{program.progress_updates?.length||0} catatan perkembangan</p></div>
    {canManage&&program.status==="in_progress"&&<form onSubmit={addProgress} className="mt-4 grid gap-3 rounded-xl border bg-slate-50 p-4 sm:grid-cols-2"><h3 className="text-sm font-semibold sm:col-span-2">Tambah Catatan Progres</h3><label className="text-sm font-medium">Tanggal progres<input required type="date" value={form.progress_date} onChange={e=>setForm(v=>({...v,progress_date:e.target.value}))} className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><label className="text-sm font-medium">Capaian progres (%)<input required type="number" min="0" max="100" value={form.progress_percent} onChange={e=>setForm(v=>({...v,progress_percent:e.target.value}))} placeholder="Contoh: 40" className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><label className="text-sm font-medium sm:col-span-2">Uraian perkembangan<textarea required minLength={5} rows={3} value={form.notes} onChange={e=>setForm(v=>({...v,notes:e.target.value}))} placeholder="Jelaskan kegiatan yang telah dilakukan, hasil sementara, dan kendala jika ada." className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><div className="flex justify-end sm:col-span-2"><button disabled={saving} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><Send size={15}/>{saving?"Menyimpan...":"Simpan Catatan Progres"}</button></div></form>}
    {program.progress_updates?.length?<div className="mt-5 space-y-3">{program.progress_updates.map(p=><article key={p.id} className="rounded-xl border p-4"><div className="flex flex-wrap items-center justify-between gap-2"><p className="text-sm font-semibold">{date(p.progress_date)}</p><span className="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{p.progress_percent}%</span></div><div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-blue-600" style={{width:`${p.progress_percent}%`}}/></div><p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{p.notes}</p><p className="mt-2 text-xs text-slate-500">Dicatat oleh {p.creator?.name||"Pengguna SIMUTU"}</p></article>)}</div>:<p className="mt-4 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada catatan progres pelaksanaan.</p>}
   </section>

   <section className="rounded-2xl border bg-white p-5 shadow-sm">
    <div className="flex flex-wrap items-center justify-between gap-3"><div><h2 className="font-semibold">Bukti Dukung Program</h2><p className="mt-1 text-xs text-slate-500">{program.evidences?.length||0} dokumen tersimpan di penyimpanan bukti SIMUTU</p></div>
     {canManage&&["proposed","approved","in_progress","completed"].includes(program.status)&&<label className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800"><Paperclip size={15}/> Unggah Bukti<input type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" className="hidden" disabled={saving} onChange={event=>void uploadEvidence(event)}/></label>}
    </div>
    {program.evidences?.length?<div className="mt-4 space-y-2">{program.evidences.map(evidence=><article key={evidence.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3"><div className="min-w-0"><p className="break-all text-sm font-medium text-slate-800">{evidence.original_name}</p><p className="mt-1 text-xs text-slate-500">{evidence.description||"Tanpa keterangan"} · {evidence.uploader?.name||"Pengguna SIMUTU"} · {Math.max(1,Math.round(evidence.file_size/1024))} KB</p></div><div className="flex shrink-0 gap-2">{/\.(pdf|jpe?g|png|gif|webp)$/i.test(evidence.original_name)&&<button type="button" onClick={()=>void viewEvidence(evidence)} className="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs text-blue-700"><Eye size={13}/> Lihat</button>}<button type="button" onClick={()=>void downloadEvidence(evidence)} className="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs text-green-700"><Download size={13}/> Unduh</button>{canManage&&["proposed","approved","in_progress","completed"].includes(program.status)&&<button type="button" onClick={()=>void deleteEvidence(evidence)} disabled={saving} title="Hapus bukti" className="rounded-lg border border-red-200 p-1.5 text-red-700 disabled:opacity-50"><Trash2 size={13}/></button>}</div></article>)}</div>:<p className="mt-4 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada bukti dukung yang diunggah.</p>}
    <p className="mt-3 text-xs text-slate-500">Format: PDF, Word, Excel, JPG, PNG. Maksimal 10 MB per file. Dokumen hanya dapat diakses melalui akun SIMUTU yang memiliki izin.</p>
   </section>
   {(program.result_description||program.effectiveness_evaluation)&&<section className="rounded-2xl border bg-white p-5 shadow-sm"><h2 className="font-semibold">Hasil dan Evaluasi</h2>{program.result_description&&<div className="mt-3"><p className="text-xs text-slate-500">Hasil pelaksanaan</p><p className="mt-1 whitespace-pre-wrap text-sm">{program.result_description}</p></div>}{program.effectiveness_evaluation&&<div className="mt-4"><p className="text-xs text-slate-500">Evaluasi efektivitas</p><p className="mt-1 whitespace-pre-wrap text-sm">{program.effectiveness_evaluation}</p><p className="mt-2 text-sm font-medium">Target {program.target_achieved?"tercapai":"belum tercapai"}</p>{program.evaluator&&<p className="mt-1 text-xs text-slate-500">Dievaluasi oleh {program.evaluator.name}</p>}</div>}</section>}
  </div>
 </main>;
}
