<?php
// temporary shims, deleted at the end of Stage 4
function validate_image_upload(?array $file): array { return \App\Upload::validate($file); }
function saveUploadedImage(array $upload): ?string  { return \App\Upload::save($upload); }
function deleteStoredImage(?string $name): void     { \App\Upload::delete($name); }
function imageUrl(?string $name): ?string           { return \App\Upload::url($name); }
function postTooLarge(): bool                       { return \App\Upload::postTooLarge(); }