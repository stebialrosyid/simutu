"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { ArrowLeft, CheckCircle2, Plus, Printer, RefreshCw } from "lucide-react";
import { api } from "@/lib/api";

type Person={id:number;name:string;email?:string};
type Participant={id:number;name:string;position:string|null;attendance:string;user?:Person|null};
type Finding={id:number;finding_code:string;title:string;status:string};
type Action={id:number;title:string;decision:string;description:string|null;status:string;due_date:string|null;progress_notes:string|null;verified_at:string|null;verifier?:Person|null;responsible?:Person|null;ami_finding?:Finding|null};
type Meeting={id:number;code:string;title:string;academic_year:string|null;meeting_date:string;location:string|null;status:string;agenda:string|null;minutes:string|null;conclusion:string|null;approved_at:string|null;institution?:{id:number;name:string};creator?:Person;approver?:Person;participants:Participant[];actions:Action[]};
type Options={users:Person[];findings:{id:number;finding_code:string;title:string;status:string;institution_id:number;scope:string;cycle_code:string}[]};
type Me={user:{roles:Array<{name:string;permissions:Array<{name:string}>}>}};
const statusLabel:Record<string,string>={draft:"Draft",scheduled:"Terjadwal",held:"Telah Dilaksanakan",approved:"Disahkan",closed:"Ditutup",planned:"Direncanakan",in_progress:"Dalam Proses",completed:"Selesai",verified:"Terverifikasi",cancelled:"Dibatalkan"};
const date=(v:string|null)=>v?new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",day:"numeric",month:"long",year:"numeric"}).format(new Date(v)):"—";

