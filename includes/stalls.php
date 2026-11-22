<?php
function get_stalls(): array {
    return [
        'A-01' => ['id'=>'A-01','name'=>'Corner Stall A-01',  'zone'=>'Zone A · Retail',     'details'=>'2 × 2 m · Electricity included',   'price'=>300,'image'=>'market-one'],
        'B-01' => ['id'=>'B-01','name'=>'Pavilion Stall B-01','zone'=>'Zone B · Food Court', 'details'=>'3 × 3 m · Water and electricity', 'price'=>500,'image'=>'market-two'],
        'C-01' => ['id'=>'C-01','name'=>'Clothing Store Stall C-01', 'zone'=>'Zone C · Clothing Store', 'details'=>'4 × 4 m · Storage available', 'price'=>800,'image'=>'market-three'],
    ];
}

function get_stall(?string $id): ?array {
    return get_stalls()[$id] ?? null;
}