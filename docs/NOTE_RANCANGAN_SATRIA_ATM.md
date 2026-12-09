# Catatan Acuan Rancangan SATRIA — Hasil Kajian Dokumen SPMI dan ATM

> **Status:** Catatan kerja / acuan arsitektur awal. Bukan kebijakan resmi STEBIA dan bukan spesifikasi final aplikasi.  
> **Tanggal pencatatan:** 9 Desember 2026  
> **Tujuan:** Menjaga seluruh pemahaman, temuan, keputusan sementara, dan rencana pengembangan SATRIA agar konsisten pada percakapan dan pekerjaan berikutnya.

---

## 1. Prinsip dasar pengembangan

SATRIA (Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi) dikembangkan untuk membantu STEBIA menjalankan Sistem Penjaminan Mutu Internal (SPMI) secara terdokumentasi, terukur, terhubung, dan berkelanjutan.

Prinsip yang harus dijaga:

1. **ATM berarti Amati, Tiru, Modifikasi.** Dokumen perguruan tinggi lain adalah bahan pembanding, bukan aturan yang otomatis disalin.
2. **Jangan mengunci desain terlalu dini.** Kumpulkan dan bandingkan referensi, pahami aturan internal STEBIA, lalu sepakati arsitektur sebelum mengubah database atau kode.
3. **Tidak semua dokumen harus menjadi menu aplikasi.** Sebagian dokumen adalah landasan atau referensi; sebagian proses perlu menjadi alur kerja; sebagian data perlu disimpan terstruktur; sebagian lainnya merupakan rekaman transaksi.
4. **Setiap jenis dokumen memiliki format sendiri.** Pola sembilan bagian yang telah ditemukan berlaku untuk contoh dokumen Standar Mutu STEBIA, bukan untuk semua dokumen SPMI.
5. **Satu sumber data mutu.** Standar, indikator, target, periode, dan versi menjadi acuan bersama bagi evaluasi diri, Monev, AMI, RTM, dan peningkatan mutu.
6. **Jejak audit harus utuh.** Setiap penilaian, temuan, keputusan, perubahan status, bukti, verifikasi, dan persetujuan harus dapat ditelusuri.
7. **Data historis dan versi harus dijaga.** Perubahan standar/indikator tidak boleh menghilangkan dasar penilaian pada periode sebelumnya.
8. **Otomatisasi harus tetap memungkinkan pemeriksaan manusia.** Integrasi data tidak menghilangkan kebutuhan validasi, bukti, dan persetujuan pejabat yang berwenang.

---

## 2. Pembedaan empat lapisan utama dalam SATRIA

Arsitektur konseptual yang perlu dipertahankan:

### A. Dokumen formal
Contoh: Kebijakan SPMI, Manual/Pedoman SPMI, Standar Mutu, SOP, formulir, instrumen, pedoman AMI, pedoman Monev, dan laporan.

Fungsi aplikasi:
- Menyimpan file dan/atau isi dokumen.
- Mengelola kode, nomor dokumen, versi/revisi, tanggal berlaku, pemilik dokumen, status, pengesahan, dan riwayat.
- Menyediakan template berbeda sesuai jenis dokumen.
- Mencetak atau mengekspor DOCX/PDF.
- Menghubungkan dokumen dengan standar, indikator, proses, temuan, dan keputusan terkait.

### B. Master data mutu terstruktur
Contoh: standar, pernyataan isi standar, indikator, target, satuan, metode ukur, ruang lingkup, penanggung jawab, dan pemetaan regulasi/akreditasi.

Fungsi aplikasi:
- Menyimpan struktur standar dan indikator secara terpisah dari tampilan dokumennya.
- Mendukung banyak bentuk target dan dimensi.
- Mengelola versi dan tanggal berlaku.
- Menjadi sumber referensi bagi proses evaluasi, Monev, dan AMI.

### C. Proses/workflow
Contoh: penetapan standar, evaluasi diri, Monev, AMI, RTM, tindak lanjut, dan peningkatan standar.

Fungsi aplikasi:
- Penugasan, jadwal, tahapan, tenggat, notifikasi, pemeriksaan, persetujuan, dan status.
- Pembagian peran antara pimpinan, unit, auditee, auditor, GPM/GPMF atau pihak mutu lain sesuai struktur resmi STEBIA.
- Aturan alur harus ditetapkan berdasarkan kebijakan internal STEBIA, bukan diasumsikan dari contoh kampus lain.

