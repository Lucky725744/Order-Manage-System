<?php

return [
    'currency' => env('OMS_CURRENCY', 'INR'),
    'currency_symbol' => env('OMS_CURRENCY_SYMBOL', '₹'),
    'locale' => env('OMS_LOCALE', 'en-IN'),
    'tax_rate' => (float) env('OMS_TAX_RATE', 0),
];
