# Web — Landing Page Exam Browser CBT

Halaman web statis (HTML + CSS + JavaScript murni, tanpa dependensi/build step)
sebagai landing page untuk proyek Exam Browser CBT Mas Al-Washliyah Stabat.

## Fitur halaman

- Hero dengan device mockup interaktif (efek tilt 3D mengikuti kursor)
- Toggle tema gelap/terang yang tersimpan di `localStorage`
- Animasi reveal saat scroll (IntersectionObserver)
- Penghitung statistik beranimasi
- Marquee, grid fitur, langkah pemasangan, dan FAQ accordion
- Navigasi responsif dengan menu hamburger di layar kecil
- Menghormati `prefers-reduced-motion`

## Menjalankan

Buka langsung `index.html` di browser, atau jalankan server statis:

```bash
cd web
python3 -m http.server 8000
# buka http://localhost:8000
```

## Struktur

| File         | Isi                                  |
|--------------|--------------------------------------|
| `index.html` | Markup halaman                       |
| `styles.css` | Styling, tema, animasi, responsif    |
| `script.js`  | Interaksi: tema, scroll, counter, dll |
