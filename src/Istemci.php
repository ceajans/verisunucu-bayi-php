<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */

namespace Verisunucu\Bayi;

/**
 * Verisunucu Bayi API istemcisi (PHP 7.2+, ext-curl, ext-json). BETA.
 *
 *   $bayi = new \Verisunucu\Bayi\Istemci(getenv('VS_BAYI_ANAHTAR'));
 *   $bakiye = $bayi->bakiye();                       // ['bakiye' => 1250.5, 'para_birimi' => 'TRY', 'seviye' => 'Gold', ...]
 *   $s = $bayi->siparis(12, 'monthly', ['alan_adi' => 'musteri.com']);   // ['hizmet_id' => 4321, ...]
 *
 * Güvenlik:
 *  - Anahtar yalnız "X-Bayi-Anahtar" başlığında gider; adrese, gövdeye, günlüğe, hata mesajına yazılmaz. var_dump/print_r anahtarı göstermez.
 *  - Yalnız HTTPS; sertifika doğrulaması kapatılamaz; yönlendirme izlenmez (anahtar başka adrese taşınmaz).
 *  - Sipariş her zaman bir istek_no ile gider: ağ hatasında aynı istek_no ile yeniden denenir, API ikinci sipariş açmaz.
 *
 * 0.9.1 (12.12.2026): vmDurum() (DiyoVM güç, uptime, CPU/RAM/disk), olaylar() (webhook'un çekme karşılığı), Webhook::dogrula().
 */
final class Istemci
{
    const SURUM = '0.9.2-beta';
    const VARSAYILAN_ADRES = 'https://musteri.verisunucu.net/modules/addons/vs_bayilik/api.php';
    const DONGULER = ['monthly', 'quarterly', 'semiannually', 'annually', 'biennially', 'triennially', 'onetime'];

    /** Yeniden denenebilen okuma eylemleri */
    const OKUMA = ['bakiye', 'urunler', 'secenekler', 'hizmetler', 'hizmet', 'olaylar'];

    private $anahtar;
    private $adres;
    private $zamanAsimi;
    private $baglantiZamanAsimi;
    private $deneme;

    /**
     * @param string $anahtar Bayi Paneli > API & Erişim'de oluşturulan anahtar (vsb_...)
     * @param array  $ayarlar zaman_asimi (sn, 60), baglanti_zaman_asimi (sn, 10), deneme (geçici hatada yeniden deneme, 2), adres (yalnız test)
     */
    public function __construct($anahtar, array $ayarlar = [])
    {
        if (!extension_loaded('curl') || !extension_loaded('json')) {
            throw new \RuntimeException('Verisunucu Bayi istemcisi için PHP curl ve json eklentileri gerekli.');
        }
        $anahtar = trim((string) $anahtar);
        if (!preg_match('/^vsb_[a-f0-9]{40}$/', $anahtar)) {
            throw new \InvalidArgumentException('API anahtarı geçersiz: "vsb_" ile başlayan 44 karakterlik anahtarı Bayi Paneli > API & Erişim\'den alın.');
        }
        $adres = isset($ayarlar['adres']) ? trim((string) $ayarlar['adres']) : self::VARSAYILAN_ADRES;
        $p = parse_url($adres);
        $yerel = isset($p['host']) && in_array(strtolower($p['host']), ['localhost', '127.0.0.1', '::1'], true);
        if (!isset($p['scheme'], $p['host']) || (strtolower($p['scheme']) !== 'https' && !(strtolower($p['scheme']) === 'http' && $yerel)) || isset($p['user']) || isset($p['pass'])) {
            throw new \InvalidArgumentException('API adresi https:// ile başlamalı.');
        }
        $this->anahtar = $anahtar;
        $this->adres = $adres;
        $this->zamanAsimi = max(5, min(300, (int) ($ayarlar['zaman_asimi'] ?? 60)));
        $this->baglantiZamanAsimi = max(2, min(60, (int) ($ayarlar['baglanti_zaman_asimi'] ?? 10)));
        $this->deneme = max(0, min(5, (int) ($ayarlar['deneme'] ?? 2)));
    }

    /** var_dump / print_r çıktısında anahtar görünmez */
    public function __debugInfo()
    {
        return ['adres' => $this->adres, 'anahtar' => substr($this->anahtar, 0, 8) . '…', 'surum' => self::SURUM];
    }

    /** Bakiye, para birimi, seviye, indirim ve araçların açık olup olmadığı (bakiye yokken de çalışır) */
    public function bakiye()
    {
        return $this->istek('bakiye');
    }

