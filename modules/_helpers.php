<?php
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return '$' . number_format((float) $value, 2); }
?>