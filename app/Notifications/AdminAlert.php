<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as Notifications;

class AdminAlert extends Notification
{
    public function __construct(public string $title, public string $message, public string $url) {}

    public static function sendAfterCommit(string $title, string $message, string $url): void
    {
        DB::afterCommit(function () use ($title, $message, $url): void {
            Notifications::send(User::activeForRole('admin')->get(), new self($title, $message, $url));
        });
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array{title: string, message: string, url: string} */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
