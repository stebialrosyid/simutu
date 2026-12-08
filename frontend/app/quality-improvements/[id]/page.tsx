"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { ArrowLeft, RefreshCw, Send } from "lucide-react";
import { api } from "@/lib/api";

type Person={id:number;name:string};
type Progress={id:number;progress_date:string;progress_percent:number;notes:string;creator?:Person|null};
type Program={id:number;institution_id:number;code:string;title:string;problem_statement:string;improvement_plan:string;source_type:string;source_label:string|null;baseline:string|null;target:string|null;success_indicator:string|null;start_date:string|null;due_date:string|null;status:string;result_description:string|null;effectiveness_evaluation:string|null;target_achieved:boolean|null;institution?:{id:number;name:string};responsible?:Person|null;standard?:{id:number;code:string;title:string}|null;creator?:Person|null;evaluator?:Person|null;progress_updates:Progress[]};
type Me={user:{roles:Array<{name:string;permissions:Array<{name:string}>}>}};
const labels:Record<string,string>={proposed:"Diusulkan",approved:"Disetujui",in_progress:"Dalam Pelaksanaan",completed:"Selesai",evaluated:"Dievaluasi",cancelled:"Dibatalkan"};
const sourceLabels:Record<string,string>={ami_finding:"Temuan AMI",rtm_action:"Keputusan RTM",self_evaluation:"Evaluasi Diri",institutional_initiative:"Inisiatif Institusi"};
const date=(v:string|null|undefined)=>v?new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",day:"numeric",month:"long",year:"numeric"}).format(new Date(v)):"—";

