<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */

// Komut satırından: VS_BAYI_ANAHTAR=vsb_... php ornek.php
// Bu örnek sipariş AÇMAZ; yalnız okuma yapar.
require __DIR__ . '/yukle.php';

use Verisunucu\Bayi\ApiHatasi;
use Verisunucu\Bayi\Istemci;

try {
    $bayi = new Istemci((string) getenv('VS_BAYI_ANAHTAR'));

    $b = $bayi->bakiye();
    echo 'Bakiye: ' . $b['bakiye'] . ' ' . $b['para_birimi'] . ' · Seviye: ' . $b['seviye'] . PHP_EOL;

    foreach (array_slice($bayi->urunler(), 0, 5) as $u) {
        $ilk = reset($u['donguler']);
        echo '#' . $u['pid'] . ' ' . $u['ad'] . ' (' . $u['grup'] . ') ' . $ilk['fiyat'] . ' ' . $b['para_birimi'] . ' / ' . $ilk['ad'] . PHP_EOL;
    }

    // Sipariş örneği (bakiyeden ödenir). istek_no olarak kendi sipariş numaranızı verin; tekrar gönderilirse ikinci sipariş açılmaz.
    // $s = $bayi->siparis(12, 'monthly', ['alan_adi' => 'musteri.com', 'istek_no' => 'site-siparis-1842']);
    // echo 'Hizmet no: ' . $s['hizmet_id'] . PHP_EOL;
} catch (ApiHatasi $e) {
    fwrite(STDERR, 'API hatası [' . $e->getHataKodu() . ', HTTP ' . $e->getHttpKodu() . ']: ' . $e->getMessage() . PHP_EOL);
    exit(1);
} catch (\InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
