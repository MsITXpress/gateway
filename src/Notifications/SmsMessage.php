<?php

namespace MsITXpress\Gateway\Notifications;

class SmsMessage
{
    public function __construct(public string $content = '', public ?string $senderId = null, public ?string $to = null) {}

    public static function create(string $content = ''): self
    {
        return new self($content);
    }

    public function content(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function from(string $senderId): self
    {
        $this->senderId = $senderId;

        return $this;
    }

    /** Overrides the notifiable's number. */
    public function to(string $number): self
    {
        $this->to = $number;

        return $this;
    }
}
