<?php

return [
    'forbidden' => [
        'title' => 'Bu işlem için yetkiniz yok',
        'body' => 'Bu sayfayı açma yetkiniz bulunmuyor. Gerekirse kurum sahibine başvurun.',
        'back' => "Karne'ye dön",
    ],
    // Also what another organization's record looks like: it does not tell that the record exists (spec 0003 R-8).
    'not_found' => [
        'title' => 'Sayfa bulunamadı',
        'body' => 'Aradığınız kayıt bulunamadı ya da kaldırılmış.',
        'back' => "Karne'ye dön",
    ],
];
