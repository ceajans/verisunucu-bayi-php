# Verisunucu Bayi — PHP SDK

[![Lisans: MIT](https://img.shields.io/badge/lisans-MIT-1d4ed8)](LICENSE)
![Sürüm 0.9.2](https://img.shields.io/badge/s%C3%BCr%C3%BCm-0.9.2-334155)
![Durum: Beta](https://img.shields.io/badge/durum-beta-f59e0b)
![PHP 7.2+](https://img.shields.io/badge/PHP-7.2%2B-334155)
![Bağımlılık: yok](https://img.shields.io/badge/ba%C4%9F%C4%B1ml%C4%B1l%C4%B1k-yok-0f7a4f)

**[Verisunucu.net](https://verisunucu.net) Bayi API'si için bağımlılıksız PHP istemcisi.** Kendi sitenizden, panelinizden ya da
Discord/Telegram botunuzdan [oyun sunucusu](https://verisunucu.net/oyun-sunucusu), [Minecraft sunucusu](https://verisunucu.net/minecraft-sunucu-kirala),
[VDS](https://verisunucu.net/vds-satin-al), [lifetime VPS](https://verisunucu.net/lifetime-vps),
[fiziksel sunucu](https://verisunucu.net/fiziksel-sunucu-kiralama) ve [hosting](https://verisunucu.net/hosting) siparişi verin, hizmetleri yönetin,
DiyoVM sunucu durumunu ve uptime bilgisini okuyun, webhook imzalarını doğrulayın. Sipariş bayi bakiyenizden ödenir.

Geliştirici: **[CEAjans](https://cea.net.tr)** — Çetin Kurt · [Verisunucu Bayi Programı](https://verisunucu.net/bayi-programi) üyeleri için ·
Laravel kullanıyorsanız: [verisunucu-bayi-laravel](https://github.com/ceajans/verisunucu-bayi-laravel)

<details>
<summary><b>English</b></summary>

Dependency-free PHP client (PHP 7.2+, curl) for the [Verisunucu.net](https://verisunucu.net) reseller API: balance, products and prices,
orders with idempotency keys, service lifecycle, cPanel/Plesk SSO, DiyoVM power actions and live status, event feed and webhook signature
verification. Developed by [CEAjans](https://cea.net.tr). MIT licensed.
</details>

## Gereksinimler
- PHP 7.2 ya da üstü, `curl` ve `json` eklentileri
- Aktif bayilik, Bayi Paneli > **API & Erişim**'de oluşturulmuş anahtar (`vsb_...`)
- Sipariş ve işlemler için bakiye (bakiye yokken yalnız `bakiye()` çalışır)

## Kurulum
**Composer ile (GitHub'dan):**

```bash
composer config repositories.verisunucu-bayi-php vcs https://github.com/ceajans/verisunucu-bayi-php
composer require "ceajans/verisunucu-bayi-php:^0.9@beta"
```

**Composer ile (Bayi Paneli'nden indirilen zip):** klasörü projenize koyun (ör. `paketler/verisunucu-bayi-php`), sonra:

```bash
composer config repositories.verisunucu-bayi path paketler/verisunucu-bayi-php
composer require "ceajans/verisunucu-bayi-php:^0.9@beta"
```

**Composer olmadan:** `require __DIR__ . '/verisunucu-bayi-php/yukle.php';`

## Kullanım
```php
use Verisunucu\Bayi\Istemci;
use Verisunucu\Bayi\ApiHatasi;

$bayi = new Istemci(getenv('VS_BAYI_ANAHTAR'));   // anahtarı koda yazmayın

$bakiye   = $bayi->bakiye();                      // bakiye, para_birimi, seviye, indirim_yuzde, araclar_acik
$urunler  = $bayi->urunler();                     // pid, ad, grup, donguler[monthly => [fiyat, liste, kurulum]]
$secenek  = $bayi->secenekler(12);                // yapılandırma seçenekleri (RAM, disk, işletim sistemi ...)

try {
    $s = $bayi->siparis(12, 'monthly', [
        'alan_adi'   => 'musteri.com',
        'secenekler' => [45 => 210],              // seçenek id => alt seçenek id / adet / 0-1
        'istek_no'   => 'site-siparis-1842',      // kendi sipariş numaranız
    ]);
    echo $s['hizmet_id'];
} catch (ApiHatasi $e) {
    if ($e->bakiyeSorunuMu()) { /* bakiye yükleyin */ }
    echo $e->getHataKodu() . ': ' . $e->getMessage();
}

$bayi->hizmetler();                    // liste
$bayi->hizmet(4321);                   // ayrıntı: durum, ip, ek_ipler, kullanici, sonraki_odeme
$bayi->askiyaAl(4321, 'Ödeme gecikti');
$bayi->askidanCikar(4321);             // yalnız sizin askıya aldığınız hizmet
$bayi->iptal(4321, 'Müşteri ayrıldı'); // dönem sonunda
$bayi->panelGiris(4321);               // cPanel/Plesk tek kullanımlık giriş adresi
$bayi->vm(4321, 'yeniden');            // baslat | durdur | yeniden (DiyoVM)
$bayi->vmDurum(4321);                  // guc, uptime, cpu_yuzde, ram_yuzde, disk_yuzde, ip ... (DiyoVM)

// Olay akışı (webhook kuramıyorsanız): son okuduğunuz numarayı saklayın
$sonuc = $bayi->olaylar($sonOlayNo);   // ['olaylar' => [...], 'son' => 812]
foreach ($sonuc['olaylar'] as $o) { /* $o['olay'] === 'hizmet.kuruldu' ... */ }
$sonOlayNo = $sonuc['son'];
```

## Webhook
Bayi Paneli > **Webhook & Olaylar**'da HTTPS adresinizi tanımlayın; imza anahtarı (`whsec_...`) bir kez gösterilir.

```php
use Verisunucu\Bayi\Webhook;

try {
    $olay = Webhook::dogrula(file_get_contents('php://input'), $_SERVER['HTTP_X_VERISUNUCU_IMZA'] ?? '', getenv('VS_BAYI_WEBHOOK_GIZLI'));
} catch (\UnexpectedValueException $e) {
    http_response_code(400);
    exit;
}
// $olay['id'] daha önce işlendiyse atlayın: yanıt gelmezse aynı olay yeniden gönderilir
switch ($olay['olay']) {
    case 'hizmet.kuruldu':       /* $olay['veri']['hizmet']['ip'] */ break;
    case 'hizmet.askiya_alindi': /* ... */ break;
}
http_response_code(200);   // 6 saniye içinde 2xx dönün; uzun işi kuyruğa atın
```

Olaylar: `siparis.olusturuldu`, `hizmet.kuruldu`, `hizmet.askiya_alindi`, `hizmet.askidan_cikarildi`, `hizmet.sonlandirildi`, `hizmet.yenilendi`,
`hizmet.paket_degisti`, `bakiye.dusuk`.

## Güvenlik
- Anahtar yalnız `X-Bayi-Anahtar` başlığında gider; hata mesajlarına ve `var_dump` çıktısına yazılmaz.
- Yalnız HTTPS, sertifika doğrulaması açık, yönlendirme izlenmez.
- Anahtarı `.env`/ortam değişkeninde tutun; Bayi Paneli'nde **IP izin listesi**ne sunucu IP'nizi ekleyin.
- Anahtar sızarsa Bayi Paneli > API & Erişim > **Anahtarı yenile**: eski anahtar hemen çalışmaz.

## Yeniden deneme ve çift sipariş
- Bağlantı hatası, 429 ve 502–504'te okuma eylemleri 2 kez yeniden denenir.
- Sipariş her zaman `istek_no` ile gider. Aynı `istek_no` ile gelen ikinci istek yeni sipariş açmaz, ilk siparişin bilgisini `"tekrar": true` ile döner.

## Hata kodları
`anahtar` (401), `ip` (403), `hesap` (403), `bakiye_yok` (402), `bakiye_yetersiz` (402), `sinir` / `cok_deneme` (429), `urun_yok`, `dongu_yok`,
`alan_gecersiz`, `hostname_gecersiz`, `secenek_gecersiz`, `istek_no`, `mesgul`, `hizmet_yok`, `durum`, `yetki`, `desteklenmiyor`, `hazir_degil`, `vm_hatasi`,
`islem_hatasi`, `baglanti` (SDK: ağ hatası).

Tam belge: Bayi Paneli > Entegrasyon > API Belgeleri ya da [GitHub'da API.md](https://github.com/ceajans/verisunucu-bayi-entegrasyon/blob/main/docs/API.md).

---

## Verisunucu Bayi Entegrasyon Kiti

Kit beş ayrı depodan oluşur; ihtiyacınız olanı kurun:

| Depo | Ne için | Sürüm |
|---|---|---|
| [verisunucu-bayi-entegrasyon](https://github.com/ceajans/verisunucu-bayi-entegrasyon) | Başlangıç noktası: API belgeleri, webhook, uptime izleme | — |
| [verisunucu-bayi-whmcs](https://github.com/ceajans/verisunucu-bayi-whmcs) | WHMCS sunucu modülü | 1.4.0 |
| [verisunucu-bayi-wisecp](https://github.com/ceajans/verisunucu-bayi-wisecp) | WiseCP 3.x / 5.0 sunucu modülü | 0.9.1 |
| [verisunucu-bayi-php](https://github.com/ceajans/verisunucu-bayi-php) | Bağımlılıksız PHP SDK | 0.9.2 |
| [verisunucu-bayi-laravel](https://github.com/ceajans/verisunucu-bayi-laravel) | Laravel 8–12 paketi | 0.9.2 |

## Verisunucu.net hakkında

[Verisunucu.net](https://verisunucu.net); [oyun sunucusu](https://verisunucu.net/oyun-sunucusu),
[Minecraft sunucu kiralama](https://verisunucu.net/minecraft-sunucu-kirala), [VDS sunucu](https://verisunucu.net/vds-satin-al),
[lifetime oyun sunucusu](https://verisunucu.net/lifetime-oyunserver), [lifetime VPS](https://verisunucu.net/lifetime-vps),
[lifetime hosting](https://verisunucu.net/lifetime-hosting), [fiziksel sunucu kiralama](https://verisunucu.net/fiziksel-sunucu-kiralama),
[web hosting](https://verisunucu.net/hosting) ve [reseller hosting](https://verisunucu.net/reseller-hosting-satin-al) hizmetleri sunan bir
altyapı sağlayıcısıdır. Bu kit, [Verisunucu Bayi Programı](https://verisunucu.net/bayi-programi) üyelerinin (Standart, Premium, Gold, Extreme,
Diamond) bu ürünleri kendi markalarıyla, kendi sitelerinden ve panellerinden satabilmesi için hazırlandı.

- Bayi olmak: [verisunucu.net/bayi-programi](https://verisunucu.net/bayi-programi)
- Bayi Paneli: [musteri.verisunucu.net/bayi](https://musteri.verisunucu.net/bayi/)
- Kurumsal: [verisunucu.net/hakkimizda](https://verisunucu.net/hakkimizda)

## Geliştirici

**[CEA — CEAjans](https://cea.net.tr)** · Çetin Kurt

Kurumsal web sitesi, e-ticaret altyapısı, özel yazılım, sosyal medya ve SEO hizmetleri veren dijital çözüm ajansı.
Bu kit CEAjans tarafından geliştirilir ve açık kaynak olarak bakımı yapılır.

| | |
|---|---|
| Web | [cea.net.tr](https://cea.net.tr) · [ceajans.com](https://ceajans.com) |
| GitHub | [github.com/ceajans](https://github.com/ceajans) |
| Telefon / WhatsApp | +90 541 139 32 97 |

Özel entegrasyon, kurulum desteği ya da size özel modül için [CEAjans](https://cea.net.tr) ile iletişime geçin.
Bayilik, bakiye ve hizmet sorunları için [Bayi Paneli](https://musteri.verisunucu.net/bayi/) > Destek Talepleri'ni kullanın.

## Lisans

[MIT](LICENSE) © 2026 [CEAjans](https://cea.net.tr) — Çetin Kurt. Kodu kullanabilir, değiştirebilir ve dağıtabilirsiniz; telif ve lisans
metnini korumanız yeterlidir. "Verisunucu" adı ve logosu [Verisunucu.net](https://verisunucu.net)'e aittir.
