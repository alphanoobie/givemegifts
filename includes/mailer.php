<?php
// temporary shim, deleted at the end of Stage 4
function sendInviteEmails(array $emails, string $weddingTitle, string $link): array
{
    return (new \App\Mailer())->invites($emails, $weddingTitle, $link);
}