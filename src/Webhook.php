<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */

namespace Verisunucu\Bayi;

/**
 * Verisunucu webhook isteğini doğrular (0.9.1, BETA).
 *
 *   $olay = Webhook::dogrula(file_get_contents('php://input'), $_SERVER['HTTP_X_VERISUNUCU_IMZA'] ?? '', getenv('VS_BAYI_WEBHOOK_GIZLI'));
 *   // $olay: ['id' => 812, 'olay' => 'hizmet.kuruldu', 'zaman' => '...', 'hizmet_id' => 4321, 'veri' => [...]]
 *
 * İmza başlığı: X-Verisunucu-Imza: t=<unix zaman>,v1=<HMAC-SHA256(gizli anahtar, t . "." . ham gövde)>
 * Aynı olay yeniden gönderilebilir (yanıt gelmezse 1 dk, 5 dk, 30 dk, 2 sa, 6 sa sonra): $olay['id'] ile tekrarları ayıklayın.
 */
final class Webhook
{
    /**
     * İmza ve zaman damgası geçerliyse çözülmüş olayı döner; değilse \UnexpectedValueException atar.
     *
     * @param string $govde       İsteğin ham gövdesi (JSON'u çözmeden, olduğu gibi)
     * @param string $imzaBasligi X-Verisunucu-Imza başlığı
     * @param string $gizli       Bayi Paneli > Webhook & Olaylar'daki imza anahtarı (whsec_...)
     * @param int    $tolerans    Zaman damgası için kabul edilen en büyük fark (saniye); 0 verilirse denetlenmez
     */
    public static function dogrula($govde, $imzaBasligi, $gizli, $tolerans = 300, $simdi = null)
    {
        $govde = (string) $govde;
        $gizli = (string) $gizli;
        if ($gizli === '') {
            throw new \UnexpectedValueException('Webhook imza anahtarı tanımlı değil.');
        }
        if (!preg_match('/^t=(\d{1,12}),v1=([a-f0-9]{64})$/', trim((string) $imzaBasligi), $m)) {
            throw new \UnexpectedValueException('X-Verisunucu-Imza başlığı yok ya da biçimi geçersiz.');
        }
        $t = (int) $m[1];
        $simdi = $simdi === null ? time() : (int) $simdi;
        if ((int) $tolerans > 0 && abs($simdi - $t) > (int) $tolerans) {
            throw new \UnexpectedValueException('Webhook zaman damgası çok eski ya da ileride.');
        }
        if (!hash_equals(hash_hmac('sha256', $m[1] . '.' . $govde, $gizli), $m[2])) {
            throw new \UnexpectedValueException('Webhook imzası doğrulanamadı.');
        }
        $olay = json_decode($govde, true, 64);
        if (!is_array($olay) || !isset($olay['id'], $olay['olay'])) {
            throw new \UnexpectedValueException('Webhook gövdesi geçerli bir olay değil.');
        }
        return $olay;
    }

    /** Doğrulama başarılıysa true (istisna istemeyenler için) */
    public static function gecerliMi($govde, $imzaBasligi, $gizli, $tolerans = 300)
    {
        try {
            self::dogrula($govde, $imzaBasligi, $gizli, $tolerans);
            return true;
        } catch (\UnexpectedValueException $e) {
            return false;
        }
    }
}
