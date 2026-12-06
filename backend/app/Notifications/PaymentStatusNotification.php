<?php

namespace App\Notifications;

use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly PaymentSubmission $submission, private readonly bool $approved) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array { $paymentId=$this->submission->payment_id; return ['kind' => 'payment_proof_review', 'submission_id' => $this->submission->id, 'payment_id' => $paymentId, 'status' => $this->approved ? 'approved' : 'rejected', 'message' => $this->approved ? 'Your payment proof was approved.' : 'Your payment proof was rejected. Please review the reason and resubmit.', 'url' => '/payments/'.$paymentId]; }
}
