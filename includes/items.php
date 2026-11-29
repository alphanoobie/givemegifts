<?php

function validate_item(array $input): array
{
    $old = [
        'item_name' => trim($input['item_name'] ?? ''),
        'item_description' => trim($input['item_description'] ?? ''),
        'goal_amount' => trim($input['goal_amount'] ?? ''),

    ];

    $errors = [];

    if ($old['item_name'] === '' || mb_strlen($old['item_name']) > 150) {
        $errors[] = 'Item name is required (MAx 150 characters).';
    }

    if (mb_strlen($old['item_description']) > 1000) {
        $errors[] = 'Description is too long (Max 1000 characters)';
    }

    $goal = filter_var($old['goal_amount'], FILTER_VALIDATE_FLOAT);

    if ($goal === false || $goal <= 0) {
        $errors[] = 'Invalid goal amount.';
    }

    $item = $errors ? null : [
        'name' => $old['item_name'],
        'description' => $old['item_description'],
        'goal_cents' => (int) ($goal * 100),
    ];

    return ['errors' => $errors, 'old' => $old, 'item' => $item];
}

header('Location: wishlist.php');
exit()
;