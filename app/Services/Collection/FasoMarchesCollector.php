<?php

namespace App\Services\Collection;

use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Throwable;

class FasoMarchesCollector
{
    public function __construct(
        private FasoMarchesParser $parser,
        private RequiredDocumentsParser $documents,
        private NoticeDetailsParser $details,
    ) {}

    public function collect(Source $source): CollectionResult
    {
        $response = $this->http()->get($source->url);
        $response->throw();

        $notices = $this->parser->notices($response->body(), $source->url);

        foreach ($notices as $notice) {
            $this->readRequirements($notice);
        }

        return new CollectionResult([], $notices);
    }

    private function readRequirements(CollectedNotice $notice): void
    {
        if (! str_contains($notice->url, '/marches/')) {
            return;
        }

        try {
            $response = $this->http()->get(rtrim($notice->url, '/').'/texte/');
            $response->throw();
        } catch (Throwable) {
            return;
        }

        $text = $this->parser->fullText($response->body());

        if ($text === null) {
            return;
        }

        $notice->requirementsRead = true;
        $notice->requirements = $this->documents->read($text);
        $read = $this->details->read($text);
        $notice->detailsRead = true;

        if ($notice->deadlineOn === null && isset($read['deadline_on']) && is_string($read['deadline_on'])) {
            $notice->deadlineOn = $read['deadline_on'];
        }

        unset($read['deadline_on']);
        $notice->details = $read;
    }

    private function http()
    {
        return Http::timeout(20)
            ->withHeaders(['User-Agent' => 'VigiMarches/1.0']);
    }
}