### D. Rekaman/transaksi dan bukti
Contoh: capaian aktual, hasil evaluasi, bukti dukung, temuan, akar penyebab, RTL, keputusan RTM, rencana aksi, dan verifikasi.

Fungsi aplikasi:
- Merekam siapa melakukan apa, kapan, terhadap indikator/standar apa.
- Menyimpan bukti dan riwayat perubahan.
- Menghasilkan rekap dan laporan berdasarkan data proses yang nyata.

---

## 3. Dokumen Standar Mutu STEBIA yang sudah dipelajari

Pengguna telah membagikan delapan contoh Standar Pendidikan (A–H). Seluruh delapan contoh sudah dibagikan; jangan meminta ulang.

Kedelapan standar menggunakan pola sembilan bagian berikut:

1. Visi dan Misi
2. Rasional Standar
3. Pihak yang Terlibat dalam Pemenuhan Standar
4. Definisi Istilah
5. Pernyataan Isi Standar
6. Strategi Pencapaian Standar
7. Indikator Pencapaian Standar
8. Dokumen Terkait
9. Referensi

Daftar standar dan perkiraan jumlah indikator:

| Kode | Standar | Jumlah indikator |
|---|---|---:|
| A | Standar Kompetensi Lulusan | 10 |
| B | Standar Isi Pembelajaran | 5 |
| C | Standar Proses Pembelajaran | sekitar 7 |
| D | Standar Penilaian Pembelajaran | 7 |
| E | Standar Dosen dan Tenaga Kependidikan | 27 |
| F | Standar Sarana dan Prasarana Pembelajaran | 24 |
| G | Standar Pengelolaan Pembelajaran | 17 |
| H | Standar Pembiayaan Pembelajaran | 5 |
| **Total** | **8 Standar Pendidikan** | **sekitar 102** |

Catatan penting:
- Pola sembilan bagian tersebut khusus untuk dokumen Standar Mutu yang telah dibagikan.
- Formulir Mutu, SOP, instrumen, kebijakan, manual, laporan AMI, laporan RTM, dan dokumen lain harus memiliki template masing-masing.
- Isi standar perlu dapat disimpan sebagai teks kaya dan daftar fleksibel.
- Jumlah indikator tidak boleh dibatasi pada jumlah tetap.
- Pertahankan redaksi sumber asli; perubahan redaksi harus disengaja dan dapat ditelusuri.

### 3.1 Ragam target indikator yang harus didukung

Target tidak cukup disimpan sebagai satu angka atau satu teks generik. Contoh target dari delapan standar menunjukkan kebutuhan untuk mendukung:

- Kuantitatif: misalnya IPK minimal 3,00.
- Persentase: misalnya lebih dari 50% atau 80%.
- Keberadaan/ketersediaan: misalnya tersedianya SOP.
- Periode/frekuensi: misalnya setiap semester atau setiap lima tahun.
- Kualitatif/kepatuhan.
- Rasio: misalnya 1:30.
- Durasi: misalnya kurang dari 12 bulan.
- Rentang/beban: misalnya EWMP 11–13.
- Banyak dimensi: jenjang S1/S2/S3, rumpun ilmu, tingkat nasional/internasional, dan kategori lainnya.

Secara konseptual, data indikator sebaiknya memisahkan:
- Redaksi indikator resmi.
- Definisi operasional.
- Target dan jenis target.
- Satuan dan metode pengukuran.
- Periode pengukuran.
- Dimensi/ruang lingkup.
- Sumber data dan bukti yang diterima.
- Unit/PIC penanggung jawab.
- Capaian aktual.
- Catatan analisis dan status pemenuhan.
- Pemetaan ke SN Dikti, standar internal, dan kriteria akreditasi jika relevan.

### 3.2 Integrasi data operasional

