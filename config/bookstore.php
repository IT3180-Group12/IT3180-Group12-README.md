<?php

return [

    /*
    | Phí vận chuyển cố định áp dụng cho mọi đơn (BR-07, DH-01), đơn vị: đồng.
    */
    'shipping_fee' => (int) env('BOOKSTORE_SHIPPING_FEE', 30000),

    /*
    | Thông tin tài khoản ngân hàng & ảnh QR tĩnh của shop (DH-01, DH-02, Phụ lục A2).
    */
    'bank_qr' => [
        'bank_name' => env('BOOKSTORE_BANK_NAME', 'Vietcombank'),
        'account_number' => env('BOOKSTORE_BANK_ACCOUNT_NUMBER', '0123456789'),
        'account_name' => env('BOOKSTORE_BANK_ACCOUNT_NAME', 'BOOKSTORE NHOM 12'),
        'branch' => env('BOOKSTORE_BANK_BRANCH', 'Chi nhánh Hai Bà Trưng - Hà Nội'),
        'qr_image_path' => env('BOOKSTORE_BANK_QR_IMAGE', '/images/qr-bank.png'),
    ],

];
