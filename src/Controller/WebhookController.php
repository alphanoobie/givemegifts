<?php
namespace App\Controller;

use App\Config;
use App\Contribution;
use App\Db;
use App\Mailer;
use PDOException;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

final class WebhookController
{
    public function handle(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        $secret = Config::get('stripe.webhook');
        if (!is_string($secret) || $secret === '') {
            error_log('STRIPE_WEBHOOK_SECRET is not set');
            $this->stripeLog('-', '-', 'error: webhook secret missing');
            $this->respond(500);
        }

        $payload = (string) file_get_contents('php://input');
        $sig     = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');

        try {
            $event = Webhook::constructEvent($payload, $sig, $secret);
        } catch (UnexpectedValueException | SignatureVerificationException $e) {
            $this->stripeLog('-', '-', 'rejected: ' . ($e instanceof UnexpectedValueException ? 'bad payload' : 'bad signature'));
            $this->respond(400);
        }

        $type = (string) $event->type;

        if (!in_array($type, ['checkout.session.completed', 'checkout.session.expired'], true)) {
            $this->stripeLog($event->id, $type, 'ignored: event type not handled');
            $this->respond(200);
        }

        $session        = $event->data->object;
        $sessionId      = (string) ($session->id ?? '');
        $meta           = isset($session->metadata) ? $session->metadata->toArray() : [];
        $contributionId = filter_var(
            $meta['contribution_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($contributionId === false || $sessionId === '') {
            $this->stripeLog($event->id, $type, 'ignored: no contribution_id in metadata');
            $this->respond(200);
        }

        try {
            $contributions = new Contribution(Db::pdo());

            if ($type === 'checkout.session.completed') {
                if (($session->payment_status ?? '') !== 'paid') {
                    $outcome = 'ignored: payment status is ' . ($session->payment_status ?? '');
                } else {
                    $outcome = $contributions->markPaidFromStripe(
                        $contributionId,
                        $sessionId,
                        (int) $session->amount_total,
                        (string) $session->currency
                    );
                }
            } else {
                $outcome = $contributions->markExpiredFromStripe($contributionId, $sessionId);
            }
        } catch (PDOException $e) {
            error_log('Webhook database error: ' . $e->getMessage());
            $this->stripeLog($event->id, $type, 'error: database failure, Stripe will retry');
            $this->respond(500);
        }

        $this->stripeLog($event->id, $type, $outcome);

        if ($type === 'checkout.session.completed') {
            $this->stripeLog($event->id, $type, 'thank-you: ' . $this->thankYouOutcome($contributions, $contributionId));
        }

        $this->respond(200, 'ok');
    }

    private function thankYouOutcome(Contribution $contributions, int $contributionId): string
    {
        $claimed = false;

        try {
            $claimed = $contributions->claimThankYou($contributionId);
            if (!$claimed) {
                return 'skipped: not paid, or already sent';
            }

            $details = $contributions->getThankYouDetails($contributionId);
            if ($details === null) {
                throw new RuntimeException('contribution details not found');
            }

            (new Mailer())->thankYou($details);
            return 'sent';
        } catch (Throwable $e) {
            error_log("Thank-you for contribution {$contributionId} failed: " . $e->getMessage());

            if ($claimed) {
                try {
                    $contributions->releaseThankYou($contributionId);
                } catch (Throwable $e2) {
                    error_log('Could not release thank-you claim: ' . $e2->getMessage());
                }
            }
            return 'failed: ' . get_class($e);
        }
    }

    private function stripeLog(string $eventId, string $type, string $outcome): void
    {
        $dir = dirname(__DIR__, 2) . '/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $line = sprintf("%s %s %s %s\n", date('Y-m-d H:i:s'), $eventId, $type, $outcome);
        file_put_contents($dir . '/stripe.log', $line, FILE_APPEND | LOCK_EX);
    }

    private function respond(int $code, string $body = ''): never
    {
        http_response_code($code);
        header('Content-Type: text/plain');
        echo $body;
        exit;
    }
}
