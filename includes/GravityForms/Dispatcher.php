<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

use Send2Api\DeliveryResult;
use Send2Api\RequestSignature;
use Send2Api\WordPressTransport;

if (!defined('ABSPATH')) {
    exit;
}

final class Dispatcher
{
    public const RETRY_HOOK = 'send2api_gf_retry';

    public function __construct(private Addon $addon)
    {
    }

    public function send(array $feed, array $entry, array $form, int $attempt): void
    {
        $entryId = (int) rgar($entry, 'id');
        $feedId = (int) rgar($feed, 'id');
        if ($entryId <= 0 || $feedId <= 0 || $attempt < 1) {
            return;
        }

        $existing = $this->addon->recall($entryId, $feedId);
        if (($existing['status'] ?? '') === 'sent') {
            $this->debug(sprintf('Entry %d was already accepted by Send2Api for feed %d.', $entryId, $feedId));

            return;
        }

        $lock = 'send2api_gf_lock_' . $entryId . '_' . $feedId;
        if (get_transient($lock)) {
            return;
        }
        set_transient($lock, '1', 90);

        try {
            $this->deliver($feed, $entry, $form, $entryId, $feedId, $attempt);
        } finally {
            delete_transient($lock);
        }
    }

    public static function retry(mixed $entryId, mixed $feedId, mixed $attempt): void
    {
        $entryId = (int) $entryId;
        $feedId = (int) $feedId;
        $attempt = (int) $attempt;
        if ($entryId <= 0 || $feedId <= 0 || $attempt < 2 || !class_exists('\GFAPI') || !class_exists('\GFFeedAddOn')) {
            return;
        }

        $addon = Addon::get_instance();
        if (($addon->recall($entryId, $feedId)['status'] ?? '') === 'sent') {
            return;
        }

        $feed = $addon->stored_feed($feedId);
        if (!is_array($feed) || empty($feed['is_active'])) {
            $addon->note($entryId, __('Send2Api feed is no longer active, so this entry was not sent again.', 'send2api'));

            return;
        }

        $dispatcher = new self($addon);
        $entry = \GFAPI::get_entry($entryId);
        if (is_wp_error($entry) || !is_array($entry)) {
            $dispatcher->retryLaterOrFail(
                $entryId,
                $feedId,
                $attempt,
                __('This entry could not be loaded, so it was not sent to Send2Api.', 'send2api')
            );

            return;
        }

        $form = \GFAPI::get_form(rgar($entry, 'form_id'));
        if (!is_array($form) || empty($form['id'])) {
            $dispatcher->retryLaterOrFail(
                $entryId,
                $feedId,
                $attempt,
                __('The form for this entry could not be loaded, so it was not sent to Send2Api.', 'send2api')
            );

            return;
        }

        $dispatcher->send($feed, $entry, $form, $attempt);
    }

    private function deliver(array $feed, array $entry, array $form, int $entryId, int $feedId, int $attempt): void
    {
        $url = $this->addon->webhook_target($feed);
        if ($url === null) {
            $this->finishFailure(
                $entryId,
                $feedId,
                $attempt,
                __('The webhook URL is not a Send2Api URL. Paste the URL from the webhook in Send2Api.', 'send2api'),
                null
            );

            return;
        }

        $bodyType = (string) rgars($feed, 'meta/bodyType');
        $payload = $bodyType === 'entry'
            ? Payload::fullEntry($entry)
            : Payload::named($this->addon->mapped_fields($feed, $entry, $form));
        $payload = $this->addon->filter_payload($payload, $feed, $entry, $form);

        $json = Payload::encode($payload);
        if ($json === null) {
            $this->finishFailure(
                $entryId,
                $feedId,
                $attempt,
                __('The entry could not be encoded as JSON, so it was not sent to Send2Api.', 'send2api'),
                null
            );

            return;
        }

        if (Payload::exceedsLimit($json)) {
            $this->finishFailure(
                $entryId,
                $feedId,
                $attempt,
                __('This entry is larger than the 1 MB JSON limit Send2Api accepts, so it was not sent.', 'send2api'),
                null
            );

            return;
        }

        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Accept' => 'application/json',
            'User-Agent' => 'Send2Api-WordPress/' . SEND2API_VERSION . ' (+https://send2api.com)',
        ];
        if ($this->addon->requests_are_signed($feed)) {
            $secret = $this->addon->signing_secret($feed);
            if ($secret === null) {
                $this->finishFailure(
                    $entryId,
                    $feedId,
                    $attempt,
                    __('The secret from Send2Api could not be read, so this entry was not sent. Open the feed, paste the secret again, and save.', 'send2api'),
                    null
                );

                return;
            }
            if ($secret === '') {
                $this->finishFailure(
                    $entryId,
                    $feedId,
                    $attempt,
                    __('Paste the secret from Send2Api, then save the feed. The entry was not sent.', 'send2api'),
                    null
                );

                return;
            }

            $timestamp = time();
            $headers['Content-Type'] = 'application/json';
            $headers['X-Send2Api-Timestamp'] = (string) $timestamp;
            $headers['X-Send2Api-Signature'] = RequestSignature::header($secret, $timestamp, $json);
        }

        $response = (new WordPressTransport())->post($url, $json, $headers);
        $result = DeliveryResult::fromHttp(
            $response['status'],
            $response['body'],
            $response['headers'],
            $response['error'],
            time()
        );

