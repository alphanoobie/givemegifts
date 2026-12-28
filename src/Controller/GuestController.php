<?php
namespace App\Controller;

use App\Config;
use App\Contribution;
use App\Db;
use App\Item;
use App\Payments;
use App\Wedding;
use PDOException;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

final class GuestController
{
    public function show(): void
    {
        $token = $_GET['t'] ?? '';
        if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token)) {
            $this->notFound();
        }

        try {
            $pdo     = Db::pdo();
            $wedding = (new Wedding($pdo))->byToken($token);

            if ($wedding !== null) {
                $weddingId    = (int) $wedding['WeddingID'];
                $itemRepo     = new Item($pdo);
                $items        = $itemRepo->listForGuest($weddingId);
                $totals       = $itemRepo->totalsForGuest($weddingId);
                $contributors = (new Contribution($pdo))->firstNamesByItem($weddingId);
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        if ($wedding === null) {
            $this->notFound();
        }

        $flash = $_SESSION['contribute_flash'] ?? [];
        unset($_SESSION['contribute_flash']);

        $notice = $_SESSION['guest_notice'] ?? null;
        unset($_SESSION['guest_notice']);

        $flashItem = (int) ($flash['item'] ?? 0);
        $cancelled = ($_GET['cancelled'] ?? '') === '1';

        render('guest', [
            'pageTitle'     => $wedding['Title'],
            'layoutMode'    => 'scroll',
            'scrollVariant' => 'guest',
            'guestHeader'   => true,
            'hideFooter'    => true,
            'initialOpen'   => ($notice !== null || $cancelled || $flashItem > 0),
            'token'         => $token,
            'wedding'       => $wedding,
            'items'         => $items,
            'totals'        => $totals,
            'contributors'  => $contributors,
            'totalPercent'  => fundedPercent($totals['raised'], $totals['goal']),
            'minAmount'     => Config::get('limits.min_contribution_cents') / 100,
            'maxAmount'     => Config::get('limits.max_contribution_cents') / 100,
            'flash'         => $flash,
            'flashItem'     => $flashItem,
            'notice'        => $notice,
            'cancelled'     => $cancelled,
        ]);
    }

    public function contribute(): void
    {
        $token  = $_POST['t'] ?? '';
        $itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token) || $itemId === false) {
            $this->notFound();
        }

        $pdo = Db::pdo();

        try {
            $wedding = (new Wedding($pdo))->byToken($token);
            $item    = $wedding === null ? null : (new Item($pdo))->guestItem((int) $wedding['WeddingID'], $itemId);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        if ($wedding === null || $item === null) {
            $this->notFound();
        }

        $result  = Contribution::validate($_POST);
        $backUrl = '/guest.php?t=' . urlencode($token) . '#item-' . $itemId;

        if ($result['errors']) {
            $_SESSION['contribute_flash'] = [
                'item'   => $itemId,
                'errors' => $result['errors'],
                'old'    => $result['old'],
            ];
            redirect($backUrl);
        }

        try {
            $stripe = Payments::client();
        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        $contributions = new Contribution($pdo);

        try {
            $contributionId = $contributions->createPending($itemId, $result['clean']);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        $session = null;

        try {
            $appUrl  = (string) Config::get('app.url');
            $session = $stripe->checkout->sessions->create([
                'mode'           => 'payment',
                'line_items'     => [[
                    'quantity'   => 1,
                    'price_data' => [
                        'currency'     => 'aud',
                        'unit_amount'  => $result['clean']['amount_cents'],
                        'product_data' => [
                            'name'        => $item['Title'],
                            'description' => 'Wedding gift for ' . $wedding['Title'],
                        ],
                    ],
                ]],
                'customer_email' => $result['clean']['email'],
                'metadata'       => ['contribution_id' => (string) $contributionId],
                'success_url'    => $appUrl . '/contribution_success.php?t=' . urlencode($token),
                'cancel_url'     => $appUrl . '/guest.php?t=' . urlencode($token) . '&cancelled=1',
            ], [
                'idempotency_key' => 'contribution-' . $contributionId,
            ]);

            if (!is_string($session->url) || $session->url === '') {
                throw new RuntimeException('Stripe returned no checkout URL.');
            }

            $contributions->setSession($contributionId, $session->id);
            $checkoutUrl = $session->url;
        } catch (ApiErrorException | PDOException | RuntimeException $e) {
            error_log("Checkout failed for contribution {$contributionId}: " . $e->getMessage());

            try {
                $contributions->markFailed($contributionId);
            } catch (PDOException $e2) {
                error_log('Could not mark contribution failed: ' . $e2->getMessage());
            }

            if ($session instanceof Session) {
                try {
                    $stripe->checkout->sessions->expire($session->id);
                } catch (ApiErrorException $e3) {
                    error_log('Could not expire session: ' . $e3->getMessage());
                }
            }

            $_SESSION['contribute_flash'] = [
                'item'   => $itemId,
                'errors' => ['We could not start the payment. Please try again in a moment.'],
                'old'    => $result['old'],
            ];
            redirect($backUrl);
        }

        redirect($checkoutUrl, 303);
    }

    public function success(): void
    {
        $token   = $_GET['t'] ?? '';
        $backUrl = (is_string($token) && preg_match('/^[0-9a-f]{32}$/D', $token))
            ? '/guest.php?t=' . $token
            : '/index.php';

        render('contribution_success', [
            'pageTitle'   => 'Thank you',
            'layoutMode'  => 'fx',
            'guestHeader' => true,
            'hideFooter'  => true,
            'backUrl'     => $backUrl,
        ]);
    }

    private function notFound(): never
    {
        render('errors/404', [
            'pageTitle' => 'Wishlist not found',
            'heading'   => 'Wishlist not found',
            'message'   => 'Please check the link you were given.',
        ], 404);
        exit;
    }
}
