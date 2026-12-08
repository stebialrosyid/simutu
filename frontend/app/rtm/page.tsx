"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, CalendarCheck, Plus, RefreshCw } from "lucide-react";
import { api } from "@/lib/api";

type Institution={id:number;name:string};
type Meeting={id:number;code:string;title:string;academic_year:string|null;meeting_date:string;location:string|null;status:string;participants_count:number;actions_count:number;institution?:Institution};
type Options={institutions:Institution[];users:{id:number;name:string;email:string}[]};
type Me={user:{roles:Array<{name:string;permissions:Array<{name:string}>}>}};
const labels:Record<string,string>={draft:"Draft",scheduled:"Terjadwal",held:"Telah Dilaksanakan",approved:"Disahkan",closed:"Ditutup"};
const date=(v:string)=>new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",day:"numeric",month:"long",year:"numeric"}).format(new Date(v));

export default function RtmPage(){
 const router=useRouter();
 const [meetings,setMeetings]=useState<Meeting[]>([]);
 const [options,setOptions]=useState<Options|null>(null);
 const [show,setShow]=useState(false);
 const [canManage,setCanManage]=useState(false);
 const [loading,setLoading]=useState(true);
 const [saving,setSaving]=useState(false);
 const [error,setError]=useState("");
 const [notice,setNotice]=useState("");
 const [form,setForm]=useState({institution_id:"",code:"",title:"Rapat Tinjauan Manajemen Tahun Akademik 2026/2027",academic_year:"2026/2027",meeting_date:"",location:"",agenda:""});
 const [participantIds,setParticipantIds]=useState<string[]>([]);

 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{
   const [result,opts,me]=await Promise.all([api<{data:Meeting[]}>("/rtm/meetings?per_page=100"),api<Options>("/rtm/options"),api<Me>("/me")]);
   setMeetings(result.data);setOptions(opts);
   const isSuperAdmin=me.user.roles.some(r=>r.name==="Super Admin");
   setCanManage(isSuperAdmin||me.user.roles.some(r=>r.permissions.some(p=>p.name==="rtm.manage")));
   if(!form.institution_id&&opts.institutions.length)setForm(v=>({...v,institution_id:String(opts.institutions[0].id)}));
  }catch(e){const m=e instanceof Error?e.message:"Gagal memuat data RTM.";setError(m);if(m.toLowerCase().includes("unauthenticated"))router.replace("/login");}
  finally{setLoading(false);}
 },[form.institution_id,router]);

 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);

 async function save(e:FormEvent<HTMLFormElement>){
  e.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   await api("/rtm/meetings",{method:"POST",body:JSON.stringify({...form,institution_id:Number(form.institution_id),participants:participantIds.map(id=>({user_id:Number(id),name:options?.users.find(u=>String(u.id)===id)?.name||""}))})});
   setNotice("Rapat RTM berhasil dibuat.");setShow(false);setParticipantIds([]);await load();
  }catch(e){setError(e instanceof Error?e.message:"Rapat RTM gagal disimpan.");}
  finally{setSaving(false);}
 }

 return <main className="min-h-screen bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto flex max-w-6xl items-center justify-between gap-3">
   <div className="flex items-center gap-3"><Link href="/" className="rounded-lg border p-2 text-slate-600"><ArrowLeft size={18}/></Link><div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Rapat Tinjauan Manajemen</h1></div></div>
   {canManage&&<button onClick={()=>setShow(v=>!v)} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white"><Plus size={17}/> Buat Rapat RTM</button>}
  </div></header>
  <div className="mx-auto max-w-6xl p-5 md:p-8">
   <p className="mb-6 text-sm text-slate-600">Dokumentasikan pembahasan hasil Evaluasi Diri dan AMI, tetapkan keputusan pimpinan, penanggung jawab, serta target penyelesaian tindak lanjut.</p>
   {error&&<div role="alert" className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
   {notice&&<div role="status" className="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{notice}</div>}
   {show&&canManage&&options&&<form onSubmit={save} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
    <h2 className="mb-4 font-semibold">Formulir Rapat Baru</h2>
    <div className="grid gap-4 md:grid-cols-2">
     <label className="text-sm font-medium md:col-span-2">Institusi<select required value={form.institution_id} onChange={e=>setForm({...form,institution_id:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih institusi</option>{options.institutions.map(i=><option key={i.id} value={i.id}>{i.name}</option>)}</select></label>
     <label className="text-sm font-medium">Kode rapat<input required maxLength={40} value={form.code} placeholder="RTM-2027-001" onChange={e=>setForm({...form,code:e.target.value.toUpperCase()})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Tahun akademik<input value={form.academic_year} onChange={e=>setForm({...form,academic_year:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium md:col-span-2">Nama rapat<input required maxLength={200} value={form.title} onChange={e=>setForm({...form,title:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Tanggal rapat<input type="date" required value={form.meeting_date} onChange={e=>setForm({...form,meeting_date:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Tempat rapat<input value={form.location} onChange={e=>setForm({...form,location:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5" placeholder="Ruang rapat / daring"/></label>
     <label className="text-sm font-medium md:col-span-2">Agenda pembahasan<textarea value={form.agenda} onChange={e=>setForm({...form,agenda:e.target.value})} rows={3} className="mt-1 w-full rounded-lg border p-2.5" placeholder="Hasil AMI, evaluasi capaian standar, tindak lanjut, kebutuhan sumber daya, dan peningkatan mutu..."/></label>
     <fieldset className="rounded-lg border p-3 md:col-span-2"><legend className="px-1 text-sm font-medium">Peserta rapat</legend><div className="grid gap-2 sm:grid-cols-2 md:grid-cols-3">{options.users.map(u=><label key={u.id} className="flex items-center gap-2 text-sm"><input type="checkbox" checked={participantIds.includes(String(u.id))} onChange={e=>setParticipantIds(v=>e.target.checked?[...v,String(u.id)]:v.filter(id=>id!==String(u.id)))}/><span>{u.name}</span></label>)}</div></fieldset>
    </div>
    <div className="mt-4 flex justify-end gap-2"><button type="button" onClick={()=>setShow(false)} className="rounded-lg border px-4 py-2 text-sm">Batal</button><button disabled={saving||!options.institutions.length} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving?"Menyimpan...":"Simpan Rapat"}</button></div>
   </form>}
   <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
    <div className="flex items-center justify-between border-b px-5 py-4"><div><h2 className="font-semibold">Daftar Rapat RTM</h2><p className="mt-1 text-xs text-slate-500">{meetings.length} rapat tercatat</p></div><button onClick={()=>void load()} className="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"><RefreshCw size={15}/> Muat ulang</button></div>
    {loading?<p className="p-8 text-center text-sm text-slate-500">Memuat data...</p>:meetings.length?<div className="divide-y">{meetings.map(m=><Link key={m.id} href={`/rtm/${m.id}`} className="flex flex-col gap-3 p-5 hover:bg-slate-50 md:flex-row md:items-center md:justify-between"><div className="flex items-start gap-3"><span className="rounded-xl bg-blue-50 p-3 text-blue-700"><CalendarCheck size={21}/></span><div><p className="text-xs font-semibold text-blue-700">{m.code} · {m.academic_year||"Tahun akademik belum diisi"}</p><h3 className="mt-1 font-semibold">{m.title}</h3><p className="mt-1 text-xs text-slate-500">{date(m.meeting_date)} · {m.institution?.name} {m.location? "· "+m.location:""}</p></div></div><div className="flex items-center gap-3 pl-12 md:pl-0"><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium">{labels[m.status]||m.status}</span><span className="text-xs text-slate-500">{m.participants_count} peserta · {m.actions_count} keputusan</span></div></Link>)}</div>:<div className="p-10 text-center"><p className="font-medium">Belum ada rapat RTM</p><p className="mt-1 text-sm text-slate-500">Buat rapat untuk mulai mendokumentasikan tinjauan manajemen.</p></div>}
   </section>
  </div>
 </main>;
}
