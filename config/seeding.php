<?php

$rawUsers = env('SEED_USERS');
$users = [];
$invalid = false;

if ($rawUsers === null || (is_string($rawUsers) && trim($rawUsers) === '')) {
    // Missing or empty SEED_USERS skips user seeding.
} elseif (is_string($rawUsers)) {
    try {
        $decodedStructure = json_decode($rawUsers, false, 512, JSON_THROW_ON_ERROR);

        if (is_array($decodedStructure)) {
            $users = json_decode($rawUsers, true, 512, JSON_THROW_ON_ERROR);
        } else {
            $invalid = true;
        }
    } catch (JsonException) {
        $invalid = true;
    }
} else {
    $invalid = true;
}

$rawDemo = env('SEED_DEMO');
$demo = null;

if (is_bool($rawDemo)) {
    $demo = $rawDemo;
} elseif (is_string($rawDemo) && trim($rawDemo) !== '') {
    $demo = filter_var($rawDemo, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
}

return [
    'users' => $users,
    'invalid' => $invalid,
    'demo' => $demo,
];
