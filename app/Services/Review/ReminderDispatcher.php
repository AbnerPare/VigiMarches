<?php

namespace App\Services\Review;

use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Qualification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReminderDispatcher
{
    public function dispatch(Company $company, Carbon $day): int
    {
        $today = $day->toDateString();
        $offsets = config('vigimarches.alerts.reminders', [10, 5, 2]);
        $deadlines = [];

        foreach ($offsets as $offset) {
            $deadlines[(int) $offset] = $day->copy()->addDays((int) $offset)->toDateString();
        }

        $recipients = User::query()
            ->where('company_id', $company->id)
            ->whereHas('group', fn ($group) => $group->whereIn('slug', [UserRole::Responsable->value, UserRole::Administrateur->value]))
            ->pluck('email')
            ->filter()
            ->values();

        $created = 0;

        $qualifications = Qualification::query()
            ->where('company_id', $company->id)
            ->where('status', 'retenu')
            ->with('notice')
            ->get();

        foreach ($qualifications as $qualification) {
            $deadline = $qualification->notice->deadline_on?->toDateString();
            $offset = array_search($deadline, $deadlines, true);

            if ($deadline === null || $offset === false) {
                continue;
            }

            $created += $this->channels($company->id, $qualification->notice_id, (int) $offset, $today, $qualification->notice->object, $deadline, $recipients->all());
        }

        return $created;
    }

    /**
     * @param  list<string>  $recipients
     */
    private function channels(int $companyId, int $noticeId, int $offset, string $today, string $object, string $deadline, array $recipients): int
    {
        $created = 0;

        foreach (['courriel', 'whatsapp', 'sms'] as $channel) {
            if ($this->alreadyStored($companyId, $noticeId, $offset, $channel, $today)) {
                continue;
            }

            $result = match ($channel) {
                'courriel' => $this->email($recipients, $offset, $object, $deadline),
                'whatsapp' => $this->missing('whatsapp'),
                default => $this->missing('sms'),
            };

            $this->store($companyId, $noticeId, $offset, $channel, $today, $result);
            $created++;
        }

        return $created;
    }

    private function alreadyStored(int $companyId, int $noticeId, int $offset, string $channel, string $today): bool
    {
        return Alert::query()
            ->where('company_id', $companyId)
            ->where('notice_id', $noticeId)
            ->where('channel', $channel)
            ->where('offset_days', $offset)
            ->whereDate('remind_on', $today)
            ->exists();
    }

    /**
     * @param  list<string>  $recipients
     * @return array{status: string, detail: ?string}
     */
    private function email(array $recipients, int $offset, string $object, string $deadline): array
    {
        if ($recipients === []) {
            return ['status' => 'Aucun responsable désigné.', 'detail' => null];
        }

        $body = 'Rappel J-'.$offset.' : '.$object.'. Date limite : '.$deadline.'.';
        $mailer = (string) config('mail.default');

        if (in_array($mailer, ['log', 'array'], true)) {
            try {
                Mail::raw($body, function ($message) use ($recipients) {
                    $message->to($recipients)->subject('VigiMarchés — rappel de date limite');
                });
            } catch (Throwable $exception) {
                return ['status' => 'Le courriel n’a pas pu être préparé.', 'detail' => mb_substr($exception->getMessage(), 0, 180)];
            }

            return [
                'status' => 'Courriel conservé dans le journal : aucun serveur configuré.',
                'detail' => implode(', ', $recipients),
            ];
        }

        try {
            Mail::raw($body, function ($message) use ($recipients) {
                $message->to($recipients)->subject('VigiMarchés — rappel de date limite');
            });
        } catch (Throwable $exception) {
            return ['status' => 'Le courriel n’a pas abouti.', 'detail' => mb_substr($exception->getMessage(), 0, 180)];
        }

        return ['status' => 'Envoyé', 'detail' => implode(', ', $recipients)];
    }

    /**
     * @return array{status: string, detail: ?string}
     */
    private function missing(string $channel): array
    {
        $configured = match ($channel) {
            'whatsapp' => filled(config('vigimarches.alerts.whatsapp_url')),
            'sms' => filled(config('vigimarches.alerts.sms_url')),
            default => false,
        };

        if ($configured) {
            return ['status' => 'Canal indiqué, envoi non réalisé par ce serveur.', 'detail' => null];
        }

        return [
            'status' => $channel === 'whatsapp' ? 'WhatsApp non configuré.' : 'SMS non configuré.',
            'detail' => null,
        ];
    }

    /**
     * @param  array{status: string, detail: ?string}  $result
     */
    private function store(int $companyId, int $noticeId, int $offset, string $channel, string $today, array $result): void
    {
        Alert::query()->create([
            'company_id' => $companyId,
            'notice_id' => $noticeId,
            'offset_days' => $offset,
            'channel' => $channel,
            'remind_on' => $today,
            'status' => $result['status'],
            'detail' => $result['detail'],
        ]);
    }
}
