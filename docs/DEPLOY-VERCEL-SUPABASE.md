# Panduan Deploy RimbaRent di Vercel + Supabase (Gratis)

Project ini sudah disiapkan agar tetap bisa berjalan di **MySQL lokal** sekaligus siap deploy gratis di **Vercel (`vercel-php`) + Supabase (PostgreSQL & Supabase Storage)**.

## 1. Siapkan Database di Supabase
1. Buat project baru (gratis) di [Supabase](https://supabase.com).
2. Buka menu **SQL Editor** → salin seluruh isi [database/supabase_postgres.sql](file:///d:/rental-alat/database/supabase_postgres.sql) → klik **Run**.  
   Script ini membuat 6 tabel (`users`, `kategori`, `alat`, `penyewaan`, `penyewaan_detail`, `sessions`) beserta data awal (akun demo, kategori, alat, dan contoh transaksi).
3. Buka **Project Settings → Database → Connection string → URI**, pilih tab **Transaction pooler** (port `6543`) agar kompatibel dengan serverless IPv4 Vercel, lalu salin URI-nya:
   ```text
   postgresql://postgres.<PROJECT_REF>:<PASSWORD>@aws-0-<REGION>.pooler.supabase.com:6543/postgres
   ```

## 2. Siapkan Storage Upload Gambar di Supabase (untuk upload foto di Admin)
1. Buka menu **Storage** di Supabase → **New bucket**.
2. Beri nama bucket: `rimbarent` dan centang **Public bucket**.
3. Buka **Project Settings → API** dan catat:
   - **Project URL** (`SUPABASE_URL`, contoh `https://xxxx.supabase.co`)
   - **service_role secret key** (`SUPABASE_SERVICE_ROLE_KEY`)

> Jika bucket Storage belum dibuat, aplikasi tetap berjalan menggunakan URL gambar eksternal pada form alat/kategori, sedangkan upload file dari komputer membutuhkan `SUPABASE_URL` dan `SUPABASE_SERVICE_ROLE_KEY`.

## 3. Deploy ke Vercel
1. Push repository ini ke GitHub/GitLab/Bitbucket.
2. Buka [Vercel](https://vercel.com) → **Add New Project** → pilih repository `rental-alat`.
3. Pada bagian **Environment Variables**, tambahkan:
   - `DATABASE_URL` = connection string Transaction Pooler dari Supabase (tambahkan `?sslmode=require` di akhir jika belum ada)
   - `DB_SESSION` = `1`
   - `SUPABASE_URL` = URL project Supabase Anda
   - `SUPABASE_SERVICE_ROLE_KEY` = service_role key Supabase Anda
   - `SUPABASE_STORAGE_BUCKET` = `rimbarent`
4. Klik **Deploy**. Vercel akan membaca [vercel.json](file:///d:/rental-alat/vercel.json) dan menjalankan seluruh halaman melalui [api/index.php](file:///d:/rental-alat/api/index.php).

## Akun Demo Awal
- **Admin**: `admin@gmail.com` / `admin123`
- **Penyewa**: `rayhan@gmail.com` / `rayhanganteng123`
