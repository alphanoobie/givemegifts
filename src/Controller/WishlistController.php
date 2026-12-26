<?php
namespace App\Controller;

use App\Auth;
use App\Config;
use App\Contribution;
use App\Db;
use App\Item;
use App\Mailer;
use App\Wedding;
use DateTime;
use PDOException;
use PHPMailer\PHPMailer\Exception as MailException;

final class WishlistController
{
    public function showCreate(): void
    {
        $pdo    = Db::pdo();
        $userId = Auth::id();

        try {
            $wedding = (new Wedding($pdo))->forUser($userId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        if ($wedding !== null) {
            redirect('/wishlist.php');
        }

        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        render('create_wishlist', [
            'pageTitle' => 'Create your wishlist',
            'errors'    => $flash['errors'] ?? [],
            'old'       => $flash['old'] ?? [],
        ]);
    }

    public function create(): void
    {
        $pdo      = Db::pdo();
        $userId   = Auth::id();
        $weddings = new Wedding($pdo);

        try {
            if ($weddings->forUser($userId) !== null) {
                $_SESSION['flash_message'] = 'You already have a wishlist.';
                redirect('/wishlist.php');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        $old = [
            'couple_names' => trim((string) ($_POST['couple_names'] ?? '')),
            'wedding_date' => trim((string) ($_POST['wedding_date'] ?? '')),
        ];
        $errors = [];

        if ($old['couple_names'] === '' || mb_strlen($old['couple_names']) > 150) {
            $errors[] = 'Couple names are required (max 150 characters).';
        }

        $date = DateTime::createFromFormat('Y-m-d', $old['wedding_date']);
        if (!$date || $date->format('Y-m-d') !== $old['wedding_date']) {
            $errors[] = 'Enter a valid wedding date.';
        } elseif ($date < new DateTime('today')) {
            $errors[] = 'Wedding date cannot be in the past.';
        }

        $itemResult = Item::validate($_POST);
        $errors     = array_merge($errors, $itemResult['errors']);
        $old        = array_merge($old, $itemResult['old']);

        if ($errors) {
            $_SESSION['flash'] = ['errors' => $errors, 'old' => $old];
            redirect('/create-wishlist.php');
        }

        try {
            $weddings->createWithFirstItem(
                $userId,
                $old['couple_names'],
                $old['wedding_date'],
                $itemResult['item']
            );
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062 && $weddings->forUser($userId) !== null) {
                $_SESSION['flash_message'] = 'You already have a wishlist.';
                redirect('/wishlist.php');
            }
            error_log($e->getMessage());
            abort(500);
        }

        $_SESSION['flash_message'] = 'Your wishlist has been created.';
        redirect('/wishlist.php');
    }

    public function show(): void
    {
        $pdo    = Db::pdo();
        $userId = Auth::id();

        try {
            $wedding = (new Wedding($pdo))->forUser($userId);
            if ($wedding === null) {
                redirect('/create-wishlist.php');
            }

            $itemRepo           = new Item($pdo);
            $items              = $itemRepo->listForUser($userId);
            $totals             = $itemRepo->totalsForUser($userId);
            $contributorsByItem = (new Contribution($pdo))->paidByItemForUser($userId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        $itemFlash = $_SESSION['item_flash'] ?? [];
        unset($_SESSION['item_flash']);

        $inviteFlash = $_SESSION['invite_flash'] ?? [];
        unset($_SESSION['invite_flash']);

        render('wishlist', [
            'pageTitle'          => $wedding['Title'],
            'wedding'            => $wedding,
            'items'              => $items,
            'totals'             => $totals,
            'contributorsByItem' => $contributorsByItem,
            'totalPercent'       => fundedPercent($totals['raised'], $totals['goal']),
            'maxInvitesPerSend'  => (int) Config::get('limits.max_invites_per_send'),
            'message'            => $message,
            'errors'             => $itemFlash['errors'] ?? [],
            'old'                => $itemFlash['old'] ?? [],
            'inviteErrors'       => $inviteFlash['errors'] ?? [],
            'inviteOld'          => $inviteFlash['old'] ?? [],
        ]);
    }

    public function sendInvites(): void
    {
        set_time_limit(60);

        $pdo        = Db::pdo();
        $userId     = Auth::id();
        $weddings   = new Wedding($pdo);
        $maxPerSend = (int) Config::get('limits.max_invites_per_send');
        $maxPerDay  = (int) Config::get('limits.max_invites_per_day');
        $raw        = is_string($_POST['emails'] ?? null) ? $_POST['emails'] : '';

        try {
            $wedding = $weddings->forUser($userId);
            if ($wedding === null) {
                redirect('/create-wishlist.php');
            }

            if (strlen($raw) > 10000) {
                $this->backWithInviteErrors(['That is too much text. Please send fewer addresses at once.'], '');
            }

            $parsed = Wedding::parseInviteEmails($raw);
            $errors = [];

            if (!$parsed['valid'] && !$parsed['invalid']) {
                $errors[] = 'Enter at least one email address.';
            }
            if ($parsed['invalid']) {
                $shown    = array_map(static fn($s) => mb_substr($s, 0, 60), array_slice($parsed['invalid'], 0, 10));
                $errors[] = 'These do not look like email addresses: ' . implode(', ', $shown)
                    . (count($parsed['invalid']) > 10 ? ' and more' : '') . '. Nothing was sent.';
            }
            if (count($parsed['valid']) > $maxPerSend) {
                $errors[] = 'You entered ' . count($parsed['valid']) . ' addresses. The limit is '
                    . $maxPerSend . ' per send. Nothing was sent.';
            }

            $remaining = $maxPerDay - $weddings->invitesSentToday($userId);
            if (!$errors && count($parsed['valid']) > max(0, $remaining)) {
                $errors[] = 'You can send ' . max(0, $remaining) . ' more invitations today. Nothing was sent.';
            }

            if ($errors) {
                $this->backWithInviteErrors($errors, $raw);
            }

            $link   = guestUrl($wedding['InviteToken']);
            $result = (new Mailer())->invites($parsed['valid'], $wedding['Title'], $link);

            foreach ($result['sent'] as $email) {
                try {
                    $weddings->logInvite($userId, $email);
                } catch (PDOException $e) {
                    error_log('Invite log failed: ' . $e->getMessage());
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        } catch (MailException $e) {
            error_log('Mailer setup failed: ' . $e->getMessage());
            $this->backWithInviteErrors(['We could not send email right now. Please try again later.'], $raw);
        }

        $message = 'Sent ' . count($result['sent']) . ' invitation(s).';
        if ($result['failed']) {
            $message .= ' ' . count($result['failed']) . ' could not be sent: '
                . implode(', ', array_slice($result['failed'], 0, 10)) . '.';
        }
        $_SESSION['flash_message'] = $message;

        redirect('/wishlist.php#invite');
    }

    private function backWithInviteErrors(array $errors, string $raw): never
    {
        $_SESSION['invite_flash'] = ['errors' => $errors, 'old' => ['emails' => $raw]];
        redirect('/wishlist.php#invite');
    }
}
