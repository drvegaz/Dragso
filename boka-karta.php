<?php
// Prototypen (Hitta boende med kartan) blev sidan Lediga platser 2026-12-02. Gamla länkar skickas dit, med datumen.
declare(strict_types=1);
$q = $_SERVER['QUERY_STRING'] ?? '';
header('Location: /lediga-platser' . ($q !== '' ? '?' . $q : ''), true, 301);
