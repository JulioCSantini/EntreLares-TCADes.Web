<?php

return [
    'register_pet' => (int) env('POINTS_REGISTER_PET', 50),
    'adopt_pet' => (int) env('POINTS_ADOPT_PET', 100),
    'coupons' => [
        20 => ['cost' => 100],
        30 => ['cost' => 200],
        40 => ['cost' => 300],
    ],
];
