# Sürüm notları — PHP SDK

## 0.9.1 — 2026-12-12
- `vmDurum($hizmetId)`: DiyoVM güç, uptime, CPU/RAM/disk.
- `olaylar($sonra, $limit)`: webhook kuramayanlar için olay akışı.
- `Webhook::dogrula()` ve `Webhook::gecerliMi()`.
- Ürün ve hizmet yanıtlarında `hat`, `kurulum`, `panel_adresi` alanları.
- `vm_hatasi` geçici hata sayılır; `vm` durum okuması yeniden denenir.
- Composer paket adı `ceajans/verisunucu-bayi-php`.

## 0.9.0 — 2026-12-11
- İlk beta: tüm API eylemleri, `ApiHatasi`, geçici hatada yeniden deneme, otomatik `istek_no`.