Beberapa indikator mungkin dapat mengambil data dari sumber operasional, antara lain:
- Data dosen dan tenaga kependidikan, pendidikan, jabatan akademik, sertifikasi.
- Data mahasiswa dan lulusan.
- Rasio dosen/mahasiswa, pembimbingan, dan beban kerja dosen.
- Data penelitian dan PkM.
- Data keuangan dan pembiayaan.
- Data sarana-prasarana, ruang, laboratorium, perpustakaan, jaringan, dan sistem informasi.
- Data akademik, RPS, perkuliahan, penilaian, dan tracer study.

Integrasi harus bersifat bertahap. Hasil tarik data tetap perlu dapat diverifikasi dan dilengkapi bukti oleh unit yang bertanggung jawab.

---

## 4. Pelajaran dari dokumen UIN Sayyid Ali Rahmatullah Tulungagung (UIN SATU)

Dokumen UIN SATU digunakan sebagai referensi ATM, bukan sebagai standar yang otomatis diterapkan di STEBIA.

### 4.1 Keluarga dokumen SPMI

Katalog dokumen SPMI UIN SATU memperlihatkan keluarga dokumen yang luas, termasuk:
- Kebijakan Mutu.
- Standar Mutu Pendidikan.
- Standar Mutu Penelitian.
- Standar Mutu Pengabdian kepada Masyarakat.
- Standar Tata Kelola.
- Standar Kerja Sama.
- Standar Kemahasiswaan.
- Formulir Mutu.
- Manual Mutu.
- Pedoman AMI, pedoman Monev, pedoman pengelolaan SDM, sarana-prasarana, sistem informasi, PkM, IKU/IKT, survei, dan beban kerja dosen.

Implikasi untuk SATRIA:
- Kelola keluarga dokumen dengan kategori dan relasi, bukan satu daftar dokumen datar.
- Tidak semua dokumen perlu menjadi modul transaksi.
- Dokumen pendukung dapat menjadi referensi atau template yang terhubung ke proses.

### 4.2 Kebijakan dan Manual Mutu / PPEPP

Referensi Manual Mutu UIN SATU menekankan:
- Standar perlu selaras dengan visi, misi, tujuan, dan kapasitas institusi/unit.
- Standar dapat ditetapkan secara berjenjang.
- PPEPP merupakan siklus yang berulang dan mendorong peningkatan berkelanjutan.
- Keluarga dokumen mencakup Manual SPMI, Standar SPMI, dan Formulir SPMI; formulir membantu pelaksanaan dan dokumentasi.

Implikasi:
- Kebijakan dan manual berfungsi sebagai landasan serta aturan main.
- Sebagian ketentuan manual diterjemahkan menjadi workflow aplikasi.
- Jangan menyalin struktur atau pembagian kewenangan UIN SATU tanpa validasi terhadap tata kelola STEBIA.

### 4.3 Formulir Mutu

Referensi Formulir Mutu menunjukkan contoh formulir layanan akademik, penelitian, AMI, dan tindak lanjut.
- Formulir memiliki identitas dokumen seperti kode, revisi, dan tanggal.
- Formulir AMI dapat memuat periode, auditee, auditor, kriteria, temuan, klasifikasi, analisis akar penyebab, koreksi, tindakan korektif, tenggat, verifikasi, dan pengesahan.
- Formulir tindak lanjut dapat memuat status Open/Closed, bukti, tenggat, verifikasi, dan rekap.

Implikasi:
- Buat pengelolaan template formulir yang dapat diisi secara digital.
- Formulir yang memiliki proses persetujuan/penugasan sebaiknya menjadi workflow, bukan sekadar file unduhan.
- Hasil pengisian dapat dicetak menjadi dokumen resmi.

### 4.4 Pedoman Monitoring dan Evaluasi

Referensi pedoman Monev menjelaskan prinsip, objek/ruang lingkup, rancangan, pemangku kepentingan, pengumpulan informasi, analisis/pemanfaatan hasil, komunikasi, etika/perlindungan data, instrumen, survei/wawancara/workshop, dan laporan.

Pelajaran:
- Monev adalah kegiatan terencana dan periodik untuk memantau serta mengevaluasi pelaksanaan dan capaian.
- Hasil Monev dapat menjadi masukan bagi agenda AMI.
- Kondisi berisiko atau capaian rendah dapat diprioritaskan untuk pemeriksaan lebih lanjut.
- Monev dan AMI harus dibedakan: Monev memantau/evaluasi; AMI menguji pemenuhan kriteria secara independen sesuai mekanisme audit.

