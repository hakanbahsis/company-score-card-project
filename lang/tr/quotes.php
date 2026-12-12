<?php

return [
    'nav' => 'Teklif Hattı',
    'list_title' => 'Teklif Hattı',
    'new' => 'Yeni teklif',
    'create_title' => 'Yeni teklif',
    'save' => 'Kaydet',
    'cancel' => 'Vazgeç',
    'created' => ':number oluşturuldu.',
    'empty' => 'Henüz teklif yok.',
    'empty_hint' => 'İlk teklifinizi oluşturduğunuzda burada listelenir.',
    'vat_note' => 'Tüm tutarlar KDV hariç',
    'new_customer_hint' => 'Bu unvanla yeni müşteri oluşturulacak.',
    'suggestions' => 'Eşleşen müşteriler',
    'columns' => [
        'number' => 'Numara',
        'customer' => 'Müşteri',
        'title' => 'Başlık',
        'status' => 'Durum',
        'amount' => 'Tutar',
        'quoted_on' => 'Tarih',
    ],
    'fields' => [
        'scope_note' => 'Kapsam notu',
        'quoted_on' => 'Teklif tarihi',
    ],
    'status' => [
        'draft' => 'Taslak',
    ],
    'amount' => [
        'format' => 'Tutar geçerli bir biçimde olmalıdır (örnek: 1.100.000 veya 1.100.000,50).',
        'not_positive' => 'Tutar sıfırdan büyük olmalıdır.',
        'too_large' => 'Tutar en fazla ₺10.000.000.000 olabilir.',
    ],
    'amount_help' => 'Örnek: 1.100.000 veya 1.100.000,50',
    'pagination' => [
        'label' => 'Sayfalar',
        'summary' => ':total tekliften :first–:last arası',
        'previous' => 'Önceki',
        'next' => 'Sonraki',
    ],
    'revision' => [
        'same' => 'Bu sürüm bir öncekiyle aynı; tutarı ya da kapsam notunu değiştirin.',
        'before_previous' => 'Sürüm tarihi bir önceki sürümün tarihinden (:date) önce olamaz.',
    ],
    'changed' => 'Teklif bu arada güncellendi, sayfayı yenileyin.',
];
