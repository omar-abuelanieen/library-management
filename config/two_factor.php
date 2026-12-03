<?php
return [
    'code_length' => 6,
    'code_ttl' => (int) env('TWO_FACTOR_CODE_TTL', 5),
    'challenge_ttl' => (int) env('TWO_FACTOR_CHALLENGE_TTL', 15),
    'max_attempts' => (int) env('TWO_FACTOR_MAX_ATTEMPTS', 5),
    'confirmation_ttl' => (int) env('TWO_FACTOR_CONFIRMATION_TTL', 10), 
];
