"use client";

import { FormEvent, useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, Plus, RefreshCw, UserPlus } from "lucide-react";
import { api } from "@/lib/api";

type Role={id:number;name:string};
type Scope={auditee_type:string;auditee_id:number};
type User={id:number;name:string;email:string;is_active:boolean;roles:Role[];ami_scopes:Scope[]};
type Option={id:number;name:string};
type UserResponse={data:User[];roles:Role[]};
type Page<T>={data:T[]};
const types=[{value:"institution",label:"Institusi"},{value:"faculty",label:"Fakultas"},{value:"study_program",label:"Program Studi"},{value:"unit",label:"Unit Kerja"}];

export default function UsersPage(){
 const router=useRouter();
 const [users,setUsers]=useState<User[]>([]);const [roles,setRoles]=useState<Role[]>([]);
 const [options,setOptions]=useState<Record<string,Option[]>>({});
 const [loading,setLoading]=useState(true);const [show,setShow]=useState(false);const [editingUserId,setEditingUserId]=useState<number|null>(null);
 const [error,setError]=useState("");const [notice,setNotice]=useState("");const [saving,setSaving]=useState(false);
 const [form,setForm]=useState({name:"",email:"",password:"",role_id:""});
 const [scopeType,setScopeType]=useState("study_program");const [scopeId,setScopeId]=useState("");const [scopes,setScopes]=useState<Scope[]>([]);
 const load=useCallback(async()=>{
  setLoading(true);setError("");
  try{
   const [u,i,f,p,n]=await Promise.all([
    api<UserResponse>("/users"),api<Option[]>("/institutions"),api<Page<Option>>("/faculties"),
    api<Page<Option>>("/study-programs"),api<Page<Option>>("/units")
   ]);
   setUsers(u.data);setRoles(u.roles);setOptions({institution:i,faculty:f.data,study_program:p.data,unit:n.data});
  }catch(e){const m=e instanceof Error?e.message:"Gagal memuat pengguna.";setError(m);if(m.includes("Unauthenticated"))router.replace("/login");}
  finally{setLoading(false);}
 },[router]);
 useEffect(()=>{if(!localStorage.getItem("simutu_token")){router.replace("/login");return;}void load();},[load,router]);
 const available=options[scopeType]||[];
 function addScope(){
  if(!scopeId)return;
  const entry={auditee_type:scopeType,auditee_id:Number(scopeId)};
  if(!scopes.some(s=>s.auditee_type===entry.auditee_type&&s.auditee_id===entry.auditee_id))setScopes(v=>[...v,entry]);
  setScopeId("");
 }
 function resetForm(){
  setForm({name:"",email:"",password:"",role_id:""});setScopes([]);setEditingUserId(null);setShow(false);
 }
 function editUser(user:User){
  setEditingUserId(user.id);
  setForm({name:user.name,email:user.email,password:"",role_id:String(user.roles[0]?.id||"")});
  setScopes(user.ami_scopes||[]);
  setShow(true);setError("");setNotice("");
 }
 async function save(e:FormEvent<HTMLFormElement>){
  e.preventDefault();setSaving(true);setError("");setNotice("");
  try{
   const role=roles.find(r=>String(r.id)===form.role_id);
   if(role?.name==="Auditee"&&!scopes.length)throw new Error("Tambahkan minimal satu ruang lingkup auditee.");
   const payload:{name:string;email:string;role_id:number;scopes:Scope[];password?:string}={name:form.name,email:form.email,role_id:Number(form.role_id),scopes};
   if(!editingUserId||form.password)payload.password=form.password;
   if(editingUserId){
    await api(`/users/${editingUserId}`,{method:"PUT",body:JSON.stringify(payload)});
    setNotice("Data akun pengguna berhasil diperbarui.");
   }else{
    await api("/users",{method:"POST",body:JSON.stringify(payload)});
    setNotice("Akun pengguna berhasil dibuat. Sampaikan email dan kata sandi awal secara aman kepada pengguna.");
   }
   resetForm();await load();
  }catch(e){setError(e instanceof Error?e.message:"Akun gagal disimpan.");}
  finally{setSaving(false);}
 }
 async function toggleUser(user:User){
  setError("");setNotice("");
  try{await api(`/users/${user.id}`,{method:"PUT",body:JSON.stringify({is_active:!user.is_active})});setNotice("Status akun diperbarui.");await load();}
  catch(e){setError(e instanceof Error?e.message:"Status akun gagal diperbarui.");}
 }
 function scopeName(s:Scope){return options[s.auditee_type]?.find(o=>o.id===s.auditee_id)?.name||types.find(t=>t.value===s.auditee_type)?.label||s.auditee_type;}
 return <main className="min-h-screen bg-slate-50">
  <header className="border-b bg-white px-5 py-4"><div className="mx-auto flex max-w-6xl items-center justify-between"><div><Link href="/" className="inline-flex items-center gap-2 text-sm text-blue-700"><ArrowLeft size={16}/> Dashboard</Link><h1 className="mt-2 text-xl font-bold">Pengguna & Hak Akses</h1><p className="text-xs text-slate-500">Kelola akun Admin SPMI, Auditor, Reviewer, dan Auditee.</p></div><button onClick={()=>{if(show){resetForm();}else{setEditingUserId(null);setForm({name:"",email:"",password:"",role_id:""});setScopes([]);setShow(true);}}} className="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white"><UserPlus size={16}/> Tambah Pengguna</button></div></header>
  <div className="mx-auto max-w-6xl p-5 md:p-8">
   {error&&<div className="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
   {notice&&<div className="mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">{notice}</div>}
   {show&&<form onSubmit={save} className="mb-6 rounded-2xl border bg-white p-5 shadow-sm">
    <h2 className="mb-4 font-semibold">{editingUserId?"Edit Akun Pengguna":"Buat Akun Pengguna"}</h2>
    <div className="grid gap-4 md:grid-cols-2">
     <label className="text-sm font-medium">Nama lengkap<input required maxLength={150} value={form.name} onChange={e=>setForm({...form,name:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Email<input required type="email" value={form.email} onChange={e=>setForm({...form,email:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">{editingUserId?"Kata sandi baru (kosongkan jika tidak diubah)":"Kata sandi awal (minimal 12 karakter)"}<input required={!editingUserId} type="password" minLength={12} value={form.password} onChange={e=>setForm({...form,password:e.target.value})} className="mt-1 w-full rounded-lg border p-2.5"/></label>
     <label className="text-sm font-medium">Peran<select required value={form.role_id} onChange={e=>{setForm({...form,role_id:e.target.value});setScopes([]);}} className="mt-1 w-full rounded-lg border p-2.5"><option value="">Pilih peran</option>{roles.map(r=><option key={r.id} value={r.id}>{r.name}</option>)}</select></label>
    </div>
    {roles.find(r=>String(r.id)===form.role_id)?.name==="Auditee"&&<section className="mt-5 rounded-xl border bg-slate-50 p-4">
     <h3 className="font-semibold text-sm">Ruang Lingkup Auditee</h3><p className="mt-1 text-xs text-slate-500">Pengguna hanya dapat melihat dan menindaklanjuti penugasan sesuai ruang lingkup ini.</p>
     <div className="mt-3 flex flex-col gap-2 sm:flex-row">
      <select value={scopeType} onChange={e=>{setScopeType(e.target.value);setScopeId("");}} className="rounded-lg border p-2.5 text-sm">{types.map(t=><option key={t.value} value={t.value}>{t.label}</option>)}</select>
      <select value={scopeId} onChange={e=>setScopeId(e.target.value)} className="min-w-0 flex-1 rounded-lg border p-2.5 text-sm"><option value="">Pilih ruang lingkup</option>{available.map(o=><option key={o.id} value={o.id}>{o.name}</option>)}</select>
      <button type="button" onClick={addScope} className="rounded-lg border bg-white px-3 py-2 text-sm"><Plus size={15} className="inline"/> Tambahkan</button>
     </div>
     <div className="mt-3 flex flex-wrap gap-2">{scopes.map((s,i)=><button type="button" key={i} onClick={()=>setScopes(v=>v.filter((_,n)=>n!==i))} className="rounded-full bg-blue-100 px-3 py-1 text-xs text-blue-800">{scopeName(s)} ×</button>)}</div>
    </section>}
    <div className="mt-5 flex justify-end gap-2"><button type="button" onClick={resetForm} className="rounded-lg border px-4 py-2 text-sm">Batal</button><button disabled={saving} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{saving?"Menyimpan...":"Simpan Akun"}</button></div>
   </form>}
   <section className="overflow-hidden rounded-2xl border bg-white shadow-sm">
    <div className="flex items-center justify-between border-b p-5"><div><h2 className="font-semibold">Daftar Pengguna</h2><p className="mt-1 text-xs text-slate-500">{users.length} akun non-Super Admin</p></div><button onClick={()=>void load()} className="rounded-lg border p-2" title="Muat ulang"><RefreshCw size={16}/></button></div>
    {loading?<p className="p-8 text-center text-sm text-slate-500">Memuat pengguna...</p>:users.length?<div className="divide-y">{users.map(u=><article key={u.id} className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between"><div><h3 className="font-semibold">{u.name}</h3><p className="text-sm text-slate-500">{u.email}</p><div className="mt-2 flex flex-wrap gap-2">{u.roles.map(r=><span key={r.id} className="rounded-full bg-blue-50 px-2.5 py-1 text-xs text-blue-800">{r.name}</span>)}{u.ami_scopes?.map((s,i)=><span key={i} className="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{scopeName(s)}</span>)}</div></div><div className="flex items-center gap-3"><span className={`rounded-full px-3 py-1 text-xs ${u.is_active?"bg-green-50 text-green-700":"bg-red-50 text-red-700"}`}>{u.is_active?"Aktif":"Nonaktif"}</span><button onClick={()=>editUser(u)} className="rounded-lg border px-3 py-2 text-xs">Edit</button><button onClick={()=>void toggleUser(u)} className="rounded-lg border px-3 py-2 text-xs">{u.is_active?"Nonaktifkan":"Aktifkan"}</button></div></article>)}</div>:<p className="p-8 text-center text-sm text-slate-500">Belum ada akun selain Super Admin. Tambahkan pengguna sesuai perannya.</p>}
   </section>
  </div>
 </main>;
}
