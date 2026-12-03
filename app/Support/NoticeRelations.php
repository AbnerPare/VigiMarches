<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\SubscriberAlert;
use App\Models\WorkTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Records attached to a notice, limited to the modules the current user may read.
 */
final class NoticeRelations
{
    /**
     * Drawer panel => [relation key, rail icon, ability].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const PANELS = [
        'qualification' => ['qualifications', 'document', 'qualification.lire'],
        'decision' => ['decisions', 'check', 'decision.lire'],
        'response' => ['responses', 'pencil', 'reponses.lire'],
        'registration' => ['registrations', 'document', 'reponses.lire'],
        'tasks' => ['tasks', 'calendar', 'travail.lire'],
        'alerts' => ['alerts', 'bell', 'abonnes.lire'],
    ];

    /**
     * Whether the current user may open notices at all.
     */
    public static function canView(): bool
    {
        return Gate::allows('avis.lire');
    }

    /**
     * Panels the current user may open: panel => [relation key, rail icon].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function panels(): array
    {
        $panels = [];

        foreach (self::PANELS as $panel => [$key, $icon, $ability]) {
            if (Gate::allows($ability)) {
                $panels[$panel] = [$key, $icon];
            }
        }

        return $panels;
    }

    /**
     * Relation key => records, for readable modules only. Company records are limited to
     * the given company; subscriber alerts belong to the whole group.
     *
     * @return array<string, Collection<int, Model>>
     */
    public static function load(int $noticeId, int $companyId): array
    {
        $relations = [];
        $scope = ['notice_id' => $noticeId, 'company_id' => $companyId];

        foreach (self::panels() as [$key]) {
            $relations[$key] ??= match ($key) {
                'qualifications' => Qualification::query()->where($scope)->get(),
                'decisions' => Decision::query()->where($scope)->get(),
                'responses' => BidResponse::query()->where($scope)->get(),
                'registrations' => Registration::query()->where($scope)->get(),
                'tasks' => WorkTask::query()->where($scope)->orderBy('due_on')->get(),
                'alerts' => SubscriberAlert::query()->where('notice_id', $noticeId)->with('subscriber')->get(),
            };
        }

        return $relations;
    }
}
