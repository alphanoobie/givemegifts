<?php

function parse_invite_emails(string $raw): array
{
    $parts = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
    $valid = [];
    $invalid = [];
    $dupes = 0;

    foreach ($parts as $part) {
        $email = strtolower(trim($part));

        if(mb_strlen($email)>255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false){
            $invalid[] = $email;
            continue;
        }

        if(isset($valid[$email])){
            $dupes++;
            continue;
        }

        $valid[$email] = true;
    }

    return ['valid'=> array_keys($valid), 'invalid' => $invalid, 'duplicates'=> $dupes];
}