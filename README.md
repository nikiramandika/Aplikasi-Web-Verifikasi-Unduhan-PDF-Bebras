# 🔐 Aplikasi Web Verifikasi PDF Bebras Challenge 2025

Aplikasi web dengan sistem verifikasi kode 4 digit untuk mengunduh PDF daftar peserta Bebras Challenge 2025.

## 🎯 Konteks Challenge

Ini adalah hasil **Tugas Analisis Keamanan Web** dari mata kuliah **Manajemen Keamanan Siber**. Proyek ini merupakan implementasi mitigasi kerentanan keamanan pada aplikasi web verifikasi PDF.

**👤 Nama**: Muhammad Niki Ramandika
**🆔 NIM**: 231402097

## 🚀 Quick Start

1. **Clone & Setup**
   ```bash
   git clone <repository-url>
   cd bebras-pdf-downloader
   mkdir pdf_files  # Upload PDF files here
   ```

2. **Access**
   - Buka `index.php` di browser
   - Masukkan kode 4 digit untuk verifikasi
   - Download PDF setelah verifikasi berhasil

## 🏗️ Struktur

```
├── index.php              # Main application (server-side verification)
├── data_public.json       # School data (public)
├── secure_data/           # 🔒 Protected folder
    ├── codes.json         # Verification codes (private)
    └── .htaccess          # Security config
```

## 🛡️ Perbaikan Keamanan

- ✅ **Server-Side Verification**: Anti bypass client-side
- ✅ **Rate Limiting**: Max 5 attempts/15 menit
- ✅ **Data Separation**: Secure vs public data
- ✅ **Path Protection**: Anti traversal attacks


---

**Dibuat untuk Tugas Manajemen Keamanan Siber - Universitas Sumatera Utara**