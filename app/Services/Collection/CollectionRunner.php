<?php

namespace App\Services\Collection;

use App\Enums\SourceCategory;
use App\Models\Source;
use Throwable;

class CollectionRunner
{
    public function __construct(
        private CollectionRegistry $registry,
        private NoticeStore $store,
    ) {}

    public function ensureSources(): void
    {
        foreach (config('vigimarches.collection.sources', []) as $definition) {
            $source = Source::query()->firstOrNew(['code' => $definition['code']]);
            $source->fill([
                'name' => $definition['name'],
                'category' => $definition['category'],
                'url' => $definition['url'],
                'collector' => $definition['collector'],
                'official' => $definition['official'],
            ]);

            if (! $source->exists) {
                $source->active = true;
            }

            $source->save();
        }
    }

    public function run(?string $code = null): CollectionReport
    {
        $this->ensureSources();

        $sources = Source::query()
            ->where('active', true)
            ->when($code, fn ($query) => $query->where('code', $code))
            ->orderBy('id')
            ->get();

        $report = new CollectionReport;

        foreach ($sources as $source) {
            try {
                $counts = $this->store->save($source, $this->registry->collect($source));
                $source->forceFill([
                    'last_collected_at' => now(),
                    'last_error' => null,
                ])->save();
                $report->succeeded++;
                $report->editions += $counts['editions'];
                $report->notices += $counts['notices'];
            } catch (Throwable $exception) {
                $source->forceFill([
                    'last_collected_at' => now(),
                    'last_error' => $this->failure($exception),
                ])->save();
                $report->failed++;
            }
        }

        return $report;
    }

    private function failure(Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'timed out') || str_contains($message, 'cURL error 28')) {
            return 'Le site n’a pas répondu.';
        }

        if (preg_match('/status code (\d+)/', $message, $match) === 1) {
            return 'Le site a répondu '.$match[1].'.';
        }

        return mb_substr($message, 0, 180);
    }

    public function addPage(string $name, string $url, SourceCategory $category, bool $official): Source
    {
        return Source::query()->create([
            'code' => 'page-'.substr(sha1($url), 0, 12),
            'name' => $name,
            'category' => $category,
            'url' => $url,
            'collector' => 'html',
            'official' => $official,
            'active' => true,
        ]);
    }
}