Implikasi:
- Monev memerlukan jadwal, instrumen, pengumpulan data, analisis, laporan, dan tindak lanjut.
- Hasil Monev sebaiknya terhubung ke indikator yang sama dengan AMI.
- Hasil Monev dapat menjadi input RTM dan prioritas AMI.

### 4.5 Standar Mutu Penelitian

Referensi Standar Mutu Penelitian UIN SATU (dokumen lama yang dapat diakses) mencakup delapan rumpun standar:
- Hasil penelitian.
- Isi penelitian.
- Proses penelitian.
- Penilaian penelitian.
- Peneliti.
- Sarana dan prasarana penelitian.
- Pengelolaan penelitian.
- Pembiayaan penelitian.

Contoh indikator/topik mencakup keluaran penelitian, publikasi, kekayaan intelektual, pendanaan, reviewer, roadmap, pemeriksaan plagiarisme, penilaian proposal, seminar, luaran/hasil, kolaborasi, dan publikasi.

Implikasi:
- Standar Penelitian dan PkM perlu dianalisis tersendiri saat pengguna mengirim dokumen STEBIA.
- Jangan mengasumsikan semua indikator Pendidikan dapat digunakan untuk Penelitian/PkM.
- Struktur umum dokumen standar dapat memiliki kemiripan, tetapi isi, target, bukti, dan prosesnya berbeda.

---

## 5. Pelajaran dari Laporan AMI UIN SATU Tahun 2024

Sumber yang diberikan:
- [Laporan AMI 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/08/Rev.-FINAL-LAPORAN-AMI-2024-OK.pdf)

Laporan pelaksanaan AMI nyata memberi bahan untuk merancang proses dan keluaran laporan, bukan hanya pedoman.

### 5.1 Alur AMI

Alur yang terlihat dalam referensi mencakup pengisian dokumen PPEPP oleh auditee, penilaian awal oleh unsur penjaminan mutu, penilaian auditor, audit lapangan, konfirmasi, dan tindak lanjut.

Implikasi SATRIA:
- AMI bukan sekadar satu formulir yang hanya diisi auditor.
- Sistem perlu mendukung periode/siklus, program audit, penugasan auditor, auditee, pengisian awal, audit, klarifikasi/konfirmasi, dan tindak lanjut.
- Pembagian peran dan urutan tahap harus disesuaikan dengan ketentuan resmi STEBIA.

### 5.2 Instrumen audit terhubung dengan standar/indikator

Butir instrumen dapat mencakup:
- Nomor butir/kriteria mutu.
- Lingkup.
- Indikator.
- Pernyataan audit.
- Dokumen/bukti pilihan.
- Deskripsi bukti dan temuan.
- Nilai/hasil penilaian.
- RTL.
- Tenggat.
- PIC.
- Status.

Implikasi:
- Instrumen audit sebaiknya merujuk ke standar/indikator yang berlaku pada periode audit.
- Jangan membuat ulang definisi indikator pada setiap audit.
- Simpan snapshot/versi kriteria yang dipakai saat audit sehingga perubahan standar di masa depan tidak mengubah rekaman historis.

### 5.3 Temuan dan kategori penilaian

Laporan menggunakan kategori seperti Sesuai, Observer, Minor, dan Mayor beserta sistem skor/kategori hasil. Ini hanya contoh praktik UIN SATU.

Keputusan yang masih harus ditetapkan STEBIA:
- Kategori temuan dan definisinya.
- Sistem skor atau tanpa skor.
- Bobot dan cara agregasi hasil.
- Kriteria ketidaksesuaian.
- Mekanisme klarifikasi.
- Aturan independensi dan penugasan auditor.

**Jangan menyalin kategori atau formula UIN SATU sebelum disepakati dan disahkan STEBIA.**

### 5.4 Laporan AMI otomatis

SATRIA perlu dipertimbangkan untuk menghasilkan laporan dari data proses:
- Identitas periode dan program audit.
- Dasar dan ruang lingkup audit.
- Auditor dan auditee.
- Standar/instrumen yang digunakan.
- Hasil audit per prodi/unit.
- Temuan dan bukti.
- Rekap capaian/hasil audit.
- Konfirmasi dan tindak lanjut.
- Temuan audit sebelumnya.
- Permintaan tindakan korektif.
- Kesimpulan dan rekomendasi.
- Pengesahan/lampiran sesuai kebutuhan.

