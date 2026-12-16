<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use App\Libraries\{AlertCandidate,CandidateState};
$candidate=new AlertCandidate('candidate-1');
foreach([CandidateState::UnderReview,CandidateState::ConfirmedByPolicy,CandidateState::Cancelled] as $next){$candidate=$candidate->transition($next);}
if($candidate->state!==CandidateState::Cancelled)throw new RuntimeException('Valid alert state path failed');
try{(new AlertCandidate('closed',CandidateState::Cancelled))->transition(CandidateState::ConfirmedByPolicy);throw new RuntimeException('Closed candidate reopened');}catch(DomainException){}
echo "Alert state transitions preserve review and cancellation rules.\n";