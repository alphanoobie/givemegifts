<?php

function validate_item(array $input): array
{
    return \App\Item::validate($input);
}