---

## 6. Pelajaran dari Laporan Tindak Lanjut Hasil Audit UIN SATU Tahun 2024

Sumber:
- [Laporan Tindak Lanjut Hasil Audit 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/09/laporan-tindak-lanjut-hasil-audit-2024.pdf)

Pelajaran utama:

1. Satu temuan dapat memiliki beberapa tindakan perbaikan; jangan membatasi satu temuan hanya satu kolom RTL.
2. Setiap tindakan perlu memiliki uraian, PIC, tenggat, bukti, dan status sendiri.
3. Satu temuan dapat berlaku untuk beberapa program studi/unit. Namun status penyelesaian perlu dipantau per unit agar penyelesaian satu unit tidak otomatis menutup unit lain.
4. Status seperti Open, Close, dan Reverified menjadi contoh, tetapi definisi dan transisi status harus ditetapkan STEBIA.
5. Bukti perbaikan harus dapat diajukan oleh PIC dan diverifikasi oleh pihak berwenang.
6. Riwayat perubahan, permintaan revisi bukti, verifikasi ulang, dan penutupan temuan perlu disimpan.
7. Tindak lanjut dapat berupa kegiatan, perubahan proses, pelatihan, pengadaan, atau penyusunan/revisi dokumen.

Implikasi integrasi:
- RTL yang membutuhkan penyusunan dokumen dapat dihubungkan dengan Manajemen Dokumen SPMI.
- Tindakan yang membutuhkan anggaran dapat dihubungkan dengan rencana kerja/anggaran jika kelak integrasi itu disepakati.
- Dashboard dapat menampilkan temuan terbuka, jatuh tempo, terlambat, menunggu verifikasi, dan selesai.

---

## 7. Pelajaran dari Laporan RTM UIN SATU Tahun 2024

Sumber:
- [Laporan RTM 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/07/Laporan-RTM-2024_compressed.pdf)

RTM tidak boleh dipahami hanya sebagai berita acara atau notulen. RTM adalah forum tinjauan manajemen untuk membahas data mutu, masalah strategis, dan menetapkan keputusan/perbaikan.

### 7.1 Input RTM

SATRIA sebaiknya dapat menghimpun:
- Hasil AMI dan temuan audit.
- Status tindak lanjut AMI.
- Hasil Monev.
- Capaian standar dan indikator.
- Hasil survei kepuasan.
- Permasalahan dan risiko.
- Capaian kinerja akademik/nonakademik.
- Status keputusan RTM sebelumnya.
- Isu strategis yang dimasukkan secara manual oleh pimpinan/unit, termasuk isu yang bukan temuan AMI.

**RTM tidak boleh hanya berisi daftar temuan AMI.**

### 7.2 Kelompok pembahasan

Agenda RTM harus fleksibel, dapat mencakup:
- Hasil AMI.
- Hasil Monev.
- Evaluasi pencapaian standar/indikator.
- Hasil survei.
- Permasalahan dan risiko.
- Capaian institusi dan unit.
- Tindak lanjut keputusan RTM sebelumnya.
- Isu strategis lain yang dipandang perlu pimpinan.

### 7.3 Struktur keputusan

Bedakan empat unsur:
1. Permasalahan: apa yang terjadi.
2. Akar penyebab: mengapa hal tersebut terjadi.
3. Keputusan/rekomendasi: apa yang ditetapkan pimpinan.
4. Rencana aksi: siapa melakukan apa dan kapan.

Satu keputusan RTM dapat menghasilkan beberapa rencana aksi dengan PIC, tenggat, dan bukti yang berbeda.

### 7.4 Tindak lanjut keputusan RTM

Fitur yang perlu dipertimbangkan:
- PIC dan unit penanggung jawab.
- Target/tenggat.
- Bukti pelaksanaan.
- Status dan progres.
- Hambatan.
- Verifikasi/konfirmasi.
- Riwayat perubahan.
- Pemantauan pada RTM berikutnya.

### 7.5 Generator laporan RTM

