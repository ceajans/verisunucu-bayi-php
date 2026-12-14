<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */

namespace Verisunucu\Bayi;

/**
 * Bayi API'si "ok": false döndürdüğünde ya da bağlantı kurulamadığında atılır.
 * Mesaj API'nin Türkçe açıklamasıdır; API anahtarı hiçbir zaman mesaja ya da yanıta yazılmaz.
 */
class ApiHatasi extends \RuntimeException
{
    /** @var string API hata kodu: anahtar, ip, bakiye_yok, bakiye_yetersiz, sinir, urun_yok, baglanti ... */
    private $hataKodu;

    /** @var int HTTP durum kodu (bağlantı hatasında 0) */
    private $httpKodu;

    /** @var array API yanıtının tamamı */
    private $yanit;

    public function __construct($mesaj, $hataKodu = '', $httpKodu = 0, array $yanit = [], ?\Throwable $onceki = null)
    {
        parent::__construct((string) $mesaj, (int) $httpKodu, $onceki);
        $this->hataKodu = (string) $hataKodu;
        $this->httpKodu = (int) $httpKodu;
        $this->yanit = $yanit;
    }

    public function getHataKodu()
    {
        return $this->hataKodu;
    }

    public function getHttpKodu()
    {
        return $this->httpKodu;
    }

    public function getYanit()
    {
        return $this->yanit;
    }

    /** Bakiye yetmediği için mi başarısız (yükleme yapıp yeniden denenebilir) */
    public function bakiyeSorunuMu()
    {
        return in_array($this->hataKodu, ['bakiye_yok', 'bakiye_yetersiz'], true);
    }

    /** Geçici bir sorun mu (bir süre sonra aynı istek yeniden denenebilir) */
    public function geciciMi()
    {
        return in_array($this->hataKodu, ['baglanti', 'sinir', 'mesgul', 'kapali', 'sunucu', 'vm_hatasi'], true) || in_array($this->httpKodu, [429, 502, 503, 504], true);
    }
}