export default function QualityImprovementDetailPage(){
 const params=useParams<{id:string}>();const router=useRouter();
 const [program,setProgram]=useState<Program|null>(null);const [canManage,setCanManage]=useState(false);
 const [loading,setLoading]=useState(true);const [saving,setSaving]=useState(false);const [error,setError]=useState("");const [notice,setNotice]=useState("");
 const [form,setForm]=useState({progress_date:new Date().toLocaleDateString("en-CA"),progress_percent:"",notes:""});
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
 return <main className="min-h-screen bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto max-w-5xl"><Link href="/quality-improvements" className="inline-flex items-center gap-2 text-sm text-blue-700"><ArrowLeft size={16}/> Kembali ke daftar program</Link><p className="mt-3 text-xs font-semibold text-blue-700">{program.code} · {sourceLabels[program.source_type]||program.source_type}</p><h1 className="mt-1 text-xl font-bold">{program.title}</h1><p className="mt-1 text-sm text-slate-500">{program.institution?.name||"Institusi"} · {labels[program.status]||program.status}</p></div></header>
  <div className="mx-auto max-w-5xl space-y-6 p-5 md:p-8">
   {error&&<div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">{notice}</div>}
   <section className="rounded-2xl border bg-white p-5 shadow-sm"><div className="flex items-center justify-between gap-3"><h2 className="font-semibold">Informasi Program</h2><button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={16}/></button></div>
    <dl className="mt-4 grid gap-4 sm:grid-cols-2"><div><dt className="text-xs text-slate-500">Sumber peningkatan</dt><dd className="mt-1 text-sm font-medium">{sourceLabels[program.source_type]||program.source_type}</dd></div><div><dt className="text-xs text-slate-500">Referensi sumber</dt><dd className="mt-1 text-sm">{program.source_label||"—"}</dd></div><div><dt className="text-xs text-slate-500">Penanggung jawab</dt><dd className="mt-1 text-sm">{program.responsible?.name||"Belum ditentukan"}</dd></div><div><dt className="text-xs text-slate-500">Standar terkait</dt><dd className="mt-1 text-sm">{program.standard?program.standard.code+" · "+program.standard.title:"—"}</dd></div><div><dt className="text-xs text-slate-500">Tanggal mulai</dt><dd className="mt-1 text-sm">{date(program.start_date)}</dd></div><div><dt className="text-xs text-slate-500">Target selesai</dt><dd className="mt-1 text-sm">{date(program.due_date)}</dd></div><div><dt className="text-xs text-slate-500">Baseline</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.baseline||"—"}</dd></div><div><dt className="text-xs text-slate-500">Target peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.target||"—"}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Indikator keberhasilan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.success_indicator||"—"}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Permasalahan atau peluang peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.problem_statement}</dd></div><div className="sm:col-span-2"><dt className="text-xs text-slate-500">Rencana peningkatan</dt><dd className="mt-1 whitespace-pre-wrap text-sm">{program.improvement_plan}</dd></div></dl>
   </section>
   <section className="rounded-2xl border bg-white p-5 shadow-sm"><div><h2 className="font-semibold">Riwayat Progres Pelaksanaan</h2><p className="mt-1 text-xs text-slate-500">{program.progress_updates?.length||0} catatan perkembangan</p></div>
    {canManage&&program.status==="in_progress"&&<form onSubmit={addProgress} className="mt-4 grid gap-3 rounded-xl border bg-slate-50 p-4 sm:grid-cols-2"><h3 className="text-sm font-semibold sm:col-span-2">Tambah Catatan Progres</h3><label className="text-sm font-medium">Tanggal progres<input required type="date" value={form.progress_date} onChange={e=>setForm(v=>({...v,progress_date:e.target.value}))} className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><label className="text-sm font-medium">Capaian progres (%)<input required type="number" min="0" max="100" value={form.progress_percent} onChange={e=>setForm(v=>({...v,progress_percent:e.target.value}))} placeholder="Contoh: 40" className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><label className="text-sm font-medium sm:col-span-2">Uraian perkembangan<textarea required minLength={5} rows={3} value={form.notes} onChange={e=>setForm(v=>({...v,notes:e.target.value}))} placeholder="Jelaskan kegiatan yang telah dilakukan, hasil sementara, dan kendala jika ada." className="mt-1 w-full rounded-lg border bg-white p-2.5"/></label><div className="flex justify-end sm:col-span-2"><button disabled={saving} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><Send size={15}/>{saving?"Menyimpan...":"Simpan Catatan Progres"}</button></div></form>}
    {program.progress_updates?.length?<div className="mt-5 space-y-3">{program.progress_updates.map(p=><article key={p.id} className="rounded-xl border p-4"><div className="flex flex-wrap items-center justify-between gap-2"><p className="text-sm font-semibold">{date(p.progress_date)}</p><span className="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{p.progress_percent}%</span></div><div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-blue-600" style={{width:`${p.progress_percent}%`}}/></div><p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{p.notes}</p><p className="mt-2 text-xs text-slate-500">Dicatat oleh {p.creator?.name||"Pengguna SIMUTU"}</p></article>)}</div>:<p className="mt-4 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada catatan progres pelaksanaan.</p>}
   </section>
   {(program.result_description||program.effectiveness_evaluation)&&<section className="rounded-2xl border bg-white p-5 shadow-sm"><h2 className="font-semibold">Hasil dan Evaluasi</h2>{program.result_description&&<div className="mt-3"><p className="text-xs text-slate-500">Hasil pelaksanaan</p><p className="mt-1 whitespace-pre-wrap text-sm">{program.result_description}</p></div>}{program.effectiveness_evaluation&&<div className="mt-4"><p className="text-xs text-slate-500">Evaluasi efektivitas</p><p className="mt-1 whitespace-pre-wrap text-sm">{program.effectiveness_evaluation}</p><p className="mt-2 text-sm font-medium">Target {program.target_achieved?"tercapai":"belum tercapai"}</p>{program.evaluator&&<p className="mt-1 text-xs text-slate-500">Dievaluasi oleh {program.evaluator.name}</p>}</div>}</section>}
  </div>
 </main>;
}