Struktur keluaran yang dapat dipertimbangkan:
- Sampul, identitas, dan pengesahan.
- Pendahuluan dan dasar pelaksanaan.
- Peserta, waktu, tempat, dan agenda.
- Materi/data yang ditinjau.
- Hasil pembahasan per bidang.
- Analisis masalah dan akar penyebab.
- Keputusan dan rekomendasi pimpinan.
- Rencana aksi, PIC, dan tenggat.
- Pemantauan tindak lanjut.
- Kesimpulan dan lampiran.

Struktur ini merupakan rancangan awal; format final mengikuti kebijakan STEBIA.

---

## 8. Hubungan proses mutu yang diharapkan

Alur konseptual yang perlu dijadikan arah pengembangan:

**Standar dan Indikator → Pelaksanaan → Evaluasi Diri/Monev → AMI → Temuan dan RTL → RTM → Keputusan dan Rencana Aksi → Pelaksanaan Perbaikan → Verifikasi → Peningkatan Mutu → Siklus PPEPP berikutnya.**

Catatan:
- Alur tidak selalu linear; Monev, evaluasi diri, dan isu strategis dapat menjadi masukan RTM tanpa harus menunggu AMI.
- RTM dapat menghasilkan keputusan strategis yang tidak berasal dari temuan audit.
- Tindak lanjut AMI dan tindak lanjut RTM sebaiknya memiliki relasi, tetapi tetap dapat dibedakan asal-usul dan otoritas keputusannya.
- Peningkatan standar harus menghasilkan versi standar baru dengan riwayat yang jelas.

---

## 9. Peta modul SATRIA yang dapat dipertimbangkan

Ini adalah kelompok kemampuan konseptual, belum keputusan menu final:

1. **Manajemen Dokumen SPMI**
   - Kategori dan keluarga dokumen.
   - Template per jenis dokumen.
   - Nomor/kode, versi, revisi, tanggal berlaku, pengesahan, arsip.
   - Relasi dokumen dengan standar, indikator, proses, dan transaksi.
   - Impor DOCX dengan ekstraksi, pratinjau, koreksi/konfirmasi, dan penyimpanan sumber asli.
   - Ekspor/cetak DOCX dan PDF.

2. **Manajemen Standar dan Indikator**
   - Standar, pernyataan isi, indikator, target, dimensi, metode, periode, PIC, bukti, pemetaan, versi.
   - Struktur dinamis dan target multi-tipe.
   - Snapshot historis.

3. **Evaluasi Diri dan Monev**
   - Jadwal, penugasan, instrumen, pengumpulan data/bukti, analisis, laporan, rekomendasi, dan pemantauan.
   - Relasi langsung dengan indikator.
   - Prioritas risiko untuk tindak lanjut/AMI.

4. **Audit Mutu Internal**
   - Siklus/program audit.
   - Penugasan auditor dan auditee.
   - Instrumen terhubung ke standar/indikator.
   - Audit dokumen dan lapangan.
   - Penilaian, bukti, temuan, klarifikasi, dan laporan.

5. **Tindak Lanjut Temuan**
   - Banyak tindakan per temuan.
   - Penanganan temuan lintas unit.
   - PIC, tenggat, bukti, verifikasi, revisi, status, dan riwayat.
   - Hubungan ke dokumen atau program perbaikan.

6. **Rapat Tinjauan Manajemen**
   - Agenda dan peserta.
   - Input dari AMI, Monev, indikator, survei, dan isu strategis.
   - Analisis, akar penyebab, keputusan, rekomendasi.
   - Rencana aksi dan pemantauan.
   - Laporan RTM.

7. **Peningkatan Mutu**
   - Tindakan koreksi/korektif dan peningkatan.
   - Perubahan standar/indikator.
   - Pemantauan efektivitas tindakan.
   - Riwayat peningkatan.

8. **Dashboard dan Pelaporan**
   - Capaian indikator.
   - Hasil evaluasi/Monev.
   - Temuan AMI menurut unit/kategori/status.
   - RTL terlambat/terbuka/menunggu verifikasi.
   - Status keputusan RTM.
   - Laporan periodik dan ekspor.

9. **Integrasi Data Operasional** (bertahap)
   - Akademik, SDM, penelitian/PkM, keuangan, sarana-prasarana, survei, dan sistem lain.
   - Validasi oleh pemilik data tetap diperlukan.

