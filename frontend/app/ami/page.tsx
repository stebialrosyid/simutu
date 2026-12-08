"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, ClipboardCheck, Plus, RefreshCw } from "lucide-react";
import { api } from "@/lib/api";

type Cycle = { id:number; code:string; title:string; academic_year:string|null; period_start:string; period_end:string; status:string; assignments_count:number; institution?:{name:string}; creator?:{name:string} };
type Page<T> = { data:T[]; total:number };
type Me={user:{roles:Array<{permissions:Array<{name:string}>}>}};
const labels:Record<string,string> = {draft:"Draft",planned:"Terencana",in_progress:"Berlangsung",completed:"Selesai",closed:"Ditutup"};
const date = (v:string) => new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",day:"numeric",month:"long",year:"numeric"}).format(new Date(v));

export default function AmiPage() {
  const router=useRouter();
  const [cycles,setCycles]=useState<Cycle[]>([]);
  const [institutions,setInstitutions]=useState<{id:number;name:string}[]>([]);
  const [show,setShow]=useState(false);
  const [canManage,setCanManage]=useState(false);
  const [loading,setLoading]=useState(true);
  const [saving,setSaving]=useState(false);
  const [error,setError]=useState("");
  const [notice,setNotice]=useState("");
  const [form,setForm]=useState({institution_id:"",code:"",title:"Audit Mutu Internal Tahun Akademik 2026/2027",academic_year:"2026/2027",period_start:"",period_end:"",scope:"",objectives:""});

  const load=useCallback(async()=>{
    setLoading(true);setError("");
    try {
      const [result,me]=await Promise.all([api<Page<Cycle>>("/ami/cycles?per_page=100"),api<Me>("/me")]);
      const manager=me.user.roles.some(r=>r.permissions.some(p=>p.name==="audit.manage"));
      setCycles(result.data);setCanManage(manager);
      if(manager){
        const orgs=await api<{id:number;name:string}[]>("/institutions");
        setInstitutions(orgs);
        if(!form.institution_id&&orgs.length)setForm(v=>({...v,institution_id:String(orgs[0].id)}));
      }
    } catch(e) { const m=e instanceof Error?e.message:"Gagal memuat data AMI.";setError(m);if(m.toLowerCase().includes("unauthenticated"))router.replace("/login"); }
    finally {setLoading(false);}
  },[form.institution_id,router]);

  useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);

  async function save(e:FormEvent<HTMLFormElement>){
    e.preventDefault();setSaving(true);setError("");setNotice("");
    try{
      await api("/ami/cycles",{method:"POST",body:JSON.stringify({...form,institution_id:Number(form.institution_id)})});
      setNotice("Periode AMI berhasil dibuat.");setShow(false);await load();
    }catch(e){setError(e instanceof Error?e.message:"Periode AMI gagal disimpan.");}
    finally{setSaving(false);}
  }

  return <main className="min-h-screen bg-slate-50">
    <header className="border-b bg-white px-5 py-4"><div className="mx-auto flex max-w-6xl items-center justify-between">
      <div className="flex items-center gap-3"><Link href="/" className="rounded-lg border p-2 text-slate-600"><ArrowLeft size={18}/></Link><div><p className="text-xs font-semibold uppercase tracking-wide text-blue-700">SIMUTU STEBIA</p><h1 className="text-xl font-bold">Audit Mutu Internal</h1></div></div>
      {canManage&&<button onClick={()=>setShow(v=>!v)} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white"><Plus size={17}/> Buat Periode AMI</button>}
    </div></header>
    <div className="mx-auto max-w-6xl p-5 md:p-8">
      <p className="mb-6 text-sm text-slate-600">Rencanakan audit, tetapkan auditor dan auditee, periksa indikator standar, catat temuan, serta pantau tindak lanjut perbaikan.</p>
      {error&&<div role="alert" className="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{error}</div>}
      {notice&&<div role="status" className="mb-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">{notice}</div>}
      {show&&canManage&&<form onSubmit={save} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
        <h2 className="mb-4 font-semibold">Periode Audit Baru</h2>
        <div className="grid gap-4 md:grid-cols-2">
          <label className="text-sm font-medium md:col-span-2">Institusi<select required value={form.institution_id} onChange={e=>setForm({...form,institution_id:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih institusi</option>{institutions.map(i=><option key={i.id} value={i.id}>{i.name}</option>)}</select></label>
          <label className="text-sm font-medium">Kode periode<input required maxLength={40} value={form.code} placeholder="Contoh: AMI-2027-001" onChange={e=>setForm({...form,code:e.target.value.toUpperCase()})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
          <label className="text-sm font-medium">Tahun akademik<input value={form.academic_year} onChange={e=>setForm({...form,academic_year:e.target.value})} placeholder="2026/2027" className="mt-1 w-full rounded-lg border p-2.5"/></label>
          <label className="text-sm font-medium md:col-span-2">Nama kegiatan<input required maxLength={200} value={form.title} onChange={e=>setForm({...form,title:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
          <label className="text-sm font-medium">Tanggal mulai<input type="date" required value={form.period_start} onChange={e=>setForm({...form,period_start:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
          <label className="text-sm font-medium">Tanggal selesai<input type="date" required min={form.period_start||undefined} value={form.period_end} onChange={e=>setForm({...form,period_end:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
          <label className="text-sm font-medium md:col-span-2">Ruang lingkup<textarea value={form.scope} onChange={e=>setForm({...form,scope:e.target.value})} rows={2} className="mt-1 w-full rounded-lg border p-2.5" placeholder="Unit, program studi, atau proses yang menjadi ruang lingkup audit"/></label>
          <label className="text-sm font-medium md:col-span-2">Tujuan audit<textarea value={form.objectives} onChange={e=>setForm({...form,objectives:e.target.value})} rows={2} className="mt-1 w-full rounded-lg border p-2.5" placeholder="Tujuan pelaksanaan AMI"/></label>
        </div>
        <div className="mt-4 flex justify-end gap-2"><button type="button" onClick={()=>setShow(false)} className="rounded-lg border px-4 py-2 text-sm">Batal</button><button disabled={saving||!institutions.length} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving?"Menyimpan...":"Simpan Periode"}</button></div>
      </form>}
      <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <div className="flex items-center justify-between border-b px-5 py-4"><div><h2 className="font-semibold">Daftar Periode AMI</h2><p className="mt-1 text-xs text-slate-500">{cycles.length} periode tercatat</p></div><button onClick={()=>void load()} className="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"><RefreshCw size={15}/> Muat ulang</button></div>
        {loading?<p className="p-8 text-center text-sm text-slate-500">Memuat data...</p>:cycles.length?<div className="divide-y">{cycles.map(c=><Link key={c.id} href={`/ami/cycles/${c.id}`} className="flex flex-col gap-3 p-5 hover:bg-slate-50 md:flex-row md:items-center md:justify-between"><div className="flex items-start gap-3"><span className="rounded-xl bg-blue-50 p-3 text-blue-700"><ClipboardCheck size={21}/></span><div><p className="text-xs font-semibold text-blue-700">{c.code} · {c.academic_year||"Tahun akademik belum diisi"}</p><h3 className="mt-1 font-semibold">{c.title}</h3><p className="mt-1 text-xs text-slate-500">{date(c.period_start)} – {date(c.period_end)} · {c.institution?.name}</p></div></div><div className="flex items-center gap-3 pl-12 md:pl-0"><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium">{labels[c.status]||c.status}</span><span className="text-xs text-slate-500">{c.assignments_count} penugasan</span></div></Link>)}</div>:<div className="p-10 text-center"><p className="font-medium">Belum ada periode AMI</p><p className="mt-1 text-sm text-slate-500">Buat periode AMI untuk mulai menyusun rencana audit.</p></div>}
      </section>
    </div>
  </main>;
}
