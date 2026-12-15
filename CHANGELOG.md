# Sürüm notları — PHP SDK

## 0.9.2 — 2026-12-15
- `siparis()`: `musteri_ad`, `musteri_iletisim`, `sifre_goster`; verilirse yanıtta müşteriye gönderilecek `musteri_sayfasi` bağlantısı döner.
- Sipariş ve hizmet yanıtlarında `kurulum_durumu`: `onay_bekliyor`, `kuruluyor`, `kuruldu`, `gecikti`, `elle_kurulum`, `reddedildi`, `iptal`.

## 0.9.1 — 2026-12-12
- `vmDurum($hizmetId)`: DiyoVM güç, uptime, CPU/RAM/disk.
- `olaylar($sonra, $limit)`: webhook kuramayanlar için olay akışı.
- `Webhook::dogrula()` ve `Webhook::gecerliMi()`.
- Ürün ve hizmet yanıtlarında `hat`, `kurulum`, `panel_adresi` alanları.
- `vm_hatasi` geçici hata sayılır; `vm` durum okuması yeniden denenir.
- Composer paket adı `ceajans/verisunucu-bayi-php`.

## 0.9.0 — 2026-12-11
- İlk beta: tüm API eylemleri, `ApiHatasi`, geçici hatada yeniden deneme, otomatik `istek_no`.
