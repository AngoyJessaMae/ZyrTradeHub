<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class PaymentSubmission extends Model { use HasFactory; protected $fillable=['payment_id','submitted_by','proof_path','reference_number','original_filename','mime_type','file_size','status','review_notes','reviewed_by','reviewed_at','submitted_at']; protected function casts(): array{return ['status'=>\App\Enums\PaymentSubmissionStatus::class,'file_size'=>'integer','reviewed_at'=>'datetime','submitted_at'=>'datetime'];} public function payment(){return $this->belongsTo(Payment::class);} public function submitter(){return $this->belongsTo(User::class,'submitted_by');} public function reviewer(){return $this->belongsTo(User::class,'reviewed_by');} }
