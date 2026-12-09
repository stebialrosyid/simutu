"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, FileBarChart, Plus, RefreshCw, TrendingUp } from "lucide-react";
import { api } from "@/lib/api";

type Institution={id:number;name:string};
type User={id:number;name:string};
type Source={id:number;type:string;code:string;title:string;institution_id:number|null};
type Standard={id:number;code:string;title:string};
type Program={id:number;institution_id:number;scope_type:string;scope_id:number|null;code:string;title:string;problem_statement:string;improvement_plan:string;source_type:string;source_id:number|null;source_label:string|null;baseline:string|null;target:string|null;success_indicator:string|null;responsible_user_id:number|null;start_date:string|null;due_date:string|null;status:string;progress_notes:string|null;result_description:string|null;effectiveness_evaluation:string|null;target_achieved:boolean|null;institution?:Institution;responsible?:User;standard?:Standard};
type ScopeOption={id:number;institution_id?:number;faculty_id?:number;code:string;name:string};\ntype Options={institutions:Institution[];faculties:ScopeOption[];study_programs:ScopeOption[];units:ScopeOption[];users:User[];standards:Standard[];findings:Source[];rtm_actions:Source[];self_evaluations:Source[]};
type Page<T>={data:T[]};
const labels:Record<string,string>={proposed:"Diusulkan",approved:"Disetujui",in_progress:"Dalam Pelaksanaan",completed:"Selesai",evaluated:"Dievaluasi",cancelled:"Dibatalkan"};
const sourceLabels:Record<string,string>={ami_finding:"Temuan AMI",rtm_action:"Keputusan RTM",self_evaluation:"Evaluasi Diri",institutional_initiative:"Inisiatif Institusi"};
const initial={institution_id:"",scope_type:"institution",scope_id:"",code:"",title:"",problem_statement:"",improvement_plan:"",source_type:"institutional_initiative",source_id:"",source_label:"",standard_id:"",baseline:"",target:"",success_indicator:"",responsible_user_id:"",start_date:"",due_date:""};
export default function QualityImprovementsPage(){
 const router=useRouter();
 const [items,setItems]=useState<Program[]>([]);
 const [options,setOptions]=useState<Options|null>(null);
 const [form,setForm]=useState(initial);
 const [showForm,setShowForm]=useState(false);
 const [status,setStatus]=useState("");
 const [loading,setLoading]=useState(true);
 const [saving,setSaving]=useState(false);
 const [error,setError]=useState("");
 const [notice,setNotice]=useState("");
 const [evaluationId,setEvaluationId]=useState<number|null>(null);
 const [evaluation,setEvaluation]=useState({effectiveness_evaluation:"",target_achieved:"true"});
 const [completionId,setCompletionId]=useState<number|null>(null);
 const [resultDescription,setResultDescription]=useState("");

 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{
   const [list,opts]=await Promise.all([api<Page<Program>>("/quality-improvements?per_page=100"+(status?"&status="+status:"")),api<Options>("/quality-improvements/options")]);
   setItems(list.data);setOptions(opts);
   if(!form.institution_id&&opts.institutions.length)setForm(v=>({...v,institution_id:String(opts.institutions[0].id)}));
  }catch(e){const m=e instanceof Error?e.message:"Gagal memuat program peningkatan mutu.";setError(m);if(m.toLowerCase().includes("unauthenticated"))router.replace("/login");}
  finally{setLoading(false);}
 },[status,form.institution_id,router]);
 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);

 const availableSources=options?[
  ...options.findings,...options.rtm_actions,...options.self_evaluations
 ].filter(s=>!form.institution_id||!s.institution_id||String(s.institution_id)===form.institution_id):[];
 function sourceValue(s:Source){return s.type+":"+s.id;}
 function selectSource(value:string){
  const source=availableSources.find(s=>s.type===form.source_type&&String(s.id)===value);
  setForm(v=>({...v,source_id:source?String(source.id):"",source_label:source?source.code+" · "+source.title:""}));
 }
 async function create(event:FormEvent<HTMLFormElement>){
  event.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   await api("/quality-improvements",{method:"POST",body:JSON.stringify({...form,institution_id:Number(form.institution_id),source_id:form.source_id?Number(form.source_id):null,scope_type:form.scope_type,scope_id:form.scope_type==="institution"?null:Number(form.scope_id),standard_id:form.standard_id?Number(form.standard_id):null,responsible_user_id:form.responsible_user_id?Number(form.responsible_user_id):null})});
   setForm(v=>({...initial,institution_id:v.institution_id}));setShowForm(false);setNotice("Program peningkatan mutu berhasil dibuat.");await load();
  }catch(e){setError(e instanceof Error?e.message:"Program gagal disimpan.");}
  finally{setSaving(false);}
 }
 async function changeStatus(item:Program,next:string,extra:Record<string,unknown>={}){
  setSaving(true);setError("");setNotice("");
  try{await api(`/quality-improvements/${item.id}/status`,{method:"PATCH",body:JSON.stringify({status:next,...extra})});setNotice("Status program berhasil diperbarui.");setCompletionId(null);setResultDescription("");await load();}
  catch(e){setError(e instanceof Error?e.message:"Status gagal diperbarui.");}
  finally{setSaving(false);}
 }
 async function evaluate(event:FormEvent<HTMLFormElement>){
  event.preventDefault();if(!evaluationId)return;const item=items.find(i=>i.id===evaluationId);if(!item)return;
  setSaving(true);setError("");
  try{await api(`/quality-improvements/${evaluationId}/evaluate`,{method:"POST",body:JSON.stringify({effectiveness_evaluation:evaluation.effectiveness_evaluation,target_achieved:evaluation.target_achieved==="true"})});setEvaluationId(null);setEvaluation({effectiveness_evaluation:"",target_achieved:"true"});setNotice("Evaluasi efektivitas berhasil disimpan.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Evaluasi gagal disimpan.");}
  finally{setSaving(false);}
 }

 return <main className="min-h-full bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto flex max-w-6xl items-center justify-between gap-3"><div className="flex items-center gap-3"><Link href="/" className="rounded-lg border p-2 text-slate-600"><ArrowLeft size={18}/></Link><div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Peningkatan Mutu</h1></div></div><div className="flex flex-wrap gap-2"><Link href="/quality-improvements/report" className="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2.5 text-sm font-semibold text-blue-700"><FileBarChart size={17}/> Laporan & Rekap</Link><button onClick={()=>setShowForm(v=>!v)} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white"><Plus size={17}/> Program Baru</button></div></div></header>
  <div className="mx-auto max-w-6xl p-5 md:p-8">
   <p className="mb-6 text-sm text-slate-600">Kelola program peningkatan berdasarkan hasil Evaluasi Diri, temuan AMI, keputusan RTM, atau inisiatif institusi. Pantau pelaksanaan dan evaluasi efektivitasnya.</p>
   {error&&<div role="alert" className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{notice}</div>}
   {showForm&&options&&<form onSubmit={create} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
    <div className="mb-4 flex items-center gap-2"><TrendingUp className="text-blue-700"/><h2 className="font-semibold">Formulir Program Peningkatan Mutu</h2></div>
    <div className="grid gap-4 md:grid-cols-2">
     <label className="text-sm font-medium">Institusi<select required value={form.institution_id} onChange={e=>setForm(v=>({...v,institution_id:e.target.value,source_id:"",source_label:""}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih institusi</option>{options.institutions.map(x=><option key={x.id} value={x.id}>{x.name}</option>)}</select></label>
     <label className="text-sm font-medium">Ruang lingkup<select value={form.scope_type} onChange={e=>setForm(v=>({...v,scope_type:e.target.value,scope_id:""}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="institution">Institusi</option><option value="faculty">Fakultas</option><option value="study_program">Program Studi</option><option value="unit">Unit Kerja</option></select></label>
     {form.scope_type!=="institution"&&<label className="text-sm font-medium">Pilih {form.scope_type==="faculty"?"fakultas":form.scope_type==="study_program"?"program studi":"unit kerja"}<select required value={form.scope_id} onChange={e=>setForm(v=>({...v,scope_id:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih ruang lingkup</option>{(form.scope_type==="faculty"?options.faculties.filter(x=>String(x.institution_id)===form.institution_id):form.scope_type==="study_program"?options.study_programs.filter(x=>options.faculties.some(f=>f.id===x.faculty_id&&String(f.institution_id)===form.institution_id)):options.units.filter(x=>String(x.institution_id)===form.institution_id)).map(x=><option key={x.id} value={x.id}>{x.code} · {x.name}</option>)}</select></label>}
     <label className="text-sm font-medium">Kode program<input required maxLength={50} value={form.code} onChange={e=>setForm(v=>({...v,code:e.target.value.toUpperCase()}))} placeholder="PM-2026-001" className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium md:col-span-2">Nama program<input required maxLength={200} value={form.title} onChange={e=>setForm(v=>({...v,title:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Sumber peningkatan<select value={form.source_type==="institutional_initiative"?"institutional_initiative":form.source_type} onChange={e=>setForm(v=>({...v,source_type:e.target.value,source_id:"",source_label:""}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="institutional_initiative">Inisiatif Institusi</option><option value="self_evaluation">Evaluasi Diri</option><option value="ami_finding">Temuan AMI</option><option value="rtm_action">Keputusan RTM</option></select></label>
     <label className="text-sm font-medium">Referensi sumber{form.source_type==="institutional_initiative"?<input value={form.source_label} onChange={e=>setForm(v=>({...v,source_label:e.target.value}))} placeholder="Contoh: Rencana strategis institusi" className="mt-1 w-full rounded-lg border p-2.5"/>:<select required value={form.source_id} onChange={e=>selectSource(e.target.value)} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih sumber</option>{availableSources.filter(s=>s.type===form.source_type).map(s=><option key={sourceValue(s)} value={String(s.id)}>{s.code} · {s.title}</option>)}</select>}</label>
     <label className="text-sm font-medium md:col-span-2">Permasalahan atau peluang peningkatan<textarea required rows={3} value={form.problem_statement} onChange={e=>setForm(v=>({...v,problem_statement:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium md:col-span-2">Rencana peningkatan<textarea required rows={3} value={form.improvement_plan} onChange={e=>setForm(v=>({...v,improvement_plan:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Standar terkait<select value={form.standard_id} onChange={e=>setForm(v=>({...v,standard_id:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Tidak ditentukan</option>{options.standards.map(s=><option key={s.id} value={s.id}>{s.code} · {s.title}</option>)}</select></label>
     <label className="text-sm font-medium">Penanggung jawab<select value={form.responsible_user_id} onChange={e=>setForm(v=>({...v,responsible_user_id:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Belum ditentukan</option>{options.users.map(u=><option key={u.id} value={u.id}>{u.name}</option>)}</select></label>
     <label className="text-sm font-medium">Kondisi awal / baseline<input value={form.baseline} onChange={e=>setForm(v=>({...v,baseline:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Target peningkatan<input value={form.target} onChange={e=>setForm(v=>({...v,target:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium md:col-span-2">Indikator keberhasilan<input value={form.success_indicator} onChange={e=>setForm(v=>({...v,success_indicator:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Tanggal mulai<input type="date" value={form.start_date} onChange={e=>setForm(v=>({...v,start_date:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Target selesai<input type="date" value={form.due_date} onChange={e=>setForm(v=>({...v,due_date:e.target.value}))} className="mt-1 w-full rounded-lg border p-2.5"/></label>
    </div>
    <div className="mt-4 flex justify-end gap-2"><button type="button" onClick={()=>setShowForm(false)} className="rounded-lg border px-4 py-2 text-sm">Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving?"Menyimpan...":"Simpan Program"}</button></div>
   </form>}
   <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
    <div className="flex flex-wrap items-center justify-between gap-3 border-b p-5"><div><h2 className="font-semibold">Daftar Program Peningkatan</h2><p className="mt-1 text-xs text-slate-500">{items.length} program ditampilkan</p></div><div className="flex gap-2"><select value={status} onChange={e=>setStatus(e.target.value)} className="rounded-lg border px-3 py-2 text-sm"><option value="">Semua status</option>{Object.entries(labels).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select><button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={17}/></button></div></div>
    {loading?<p className="p-8 text-center text-sm text-slate-500">Memuat program...</p>:items.length?<div className="divide-y">{items.map(item=><article key={item.id} className="p-5">
     <div className="flex flex-wrap items-center justify-between gap-2"><p className="text-xs font-semibold text-blue-700">{item.code} · {sourceLabels[item.source_type]||item.source_type}</p><span className="rounded-full bg-slate-100 px-3 py-1 text-xs">{labels[item.status]||item.status}</span></div>
     <h3 className="mt-2 font-semibold"><Link href={`/quality-improvements/${item.id}`} className="hover:text-blue-700">{item.title}</Link></h3><p className="mt-1 text-sm text-slate-600">{item.problem_statement}</p>
     <div className="mt-3 grid gap-2 text-xs text-slate-500 sm:grid-cols-2"><span>Institusi: {item.institution?.name||"—"}</span><span>Ruang lingkup: {item.scope_type==="institution"?"Institusi":item.scope_type==="faculty"?"Fakultas":item.scope_type==="study_program"?"Program Studi":"Unit Kerja"} · ID {item.scope_id||"—"}</span><span>Penanggung jawab: {item.responsible?.name||"Belum ditentukan"}</span><span>Target: {item.target||"Belum ditentukan"}</span><span>Tenggat: {item.due_date||"Belum ditentukan"}</span>{item.source_label&&<span className="sm:col-span-2">Sumber: {item.source_label}</span>}</div>
     {item.status==="completed"&&<div className="mt-3 rounded-lg bg-slate-50 p-3 text-sm"><b>Hasil:</b> {item.result_description}</div>}
     {item.status==="evaluated"&&<div className="mt-3 rounded-lg bg-slate-50 p-3 text-sm"><b>Evaluasi efektivitas:</b> {item.effectiveness_evaluation}<p className="mt-1">Target {item.target_achieved?"tercapai":"belum tercapai"}.</p></div>}
     <div className="mt-4 flex flex-wrap gap-2">
      {item.status==="proposed"&&<button disabled={saving} onClick={()=>void changeStatus(item,"approved")} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white">Setujui Program</button>}
      {item.status==="approved"&&<button disabled={saving} onClick={()=>void changeStatus(item,"in_progress")} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white">Mulai Pelaksanaan</button>}
      {item.status==="in_progress"&&<button disabled={saving} onClick={()=>setCompletionId(item.id)} className="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white">Tandai Selesai</button>}
      {item.status==="completed"&&<button disabled={saving} onClick={()=>setEvaluationId(item.id)} className="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Evaluasi Efektivitas</button>}
     </div>
     {completionId===item.id&&<form onSubmit={e=>{e.preventDefault();void changeStatus(item,"completed",{result_description:resultDescription});}} className="mt-3 rounded-lg border p-3"><label className="text-sm font-medium">Hasil pelaksanaan<textarea required rows={3} value={resultDescription} onChange={e=>setResultDescription(e.target.value)} className="mt-1 w-full rounded-lg border p-2"/></label><div className="mt-2 flex justify-end gap-2"><button type="button" onClick={()=>setCompletionId(null)} className="rounded-lg border px-3 py-1.5 text-xs">Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-3 py-1.5 text-xs text-white">Simpan Hasil</button></div></form>}
     {evaluationId===item.id&&<form onSubmit={evaluate} className="mt-3 rounded-lg border p-3"><label className="text-sm font-medium">Evaluasi efektivitas<textarea required rows={3} value={evaluation.effectiveness_evaluation} onChange={e=>setEvaluation(v=>({...v,effectiveness_evaluation:e.target.value}))} className="mt-1 w-full rounded-lg border p-2"/></label><label className="mt-3 block text-sm font-medium">Apakah target tercapai?<select value={evaluation.target_achieved} onChange={e=>setEvaluation(v=>({...v,target_achieved:e.target.value}))} className="mt-1 w-full rounded-lg border p-2"><option value="true">Ya, tercapai</option><option value="false">Belum tercapai</option></select></label><div className="mt-2 flex justify-end gap-2"><button type="button" onClick={()=>setEvaluationId(null)} className="rounded-lg border px-3 py-1.5 text-xs">Batal</button><button disabled={saving} className="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs text-white">Simpan Evaluasi</button></div></form>}
    </article>)}</div>:<div className="p-10 text-center text-sm text-slate-500">Belum ada program peningkatan mutu.</div>}
   </section>
  </div>
 </main>;
}
