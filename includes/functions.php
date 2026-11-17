<?php
// Shared helpers. Every value printed into HTML goes through e() (output escaping).
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format a price as pesos: 450 -> ₱450, 12.5 -> ₱12.50
function peso($amount)
{
    $n = (float) $amount;
    return '₱' . number_format($n, floor($n) == $n ? 0 : 2);
}
