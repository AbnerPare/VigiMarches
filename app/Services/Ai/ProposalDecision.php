<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiProposal;
use App\Models\Company;
use App\Models\Qualification;
use App\Models\User;
use App\Services\Qualification\RelevanceScorer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Turns a proposal into a decision taken by a person.
 */
class ProposalDecision
{
    public function __construct(private RelevanceScorer $scorer) {}

    /**
     * Writes the verdict into the qualification of the notice, as if the person had chosen it there.
     */
    public function accept(AiProposal $proposal, Company $company, User $user): Qualification
    {
        $this->assertPending($proposal, $company);

        return DB::transaction(function () use ($proposal, $company, $user): Qualification {
            $qualification = Qualification::query()
                ->where('company_id', $company->id)
                ->where('notice_id', $proposal->notice_id)
                ->first() ?? $this->scorer->propose($proposal->notice, $company);

            $qualification->forceFill([
                'status' => $proposal->qualificationStatus(),
                'validated_at' => now(),
                'justification' => trim($qualification->justification.' '.__('intelligence.accepted_note', [
                    'motive' => $proposal->motive,
                    'quote' => $proposal->quote,
                ])),
            ])->save();

            $this->close($proposal, AiProposal::ACCEPTED, $user);

            return $qualification;
        });
    }

    public function reject(AiProposal $proposal, Company $company, User $user): void
    {
        $this->assertPending($proposal, $company);
        $this->close($proposal, AiProposal::REJECTED, $user);
    }

    private function close(AiProposal $proposal, string $status, User $user): void
    {
        $proposal->forceFill([
            'status' => $status,
            'decided_by' => $user->getKey(),
            'decided_at' => now(),
        ])->save();
    }

    private function assertPending(AiProposal $proposal, Company $company): void
    {
        if ($proposal->company_id !== $company->id) {
            throw new InvalidArgumentException('The proposal belongs to another company.');
        }

        if ($proposal->status !== AiProposal::PENDING) {
            throw new InvalidArgumentException('The proposal is already decided.');
        }
    }
}