---

## 10. Prinsip desain data dan workflow yang harus dijaga

- Satu indikator didefinisikan satu kali dan digunakan bersama oleh Evaluasi, Monev, AMI, dan RTM.
- Target, metode, satuan, dimensi, periode, serta bukti tidak boleh dipaksa menjadi satu kolom teks jika membutuhkan struktur.
- Simpan versi standar dan indikator yang berlaku ketika evaluasi/audit dilakukan.
- Satu temuan dapat memiliki banyak RTL/tindakan.
- Satu temuan lintas unit memiliki status tindak lanjut per unit.
- Satu keputusan RTM dapat menghasilkan banyak rencana aksi.
- Pisahkan status temuan, status tindakan, status verifikasi, dan status keputusan jika maknanya berbeda.
- Simpan catatan siapa mengubah status, kapan, dan alasannya.
- Berkas bukti harus memiliki relasi jelas ke periode, unit, indikator/temuan/aksi, dan pengunggah.
- Template dokumen harus terpisah per jenis dokumen.
- Sistem perlu mendukung pengesahan dan persetujuan sesuai kewenangan yang disahkan STEBIA.
- Hindari hard-code kategori penilaian, formula skor, tahap workflow, dan struktur organisasi sebelum aturan internal diputuskan.

---

## 11. Prioritas kerja yang disarankan (belum final)

Urutan ini adalah rekomendasi awal untuk dibahas, bukan komitmen implementasi:

1. Inventarisasi seluruh dokumen SPMI STEBIA dan aturan yang sudah berlaku.
2. Sepakati keluarga dokumen, kode, metadata, versi, pengesahan, dan template per jenis dokumen.
3. Finalisasi model Standar dan Indikator, termasuk target multi-tipe dan pemetaan.
4. Rancang evaluasi diri/Monev dan bukti dukung.
5. Rancang proses AMI dan kategori hasil berdasarkan keputusan STEBIA.
6. Rancang RTL, verifikasi, dan penanganan temuan lintas unit.
7. Rancang RTM dan keputusan/rencana aksi.
8. Rancang peningkatan mutu dan perubahan versi standar.
9. Bangun generator dokumen/laporan.
10. Integrasi data operasional dan dashboard lanjutan.

Jangan melakukan perubahan database, migrasi, atau implementasi kode berdasarkan catatan ini saja. Setiap tahap harus dibahas, disepakati, lalu direncanakan implementasinya.

---

## 12. Daftar referensi yang telah dibagikan

