"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { ArrowLeft, RefreshCw, Send } from "lucide-react";
import { api } from "@/lib/api";

type Person={id:number;name:string};
type Program={
 id:number;code:string;title:string;problem_statement:string;improvement_plan:string;
 source_type:string;source_id:number|null;source_label:string|null;baseline:string|null;
 target:string|null;success_indicator:string|null;start_date:string|null;due_date:string|null;
 status:string;result_description:string|null;effectiveness_evaluation:string|null;
 target_achieved:boolean|null;institution?:{id:number;name:string};responsible?:Person;
 standard?:{id:number;code:string;title:string};creator?:Person;evaluator?:Person;
 progress_entries?:Progress[];
 progressEntries?:Progress[];
};
type Progress={id:number;note:string;created_at:string;user?:Person};
const statusLabels:Record<string,string>={proposed:"Diusulkan",approved:"Disetujui",in_progress:"Dalam Pelaksanaan",completed:"Selesai",evaluated:"Dievaluasi",cancelled:"Dibatalkan"};
const sourceLabels:Record<string,string>={ami_finding:"Temuan AMI",rtm_action:"Keputusan RTM",self_evaluation:"Evaluasi Diri",institutional_initiative:"Inisiatif Institusi"};
function dateLabel(value:string|null|undefined){if(!value)return "—";return new Date(value+"T00:00:00").toLocaleDateString("id-ID",{day:"2-digit",month:"long",year:"numeric"});}
function dateTimeLabel(value:string){return new Date(value).toLocaleString("id-ID",{dateStyle:"medium",timeStyle:"short"});}

export default function QualityImprovementDetailPage(){
 const params=useParams<{id:string}>();
 const router=useRouter();
 const [program,setProgram]=useState<Program|null>(null);
 const [note,setNote]=useState("");
 const [loading,setLoading]=useState(true);
 const [saving,setSaving]=useState(false);
 const [error,setError]=useState("");
 const [notice,setNotice]=useState("");

 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{const result=await api<{data:Program}>(`/quality-improvements/${params.id}`);setProgram(result.data);}
  catch(e){const message=e instanceof Error?e.message:"Gagal memuat detail program.";setError(message);if(message.toLowerCase().includes("unauthenticated"))router.replace("/login");}
  finally{setLoading(false);}
 },[params.id,router]);

 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);

 async function addProgress(event:FormEvent<HTMLFormElement>){
  event.preventDefault();setSaving(true);setError("");setNotice("");
  try{await api(`/quality-improvements/${params.id}/progress`,{method:"POST",body:JSON.stringify({note})});setNote("");setNotice("Catatan progres berhasil disimpan.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Catatan progres gagal disimpan.");}
  finally{setSaving(false);}
 }

 const progress=program?.progressEntries||program?.progress_entries||[];
 return <main className="min-h-full bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto flex max-w-5xl items-center gap-3"><Link href="/quality-improvements" className="rounded-lg border p-2 text-slate-600"><ArrowLeft size={18}/></Link><div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Detail Program Peningkatan Mutu</h1></div></div></header>
  <div className="mx-auto max-w-5xl space-y-5 p-5 md:p-8">
   {error&&<div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{notice}</div>}
   {loading?<div className="rounded-xl border bg-white p-10 text-center text-sm text-slate-500">Memuat detail program...</div>:program&&<>
    <section className="rounded-2xl border bg-white p-5 shadow-sm md:p-6">
     <div className="flex flex-wrap items-center justify-between gap-3"><p className="text-sm font-semibold text-blue-700">{program.code} · {sourceLabels[program.source_type]||program.source_type}</p><span className="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold">{statusLabels[program.status]||program.status}</span></div>
     <h2 className="mt-3 text-xl font-bold text-slate-900">{program.title}</h2>
     <p className="mt-2 text-sm text-slate-600">Institusi: {program.institution?.name||"—"} · Dibuat oleh: {program.creator?.name||"—"}</p>
     <div className="mt-6 grid gap-5 md:grid-cols-2">
      <div><h3 className="text-sm font-semibold text-slate-800">Permasalahan / Peluang Peningkatan</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.problem_statement}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Rencana Peningkatan</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.improvement_plan}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Referensi Sumber</h3><p className="mt-2 text-sm text-slate-600">{program.source_label||sourceLabels[program.source_type]||"—"}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Standar Terkait</h3><p className="mt-2 text-sm text-slate-600">{program.standard?program.standard.code+" · "+program.standard.title:"Belum ditentukan"}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Penanggung Jawab</h3><p className="mt-2 text-sm text-slate-600">{program.responsible?.name||"Belum ditentukan"}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Jadwal</h3><p className="mt-2 text-sm text-slate-600">Mulai: {dateLabel(program.start_date)} · Tenggat: {dateLabel(program.due_date)}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Kondisi Awal / Baseline</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.baseline||"Belum diisi"}</p></div>
      <div><h3 className="text-sm font-semibold text-slate-800">Target Peningkatan</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.target||"Belum diisi"}</p></div>
      <div className="md:col-span-2"><h3 className="text-sm font-semibold text-slate-800">Indikator Keberhasilan</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.success_indicator||"Belum diisi"}</p></div>
     </div>
     {program.result_description&&<div className="mt-6 rounded-xl bg-slate-50 p-4"><h3 className="text-sm font-semibold">Hasil Pelaksanaan</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-600">{program.result_description}</p></div>}
     {program.effectiveness_evaluation&&<div className="mt-4 rounded-xl bg-emerald-50 p-4"><h3 className="text-sm font-semibold">Evaluasi Efektivitas</h3><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{program.effectiveness_evaluation}</p><p className="mt-2 text-sm font-semibold">Target {program.target_achieved?"tercapai":"belum tercapai"} · Evaluator: {program.evaluator?.name||"—"}</p></div>}
    </section>
    <section className="rounded-2xl border bg-white p-5 shadow-sm md:p-6">
     <div className="flex items-center justify-between gap-3"><div><h2 className="font-semibold">Riwayat Progres Pelaksanaan</h2><p className="mt-1 text-xs text-slate-500">{progress.length} catatan progres</p></div><button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={16}/></button></div>
     {program.status==="in_progress"&&<form onSubmit={addProgress} className="mt-5 rounded-xl border border-blue-100 bg-blue-50/50 p-4"><label className="text-sm font-medium">Catatan perkembangan terbaru<textarea required minLength={5} maxLength={10000} rows={3} value={note} onChange={e=>setNote(e.target.value)} placeholder="Tuliskan kegiatan yang telah dilakukan, capaian sementara, kendala, dan tindak lanjut..." className="mt-2 w-full rounded-lg border bg-white p-3"/></label><div className="mt-3 flex justify-end"><button disabled={saving||note.trim().length<5} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><Send size={15}/>{saving?"Menyimpan...":"Simpan Catatan Progres"}</button></div></form>}
     {progress.length?<div className="mt-5 space-y-4">{progress.map(entry=><article key={entry.id} className="border-l-2 border-blue-200 pl-4"><p className="text-xs font-semibold text-slate-500">{dateTimeLabel(entry.created_at)} · {entry.user?.name||"Pengguna"}</p><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{entry.note}</p></article>)}</div>:<p className="mt-5 rounded-lg bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada catatan progres pelaksanaan.</p>}
     {program.status!=="in_progress"&&<p className="mt-4 text-xs text-slate-500">Pencatatan progres tersedia ketika status program Dalam Pelaksanaan.</p>}
    </section>
   </>}
  </div>
 </main>;
}
