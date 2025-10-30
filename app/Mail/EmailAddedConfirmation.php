<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmailAddedConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $token;

    public function __construct($email, $token)
    {
        $this->email = $email;
        $this->token = $token;
    }

    public function build()
    {
        $clientUrl = config('services.client.url');
        return $this->subject('Email Added Successfully')
            ->view('emails.added_confirmation')
            ->with([
                'email' => $this->email,
                // 'link' => env('CLIENT_URL') . '/set-password?token=' . $this->token
                'link' => config('services.general.client_url') . '/set-password?token=' . $this->token
            ]);
    }
}