        if ($result->accepted) {
            $this->addon->remember($entryId, $feedId, [
                'status' => 'sent',
                'event_id' => (string) $result->eventId,
                'attempts' => $attempt,
                'last_error' => '',
            ]);
            $note = $result->eventId !== null
                ? sprintf(
                    /* translators: %s: Send2Api event id */
                    __('Sent to Send2Api. Event %s.', 'send2api'),
                    $result->eventId
                )
                : __('Send2Api accepted the entry.', 'send2api');
            $this->addon->note($entryId, $note);
            $this->debug(sprintf(
                'Entry %d accepted by Send2Api for feed %d (HTTP %s, event %s).',
                $entryId,
                $feedId,
                $result->status === null ? '-' : (string) $result->status,
                $result->eventId ?? '-'
            ));

            return;
        }

        if ($result->status === 401) {
            $message = __('Send2Api rejected the entry because the signature didn\'t match. Check that the secret in this feed is the one Send2Api generated for this webhook.', 'send2api');
            $this->finishFailure($entryId, $feedId, $attempt, $message, $message);

            return;
        }

        $delay = RetryPolicy::nextDelay($result, $attempt);
        $message = $this->failureMessage($result, $delay);
        if ($delay === null) {
            $this->finishFailure($entryId, $feedId, $attempt, $message, $result->detail());

            return;
        }

        $nextAttempt = $attempt + 1;
        $scheduled = $this->schedule($entryId, $feedId, $nextAttempt, $delay);
        if (!$scheduled) {
            $message = trim($message . ' ' . __('WordPress could not schedule a retry.', 'send2api'));
            $this->finishFailure($entryId, $feedId, $attempt, $message, $result->detail());

            return;
        }

        $this->addon->remember($entryId, $feedId, [
            'status' => 'retrying',
            'event_id' => '',
            'attempts' => $attempt,
            'last_error' => $result->detail(),
        ]);
        $this->addon->note($entryId, $message);
        $this->error(sprintf('Entry %d was not accepted by Send2Api for feed %d. %s', $entryId, $feedId, $message));
    }

    private function retryLaterOrFail(int $entryId, int $feedId, int $attempt, string $message): void
    {
        $waiting = new DeliveryResult(false, true, null, null, null, [], null, $message);
        $delay = RetryPolicy::nextDelay($waiting, $attempt);
        if ($delay !== null && $this->schedule($entryId, $feedId, $attempt + 1, $delay)) {
            if (function_exists('human_time_diff')) {
                $message .= ' ' . sprintf(
                    /* translators: %s: approximate delay, such as "1 minute" */
                    __('WordPress will try again in %s.', 'send2api'),
                    human_time_diff(time(), time() + $delay)
                );
            }
            $this->addon->remember($entryId, $feedId, [
                'status' => 'retrying',
                'event_id' => '',
                'attempts' => $attempt,
                'last_error' => $message,
            ]);
            $this->addon->note($entryId, $message);
            $this->error(sprintf('Entry %d was not loaded for Send2Api feed %d. %s', $entryId, $feedId, $message));

            return;
        }

        if ($delay !== null) {
            $message = trim($message . ' ' . __('WordPress could not schedule a retry.', 'send2api'));
        }

        $this->finishFailure($entryId, $feedId, $attempt, $message, $message);
    }

    private function finishFailure(int $entryId, int $feedId, int $attempt, string $message, ?string $detail): void
    {
        $this->addon->remember($entryId, $feedId, [
            'status' => 'failed',
            'event_id' => '',
            'attempts' => $attempt,
            'last_error' => $detail ?? $message,
        ]);
        $this->addon->note($entryId, $message);
        $this->error(sprintf('Entry %d failed for Send2Api feed %d. %s', $entryId, $feedId, $message));
    }

    private function failureMessage(DeliveryResult $result, ?int $retryIn): string
    {
        $detail = $result->detail();
        if ($result->transportError !== null) {
            $message = $detail === ''
                ? __('Could not reach Send2Api.', 'send2api')
                : sprintf(
                    /* translators: %s: HTTP client error */
                    __('Could not reach Send2Api: %s', 'send2api'),
                    $detail
                );
        } elseif ($result->status !== null) {
            $message = $detail === ''
                ? sprintf(
                    /* translators: %d: HTTP status code */
                    __('Send2Api did not accept the entry (HTTP %d).', 'send2api'),
                    $result->status
                )
                : sprintf(
                    /* translators: 1: HTTP status code, 2: error returned by Send2Api */
                    __('Send2Api did not accept the entry (HTTP %1$d): %2$s', 'send2api'),
                    $result->status,
                    $detail
                );
        } else {
            $message = $detail === ''
                ? __('Send2Api did not accept the entry.', 'send2api')
                : sprintf(
                    /* translators: %s: error returned by Send2Api */
                    __('Send2Api did not accept the entry: %s', 'send2api'),
                    $detail
                );
        }

        if ($retryIn !== null && function_exists('human_time_diff')) {
            $message .= ' ' . sprintf(
                /* translators: %s: approximate delay, such as "1 minute" */
                __('WordPress will try again in %s.', 'send2api'),
                human_time_diff(time(), time() + $retryIn)
            );
        }

        return $message;
    }

    private function schedule(int $entryId, int $feedId, int $nextAttempt, int $delay): bool
    {
        $args = [$entryId, $feedId, $nextAttempt];
        wp_clear_scheduled_hook(self::RETRY_HOOK, $args);
        $scheduled = wp_schedule_single_event(time() + $delay, self::RETRY_HOOK, $args);

        return $scheduled !== false && !is_wp_error($scheduled);
    }

    private function debug(string $message): void
    {
        if (method_exists($this->addon, 'log_debug')) {
            $this->addon->log_debug($message);
        }
    }

    private function error(string $message): void
    {
        if (method_exists($this->addon, 'log_error')) {
            $this->addon->log_error($message);
        }
    }
}
