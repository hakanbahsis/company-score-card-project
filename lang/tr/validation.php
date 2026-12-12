<?php

// Only the rules this application uses (plan 0001, R9). Add a rule's message when a spec adds the rule.
return [
    'after_or_equal' => ':attribute :date veya sonrası olmalıdır.',
    'before_or_equal' => ':attribute :date veya öncesi olmalıdır.',
    'confirmed' => ':attribute alanı tekrarıyla eşleşmiyor.',
    'date_format' => ':attribute :format biçiminde olmalıdır.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'max' => [
        'string' => ':attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'string' => ':attribute en az :min karakter olmalıdır.',
    ],
    'required' => ':attribute alanı zorunludur.',
    'string' => ':attribute metin olmalıdır.',
    'unique' => 'Bu :attribute zaten kayıtlı.',

    'attributes' => [
        'organizationName' => 'kurum adı',
        'name' => 'ad soyad',
        'email' => 'e-posta',
        'password' => 'parola',
        'password_confirmation' => 'parola tekrarı',
        'customerName' => 'müşteri',
        'title' => 'başlık',
        'amount' => 'tutar',
        'scopeNote' => 'kapsam notu',
        'quotedOn' => 'teklif tarihi',
    ],
];
