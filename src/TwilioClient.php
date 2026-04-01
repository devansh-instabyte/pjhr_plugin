<?php

namespace PJHR;

use Twilio\Rest\Client;

class TwilioClient
{

    private $client;
    private $from;

    public function __construct()
    {
        $sid     = get_option('pjhr_twilio_sid');
        $token   = get_option('pjhr_twilio_token');
        $this->from = get_option('pjhr_twilio_phone');

        if ($sid && $token) {
            $this->client = new Client($sid, $token);
        }
    }

    public function send_sms($to, $message)
    {
        if (!$this->client || !$this->from || !$to || !$message) {
            error_log("Twilio: Missing config or data. SMS not sent.");
            return false;
        }

        try {
            $this->client->messages->create($to, [
                'from' => $this->from,
                'body' => $message
            ]);
            error_log("Twilio: SMS sent to {$to}");
            return true;
        } catch (\Exception $e) {
            error_log("Twilio Error: " . $e->getMessage());
            return false;
        }
    }
}