### A. Repositori contoh dokumen STEBIA
- [Repositori docspmi STEBIA](https://github.com/stebialrosyid/docspmi)
- [Contoh Kebijakan SPMI](https://github.com/stebialrosyid/docspmi/blob/main/1.%20Kebijakan%20SPMI%20sudah.docx)

Catatan: pengguna menyampaikan bahwa repositori memuat dua dokumen contoh awal dan kemudian membagikan delapan Standar Pendidikan A–H dalam percakapan. Semua delapan standar pendidikan sudah dibahas.

### B. Referensi UIN SATU yang dibagikan

1. [Kebijakan Mutu Universitas (PDF, 2026)](https://lpm.uinsatu.ac.id/wp-content/uploads/2026/10/1.-KM-Universitas.pdf)
2. [Pedoman Penerapan PPEPP (PDF, 2026)](https://lpm.uinsatu.ac.id/wp-content/uploads/2026/09/Pedoman-Penerapan-PPEPP-2026_final.pdf)
3. [Google Drive — referensi dokumen 3](https://drive.google.com/file/d/1wQ_4DaYZBk0ODzxd2tqwRpG8Nq-TstCW/view)
4. [Tata Cara Pendokumentasian SPMI (PDF, 2026)](https://lpm.uinsatu.ac.id/wp-content/uploads/2026/09/Tata-Cara-Pendakumentasian-SPMI-final.pdf)
5. [Standar Mutu yang Melampaui SN Dikti (PDF, 2026)](https://lpm.uinsatu.ac.id/wp-content/uploads/2026/10/5.-Standar-Mutu-Yang-Melampaui-SN-DIKTI-FINAL.pdf)
6. [Google Drive — referensi dokumen 6](https://drive.google.com/file/d/1YXXbGFP9ygT2Z6USGCPcKc-zB9AGYDt0/view)
7. [Google Drive — referensi dokumen 7](https://drive.google.com/file/d/1Js-k_36PjqAYbyGCVwMI27Q0NPPV3lG0/view)
8. [Laporan AMI 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/08/Rev.-FINAL-LAPORAN-AMI-2024-OK.pdf)
9. [Laporan Tindak Lanjut Hasil Audit 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/09/laporan-tindak-lanjut-hasil-audit-2024.pdf)
10. [Laporan RTM 2024](https://lpm.uinsatu.ac.id/wp-content/uploads/2025/07/Laporan-RTM-2024_compressed.pdf)

### C. Keterbatasan akses dan validasi sumber

- Katalog dokumen SPMI UIN SATU dapat ditemukan pada [halaman dokumen SPMI](https://lpm.uinsatu.ac.id/dokumen-spmi/).
- Beberapa dokumen UIN SATU versi lama yang dapat diakses dan dipelajari: Standar Mutu Penelitian, Manual Mutu, Formulir Mutu, dan Pedoman Monitoring dan Evaluasi.
- Pada sesi kajian sebelumnya, empat PDF UIN SATU tahun 2026 tidak dapat dibaca oleh pembaca web yang tersedia.
- Tiga tautan Google Drive tidak dapat dibaca melalui konektor yang tersedia pada sesi kajian sebelumnya.
- Karena itu, isi dokumen 2026 dan tiga file Drive belum boleh dianggap sudah dianalisis secara penuh. Perlu diunggah langsung oleh pengguna agar dapat diperiksa.
- Laporan AMI 2024, laporan tindak lanjut audit 2024, dan laporan RTM 2024 telah digunakan sebagai referensi kajian dalam percakapan. Saat analisis rinci lanjutan diperlukan, periksa kembali dokumen sumber dan jangan mengandalkan ringkasan semata.
- Referensi UIN SATU adalah contoh praktik institusi lain; seluruh aturan dan format tetap perlu diverifikasi terhadap kebutuhan dan keputusan STEBIA.

---

## 13. Hal yang perlu diminta/dibahas berikutnya

Saat pengguna mengirim dokumen berikutnya:
- Analisis dokumen secara spesifik.
- Catat bagian yang dapat menjadi referensi dokumen, master data, workflow, transaksi, atau laporan.
- Bedakan praktik yang layak ditiru, perlu dimodifikasi, dan tidak relevan.
- Jangan mengasumsikan aturan internal STEBIA dari contoh UIN SATU.

Dokumen STEBIA yang masih ditunggu/dapat memperkaya kajian:
- Standar Penelitian.
- Standar Pengabdian kepada Masyarakat.
- Dokumen Kebijakan, Manual, SOP, Formulir, Instrumen, dan pedoman internal lain yang belum dianalisis lengkap.
- Aturan resmi STEBIA tentang struktur organisasi mutu, kewenangan, siklus PPEPP, kategori AMI, RTM, dan pengesahan dokumen.

Sebelum desain final, sepakati:
1. Jenis dan hierarki dokumen SPMI STEBIA.
2. Format/templat resmi per jenis dokumen.
3. Struktur standar, indikator, target, pemetaan, dan versi.
4. Peran dan kewenangan setiap aktor.
5. Tahapan dan aturan evaluasi diri/Monev/AMI/RTM.
6. Kategori temuan, penilaian, dan verifikasi.
7. Mekanisme tindak lanjut dan peningkatan mutu.
8. Bentuk laporan resmi dan pengesahannya.

---

## 14. Pengingat untuk sesi pengembangan berikutnya

- Repositori aplikasi utama: [stebialrosyid/simutu](https://github.com/stebialrosyid/simutu).
- Repositori dokumen contoh: [stebialrosyid/docspmi](https://github.com/stebialrosyid/docspmi).
- Nama produk yang digunakan: **SATRIA**.
- Jangan mengubah kode, database, atau melakukan migrasi sebelum desain yang relevan disepakati.
- Catatan ini adalah dokumen hidup. Perbarui ketika ada dokumen baru, keputusan baru, atau perubahan rancangan yang telah disepakati.
