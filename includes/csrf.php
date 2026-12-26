<?php
// temporary shim, deleted at the end of Stage 4
function csrfField(): string { return \App\Csrf::field(); }
function verifyCsrf(): void  { \App\Csrf::verify(); }