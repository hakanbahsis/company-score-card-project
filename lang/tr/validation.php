<?php

// Only the rules this application uses (plan 0001, R9). Add a rule's message when a spec adds the rule.
return [
    'after_or_equal' => ':Attribute :date veya sonrası olmalıdır.',
    'before_or_equal' => ':Attribute :date veya öncesi olmalıdır.',
    'confirmed' => ':Attribute alanı tekrarıyla eşleşmiyor.',
    'date_format' => ':Attribute :format biçiminde olmalıdır.',
    'email' => ':Attribute geçerli bir e-posta adresi olmalıdır.',
    'max' => [
        'string' => ':Attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'string' => ':Attribute en az :min karakter olmalıdır.',
    ],
    'required' => ':Attribute alanı zorunludur.',
    'string' => ':Attribute metin olmalıdır.',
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
        'revisedOn' => 'sürüm tarihi',
    ],
];