export default function RtmDetailPage(){
 const params=useParams<{id:string}>();const router=useRouter();
 const [meeting,setMeeting]=useState<Meeting|null>(null);const [options,setOptions]=useState<Options|null>(null);
 const [canManage,setCanManage]=useState(false);const [canReview,setCanReview]=useState(false);
 const [loading,setLoading]=useState(true);const [saving,setSaving]=useState(false);const [showAction,setShowAction]=useState(false);
 const [error,setError]=useState("");const [notice,setNotice]=useState("");
 const [minutes,setMinutes]=useState("");const [conclusion,setConclusion]=useState("");
 const [actionForm,setActionForm]=useState({ami_finding_id:"",title:"",decision:"",description:"",responsible_user_id:"",due_date:""});

 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{
   const [m,o,me]=await Promise.all([api<{data:Meeting}>(`/rtm/meetings/${params.id}`),api<Options>("/rtm/options"),api<Me>("/me")]);
   setMeeting(m.data);setMinutes(m.data.minutes||"");setConclusion(m.data.conclusion||"");setOptions(o);
   const permissions=me.user.roles.flatMap(r=>r.permissions.map(p=>p.name));
   const isSuperAdmin=me.user.roles.some(r=>r.name==="Super Admin");
   setCanManage(isSuperAdmin||permissions.includes("rtm.manage"));setCanReview(isSuperAdmin||permissions.includes("rtm.review"));
  }catch(e){setError(e instanceof Error?e.message:"Gagal memuat rapat RTM.");}
  finally{setLoading(false);}
 },[params.id]);
 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);

 async function changeStatus(status:string){
  setSaving(true);setError("");setNotice("");
  try{
   if(status==="approved"){await api(`/rtm/meetings/${params.id}/approve`,{method:"POST"});}else{if(status==="approved"){await api(`/rtm/meetings/${params.id}/approve`,{method:"POST"});}else{await api(`/rtm/meetings/${params.id}/status`,{method:"PATCH",body:JSON.stringify({status,...(status==="held"?{minutes,conclusion}:{})})});}}
   setNotice("Status rapat berhasil diperbarui.");await load();
  }catch(e){setError(e instanceof Error?e.message:"Status rapat gagal diperbarui.");}
  finally{setSaving(false);}
 }
 async function addAction(e:FormEvent<HTMLFormElement>){
  e.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   await api(`/rtm/meetings/${params.id}/actions`,{method:"POST",body:JSON.stringify({...actionForm,ami_finding_id:actionForm.ami_finding_id?Number(actionForm.ami_finding_id):null,responsible_user_id:actionForm.responsible_user_id?Number(actionForm.responsible_user_id):null})});
   setActionForm({ami_finding_id:"",title:"",decision:"",description:"",responsible_user_id:"",due_date:""});setShowAction(false);setNotice("Keputusan dan tindak lanjut berhasil ditambahkan.");await load();
  }catch(e){setError(e instanceof Error?e.message:"Keputusan gagal disimpan.");}
  finally{setSaving(false);}
 }
 async function updateAction(action:Action,status:string){
  setError("");setNotice("");
  try{await api(`/rtm/meetings/${params.id}/actions/${action.id}`,{method:"PUT",body:JSON.stringify({status})});setNotice("Status tindak lanjut diperbarui.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Status tindak lanjut gagal diperbarui.");}
 }
 function printReport(){window.print();}

 async function verifyAction(action:Action){
  setError("");setNotice("");
  try{await api(`/rtm/meetings/${params.id}/actions/${action.id}/verify`,{method:"POST"});setNotice("Tindak lanjut berhasil diverifikasi.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Verifikasi gagal.");}
 }

 if(loading)return <main className="p-8 text-sm text-slate-500">Memuat rapat RTM...</main>;
 if(!meeting)return <main className="p-8"><p className="text-red-700">{error||"Rapat tidak ditemukan."}</p><Link href="/rtm" className="text-blue-700 underline">Kembali</Link></main>;

 return <main className="rtm-print-document min-h-screen bg-slate-50">
  <div className="rtm-print-cover"><p className="rtm-print-institution">{meeting.institution?.name||"Institusi"}</p><p className="rtm-print-subtitle">DOKUMEN HASIL RAPAT TINJAUAN MANAJEMEN</p><h1>{meeting.title}</h1><p>{meeting.code} · Tahun Akademik {meeting.academic_year||"—"}</p></div>
  <header className="rtm-screen-header border-b bg-white px-5 py-4"><div className="mx-auto max-w-6xl"><Link href="/rtm" className="inline-flex items-center gap-2 text-sm text-blue-700"><ArrowLeft size={16}/> Kembali ke daftar RTM</Link><p className="mt-3 text-xs font-semibold text-blue-700">{meeting.code} · {meeting.academic_year||"Tahun akademik"}</p><h1 className="mt-1 text-xl font-bold">{meeting.title}</h1><p className="mt-1 text-sm text-slate-500">{meeting.institution?.name} · {date(meeting.meeting_date)} {meeting.location?"· "+meeting.location:""}</p></div></header>
  <div className="mx-auto max-w-6xl space-y-6 p-5 md:p-8">
   {error&&<div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">{notice}</div>}
   <section className="rtm-print-section rounded-2xl border bg-white p-5">
    <div className="flex flex-wrap items-center justify-between gap-3"><div><p className="text-xs text-slate-500">Status rapat</p><span className="mt-1 inline-block rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold">{statusLabel[meeting.status]||meeting.status}</span></div><div className="flex flex-wrap gap-2 rtm-print-hide">
     <button onClick={printReport} className="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"><Printer size={16}/> Cetak Dokumen RTM</button>
     {canManage&&meeting.status==="draft"&&<button disabled={saving} onClick={()=>void changeStatus("scheduled")} className="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Jadwalkan Rapat</button>}
     {canManage&&meeting.status==="scheduled"&&<button disabled={saving} onClick={()=>void changeStatus("held")} className="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Tandai Telah Dilaksanakan</button>}
     {canReview&&meeting.status==="held"&&<button disabled={saving} onClick={()=>void changeStatus("approved")} className="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Sahkan Hasil RTM</button>}
     {canManage&&meeting.status==="approved"&&<button disabled={saving} onClick={()=>void changeStatus("closed")} className="rounded-lg border px-3 py-2 text-sm">Tutup Rapat</button>}
     <button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={16}/></button>
    </div></div>
    {meeting.status==="scheduled"&&canManage&&<div className="mt-5 grid gap-4 md:grid-cols-2"><label className="text-sm font-medium md:col-span-2">Notulen rapat (wajib sebelum ditandai terlaksana)<textarea value={minutes} onChange={e=>setMinutes(e.target.value)} rows={4} className="mt-1 w-full rounded-lg border p-3"/></label><label className="text-sm font-medium md:col-span-2">Kesimpulan rapat<textarea value={conclusion} onChange={e=>setConclusion(e.target.value)} rows={3} className="mt-1 w-full rounded-lg border p-3"/></label></div>}
    {meeting.agenda&&<div className="mt-5 border-t pt-4"><h2 className="text-sm font-semibold">Agenda Pembahasan</h2><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{meeting.agenda}</p></div>}
    {meeting.minutes&&<div className="mt-5 border-t pt-4"><h2 className="text-sm font-semibold">Notulen Rapat</h2><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{meeting.minutes}</p></div>}
    {meeting.conclusion&&<div className="mt-4"><h2 className="text-sm font-semibold">Kesimpulan</h2><p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">{meeting.conclusion}</p></div>}
    {meeting.approver&&<p className="mt-4 text-xs text-slate-500">Disahkan oleh {meeting.approver.name}</p>}
   </section>
   <section className="rounded-2xl border bg-white p-5"><h2 className="font-semibold">Peserta Rapat</h2><p className="mt-1 text-xs text-slate-500">{meeting.participants.length} peserta tercatat</p>
    {meeting.participants.length?<div className="mt-3 divide-y">{meeting.participants.map(p=><div key={p.id} className="flex items-center justify-between py-3 text-sm"><div><p className="font-medium">{p.name}</p>{p.position&&<p className="text-xs text-slate-500">{p.position}</p>}</div><span className="rounded-full bg-slate-100 px-2 py-1 text-xs">{statusLabel[p.attendance]||p.attendance}</span></div>)}</div>:<p className="mt-3 text-sm text-slate-500">Belum ada peserta.</p>}
   </section>
   <section className="rtm-print-section overflow-hidden rounded-2xl border bg-white">
    <div className="flex flex-wrap items-center justify-between gap-3 border-b p-5"><div><h2 className="font-semibold">Keputusan dan Rencana Tindak Lanjut</h2><p className="mt-1 text-xs text-slate-500">{meeting.actions.length} keputusan tercatat</p></div>{canManage&&["draft","scheduled","held"].includes(meeting.status)&&<button onClick={()=>setShowAction(v=>!v)} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white"><Plus size={16}/> Tambah Keputusan</button>}</div>
    {showAction&&options&&<form onSubmit={addAction} className="grid gap-4 border-b bg-slate-50 p-5 md:grid-cols-2"><h3 className="font-semibold md:col-span-2">Formulir Keputusan RTM</h3>
     <label className="text-sm font-medium md:col-span-2">Terkait temuan AMI (opsional)<select value={actionForm.ami_finding_id} onChange={e=>setActionForm({...actionForm,ami_finding_id:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Tidak terkait temuan tertentu</option>{options.findings.filter(f=>f.institution_id===meeting.institution?.id).map(f=><option key={f.id} value={f.id}>{f.finding_code} · {f.title} ({f.scope})</option>)}</select></label>
     <label className="text-sm font-medium md:col-span-2">Judul keputusan<input required maxLength={200} value={actionForm.title} onChange={e=>setActionForm({...actionForm,title:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5" placeholder="Contoh: Penguatan monitoring capaian indikator"/></label>
     <label className="text-sm font-medium md:col-span-2">Keputusan pimpinan / tindakan yang harus dilakukan<textarea required value={actionForm.decision} onChange={e=>setActionForm({...actionForm,decision:e.target.value})} rows={3} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium md:col-span-2">Uraian tambahan<textarea value={actionForm.description} onChange={e=>setActionForm({...actionForm,description:e.target.value})} rows={2} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Penanggung jawab<select value={actionForm.responsible_user_id} onChange={e=>setActionForm({...actionForm,responsible_user_id:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Belum ditentukan</option>{options.users.map(u=><option key={u.id} value={u.id}>{u.name}</option>)}</select></label>
     <label className="text-sm font-medium">Target penyelesaian<input type="date" value={actionForm.due_date} onChange={e=>setActionForm({...actionForm,due_date:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <div className="flex justify-end gap-2 md:col-span-2"><button type="button" onClick={()=>setShowAction(false)} className="rounded-lg border px-4 py-2 text-sm">Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">{saving?"Menyimpan...":"Simpan Keputusan"}</button></div>
    </form>}
    {meeting.actions.length?<div className="divide-y">{meeting.actions.map(a=><article key={a.id} className="p-5"><div className="flex flex-wrap items-start justify-between gap-3"><div><h3 className="font-semibold">{a.title}</h3>{a.ami_finding&&<p className="mt-1 text-xs text-blue-700">Temuan AMI: {a.ami_finding.finding_code} · {a.ami_finding.title}</p>}</div><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium">{statusLabel[a.status]||a.status}</span></div><p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{a.decision}</p>{a.description&&<p className="mt-2 whitespace-pre-wrap text-sm text-slate-500">{a.description}</p>}<div className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-500"><span>Penanggung jawab: {a.responsible?.name||"Belum ditentukan"}</span><span>Target: {date(a.due_date)}</span></div>
     {a.progress_notes&&<p className="mt-2 whitespace-pre-wrap text-sm text-slate-500">Catatan perkembangan: {a.progress_notes}</p>}
     {a.status==="verified"&&<p className="mt-3 text-xs text-slate-600">Diverifikasi oleh {a.verifier?.name||"Petugas berwenang"}{a.verified_at?" · "+new Intl.DateTimeFormat("id-ID",{dateStyle:"long",timeStyle:"short",timeZone:"Asia/Jakarta"}).format(new Date(a.verified_at)):""}</p>}
     {canManage&&["planned","in_progress"].includes(a.status)&&<div className="rtm-print-hide mt-3 flex flex-wrap gap-2">{a.status==="planned"&&<button onClick={()=>void updateAction(a,"in_progress")} className="rounded-lg border px-3 py-1.5 text-xs">Mulai Tindak Lanjut</button>}<button onClick={()=>void updateAction(a,"completed")} className="rounded-lg border px-3 py-1.5 text-xs">Tandai Selesai</button></div>}
     {canReview&&a.status==="completed"&&<button className="rtm-print-hide mt-3 inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white" onClick={()=>void verifyAction(a)}><CheckCircle2 size={14}/> Verifikasi</button>}
    </article>)}</div>:<p className="p-8 text-center text-sm text-slate-500">Belum ada keputusan atau tindak lanjut yang dicatat.</p>}
   </section>
   <section className="rtm-print-signatures rounded-2xl border bg-white p-5"><h2 className="font-semibold">Pengesahan Hasil RTM</h2><p className="mt-2 text-sm text-slate-600">{meeting.approver?"Hasil Rapat Tinjauan Manajemen ini telah disahkan dan dicatat dalam SIMUTU STEBIA.":"Rapat ini belum memperoleh pengesahan pimpinan."}</p><div className="mt-8 grid gap-10 sm:grid-cols-2"><div><p className="text-sm">Tanggal pengesahan: {meeting.approved_at?new Intl.DateTimeFormat("id-ID",{dateStyle:"long",timeZone:"Asia/Jakarta"}).format(new Date(meeting.approved_at)):"Belum disahkan"}</p><div className="mt-16 border-t pt-2"><p className="font-semibold">{meeting.approver?.name||"Belum disahkan"}</p><p className="text-xs text-slate-500">Pengesah Hasil RTM</p></div></div><div><p className="text-sm">Dibuat oleh</p><div className="mt-16 border-t pt-2"><p className="font-semibold">{meeting.creator?.name||"Administrator SIMUTU"}</p><p className="text-xs text-slate-500">Pencatat Rapat</p></div></div></div></section>
   <p className="rtm-print-footer">SIMUTU STEBIA · {meeting.code} · Dokumen dicetak dari sistem</p>
  </div>
 </main>;
}
