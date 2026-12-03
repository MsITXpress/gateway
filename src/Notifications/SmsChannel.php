<?php

namespace MsITXpress\Gateway\Notifications;

use Illuminate\Notifications\Notification;
use MsITXpress\Gateway\Gateway;

/**
 * Notification channel: return 'msitxpress' (or SmsChannel::class) from via(),
 * add toMsitxpress($notifiable) returning a string or SmsMessage. The number
 * comes from routeNotificationForMsitxpress(), else the phone attribute.
 */
class SmsChannel
{
    public function __construct(private readonly Gateway $gateway) {}

    public function send(object $notifiable, Notification $notification): ?array
    {
        if (! method_exists($notification, 'toMsitxpress')) {
            throw new \LogicException(get_class($notification).' must define toMsitxpress($notifiable).');
        }

        $message = $notification->toMsitxpress($notifiable);
        $message = $message instanceof SmsMessage ? $message : new SmsMessage((string) $message);

        $to = $message->to
            ?? (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('msitxpress', $notification) : null)
            ?? ($notifiable->phone ?? null);

        if (! $to || trim($message->content) === '') {
            return null;
        }

        return $this->gateway->sms()->send($to, $message->content, $message->senderId);
    }
}
