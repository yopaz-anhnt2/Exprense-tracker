<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Danh mục mặc định
    |--------------------------------------------------------------------------
    | Được tạo tự động cho mỗi user khi họ đăng ký tài khoản.
    | Chỉnh sửa danh sách tại đây — không cần sửa code controller.
    */
    'defaults' => [
        ['name' => 'Lương', 'type' => 'income', 'icon' => '💵', 'color' => '#22c55e'],
        ['name' => 'Thưởng', 'type' => 'income', 'icon' => '🎁', 'color' => '#14b8a6'],
        ['name' => 'Ăn uống', 'type' => 'expense', 'icon' => '🍜', 'color' => '#f97316'],
        ['name' => 'Di chuyển', 'type' => 'expense', 'icon' => '🚗', 'color' => '#3b82f6'],
        ['name' => 'Mua sắm', 'type' => 'expense', 'icon' => '🛍️', 'color' => '#ec4899'],
        ['name' => 'Hóa đơn', 'type' => 'expense', 'icon' => '🧾', 'color' => '#ef4444'],
        ['name' => 'Giải trí', 'type' => 'expense', 'icon' => '🎬', 'color' => '#a855f7'],
    ],
];