    /**
     * Sipariş verilebilir ürünler: pid, ad, grup, modul, donguler[dongu => fiyat, liste, kurulum] (bayi indirimli, KDV hariç),
     * hat (oyun, lifetime, vds, fiziksel, hosting), kurulum (otomatik | elle), secenek_var
     */
    public function urunler()
    {
        return $this->istek('urunler')['urunler'] ?? [];
    }

    /** Ürünün yapılandırma seçenekleri ve bayi fiyatları (siparişte secenekler için id'ler) */
    public function secenekler($pid)
    {
        return $this->istek('secenekler', ['pid' => (int) $pid])['secenekler'] ?? [];
    }

    /** Bekleyen, aktif ve askıdaki hizmetler (en çok 500) */
    public function hizmetler()
    {
        return $this->istek('hizmetler')['hizmetler'] ?? [];
    }

    /** Tek hizmet: durum, IP, ek IP'ler, kullanıcı adı, vade, hat, panel_adresi (oyun/lifetime paneli), kurulum */
    public function hizmet($hizmetId)
    {
        return $this->istek('hizmet', ['hizmet_id' => (int) $hizmetId])['hizmet'] ?? [];
    }

    /**
     * Bakiyeden ödenen sipariş. $ek: alan_adi, hostname, secenekler ([seçenek id => değer]), istek_no, musteri_ad, musteri_iletisim, sifre_goster.
     * musteri_ad ya da musteri_iletisim verirseniz hizmete girişsiz bir müşteri sayfası açılır; yanıtta "musteri_sayfasi" bağlantısı döner.
     * Yanıttaki "kurulum_durumu": onay_bekliyor, kuruluyor, kuruldu, gecikti, elle_kurulum (sonra hizmet() ile izleyin).
     * istek_no vermezseniz bir tane üretilir; kendi sisteminizdeki sipariş/hizmet numaranızı vermeniz önerilir
     * (ör. "site-siparis-1842"): aynı numarayla gelen ikinci istek yeni sipariş açmaz, ilkinin bilgisini döner ("tekrar": true).
     *
     * @return array siparis_id, fatura_id, hizmet_id, tutar, mesaj
     */
    public function siparis($pid, $dongu = 'monthly', array $ek = [])
    {
        $dongu = (string) $dongu;
        if (!in_array($dongu, self::DONGULER, true)) {
            throw new \InvalidArgumentException('Geçersiz ödeme dönemi: ' . implode(', ', self::DONGULER));
        }
        $veri = ['pid' => (int) $pid, 'dongu' => $dongu];
        foreach (['alan_adi', 'hostname', 'musteri_ad', 'musteri_iletisim'] as $a) {
            if (isset($ek[$a]) && (string) $ek[$a] !== '') {
                $veri[$a] = (string) $ek[$a];
            }
        }
        if (isset($ek['sifre_goster'])) {
            $veri['sifre_goster'] = $ek['sifre_goster'] ? '1' : '0';
        }
        if (!empty($ek['secenekler'])) {
            $veri['secenekler'] = json_encode((array) $ek['secenekler']);
        }
        $veri['istek_no'] = isset($ek['istek_no']) && (string) $ek['istek_no'] !== '' ? (string) $ek['istek_no'] : 'sdk-' . bin2hex(random_bytes(12));
        if (!preg_match('/^[A-Za-z0-9._:-]{1,64}$/', $veri['istek_no'])) {
            throw new \InvalidArgumentException('istek_no en çok 64 karakter olabilir: harf, rakam, nokta, tire, alt çizgi, iki nokta.');
        }
        return $this->istek('siparis', $veri);
    }

    /** Hizmeti askıya alır (neden bayi notu olarak saklanır) */
    public function askiyaAl($hizmetId, $neden = '')
    {
        return $this->istek('askiya_al', ['hizmet_id' => (int) $hizmetId, 'neden' => (string) $neden]);
    }

    /** Yalnız sizin askıya aldığınız hizmeti açar */
    public function askidanCikar($hizmetId)
    {
        return $this->istek('askidan_cikar', ['hizmet_id' => (int) $hizmetId]);
    }

    /** Dönem sonunda iptal talebi */
    public function iptal($hizmetId, $neden = '')
    {
        return $this->istek('iptal', ['hizmet_id' => (int) $hizmetId, 'neden' => (string) $neden]);
    }

    /** cPanel/Plesk tek kullanımlık giriş adresi */
    public function panelGiris($hizmetId)
    {
        return (string) ($this->istek('cpanel_giris', ['hizmet_id' => (int) $hizmetId])['url'] ?? '');
    }

    /** DiyoVM güç komutu: baslat, durdur, yeniden */
    public function vm($hizmetId, $islem)
    {
        if (!in_array($islem, ['baslat', 'durdur', 'yeniden'], true)) {
            throw new \InvalidArgumentException('VM işlemi baslat, durdur ya da yeniden olmalı.');
        }
        return $this->istek('vm', ['hizmet_id' => (int) $hizmetId, 'islem' => $islem]);
    }

    /**
     * DiyoVM sunucu durumu (yalnız okuma): guc (acik | kapali | bilinmiyor), uptime_sn, uptime, cpu_yuzde, ram_mb, ram_toplam_mb, ram_yuzde,
     * disk_gb, disk_toplam_gb, disk_yuzde, ag_kbps, cekirdek, ip, guncelleme; kurulum sürüyorsa kurulum_suruyor = true
     */
    public function vmDurum($hizmetId)
    {
        return $this->istek('vm', ['hizmet_id' => (int) $hizmetId, 'islem' => 'durum']);
    }

    /**
     * Olaylar (eskiden yeniye, 30 gün saklanır): ['olaylar' => [[id, olay, zaman, hizmet_id, veri], ...], 'son' => son olay no].
     * Webhook kuramıyorsanız birkaç dakikada bir çağırın; dönen "son" değerini bir sonraki çağrıda $sonra olarak verin.
     */
    public function olaylar($sonra = 0, $limit = 50)
    {
        $r = $this->istek('olaylar', ['sonra' => max(0, (int) $sonra), 'limit' => max(1, min(100, (int) $limit))]);
        return ['olaylar' => $r['olaylar'] ?? [], 'son' => (int) ($r['son'] ?? $sonra)];
    }

    /**
     * Alt düzey istek. "ok": false gelirse ApiHatasi atar.
     * Okuma eylemleri ve istek_no'lu sipariş geçici hatada (bağlantı, 429, 502-504) kısa beklemeyle yeniden denenir.
     */
    public function istek($eylem, array $veri = [])
    {
        $eylem = (string) $eylem;
        if (!preg_match('/^[a-z_]{2,32}$/', $eylem)) {
            throw new \InvalidArgumentException('Geçersiz eylem adı.');
        }
        $veri['eylem'] = $eylem;
        $tekrarlanabilir = in_array($eylem, self::OKUMA, true) || ($eylem === 'siparis' && !empty($veri['istek_no']))
            || ($eylem === 'vm' && ($veri['islem'] ?? '') === 'durum');
        $son = null;
        for ($i = 0; $i <= ($tekrarlanabilir ? $this->deneme : 0); $i++) {
            if ($i > 0) {
                usleep((int) (min(8, 2 ** ($i - 1)) * 1000000));
            }
            try {
                return $this->gonder($veri);
            } catch (ApiHatasi $e) {
                $son = $e;
                if (!$e->geciciMi() || $e->getHataKodu() === 'sunucu') {
                    throw $e;
                }
            }
        }
        throw $son;
    }

    private function gonder(array $veri)
    {
        $c = curl_init($this->adres);
        $secenek = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($veri),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $this->zamanAsimi,
            CURLOPT_CONNECTTIMEOUT => $this->baglantiZamanAsimi,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXFILESIZE => 10 * 1024 * 1024,
            CURLOPT_USERAGENT => 'VerisunucuBayi-PHP/' . self::SURUM,
            CURLOPT_HTTPHEADER => ['X-Bayi-Anahtar: ' . $this->anahtar, 'Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        ];
        if (defined('CURLOPT_PROTOCOLS')) {
            $secenek[CURLOPT_PROTOCOLS] = strpos($this->adres, 'https://') === 0 ? CURLPROTO_HTTPS : CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }
        curl_setopt_array($c, $secenek);
        $govde = curl_exec($c);
        $hataNo = curl_errno($c);
        $hata = curl_error($c);
        $kod = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        if ($govde === false || $hataNo !== 0) {
            throw new ApiHatasi('Verisunucu API\'sine bağlanılamadı: ' . $hata, 'baglanti', 0);
        }
        $r = json_decode((string) $govde, true, 64);
        if (!is_array($r) || !array_key_exists('ok', $r)) {
            throw new ApiHatasi('Verisunucu API\'sinden beklenmeyen yanıt (HTTP ' . $kod . ').', $kod >= 500 ? 'baglanti' : 'yanit', $kod);
        }
        if (empty($r['ok'])) {
            throw new ApiHatasi((string) ($r['mesaj'] ?? 'İşlem başarısız.'), (string) ($r['hata'] ?? ''), $kod, $r);
        }
        return $r;
    }
}
