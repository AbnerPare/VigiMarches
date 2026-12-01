<?php

namespace App\Services\Collection;

class RequiredDocumentsParser
{
    /**
     * Pièces et dossier écrits dans le texte de l'avis.
     * Une liste type qui n'est pas dans ce texte n'est pas ajoutée.
     *
     * @return list<array{kind: string, label: string}>
     */
    public function read(string $text): array
    {
        $plain = Text::plain($text);
        $submitted = $this->letteredOrDashedList($plain);

        if ($submitted === []) {
            $submitted = array_merge(
                $this->copies($plain),
                $this->guarantee($plain),
                $this->approval($plain),
            );
        }

        $items = [];

        foreach ($submitted as $label) {
            $items[] = ['kind' => 'remettre', 'label' => $label];
        }

        $withdraw = $this->fileToWithdraw($plain);

        if ($withdraw !== null) {
            $items[] = ['kind' => 'retirer', 'label' => $withdraw];
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    private function letteredOrDashedList(string $text): array
    {
        $trigger = 'dossier compos[ée] de|dossier constitu[ée] de|pi[eè]ces [àa] fournir|pi[eè]ces exig[ée]es|les pi[eè]ces suivantes|documents [àa] joindre|documents suivants';

        if (preg_match('/(?:'.$trigger.')\s*:?\s*(.{0,2500})/isu', $text, $match) !== 1) {
            return [];
        }

        $block = preg_split('/\s+(?:NB\b|\d+\.\s|Les entreprises\b|Le Président\b)/u', $match[1], 2)[0] ?? '';

        if (preg_match('/\ba\)/iu', $block) === 1) {
            $block = preg_replace('/^.*?(?=\ba\))/iu', '', $block) ?? $block;
            $parts = preg_split('/\s+(?=[a-z]\))/u', $block) ?: [];
        } elseif (preg_match('/[-–•]/u', $block) === 1) {
            $parts = preg_split('/\s*[-–•]\s+/u', $block) ?: [];
        } else {
            return [];
        }

        $labels = [];

        foreach ($parts as $part) {
            $label = $this->clean((string) preg_replace('/^[a-z]\)\s*/iu', '', (string) $part));

            if ($label === null || str_contains(mb_strtolower($label), 'habituellement')) {
                continue;
            }

            $labels[] = $label;
        }

        return array_slice($labels, 0, 12);
    }

    /**
     * @return list<string>
     */
    private function copies(string $text): array
    {
        if (preg_match('/offres pr[ée]sent[ée]es en\s+((?:un|une|\d+).{0,80}?copies)/iu', $text, $match) !== 1) {
            return [];
        }

        $label = $this->clean('Offre en '.$match[1]);

        return $label === null ? [] : [$label];
    }

    /**
     * @return list<string>
     */
    private function guarantee(string $text): array
    {
        if (preg_match('/garantie de soumission\s+(.{10,320}?)(?:\s+devront|\s+devra|\.)/iu', $text, $match) !== 1) {
            return [];
        }

        $label = $this->clean('Garantie de soumission '.$match[1]);

        return $label === null ? [] : [$label];
    }

    /**
     * @return list<string>
     */
    private function approval(string $text): array
    {
        if (preg_match('/titulaire d[\'’]un (agr[ée]ment ou autorisation d[\'’]exercer\s+[^.]{0,180})/iu', $text, $match) !== 1) {
            return [];
        }

        $label = $this->clean(preg_replace('/\s+pour autant\b.*$/u', '', $match[1]) ?? $match[1]);

        if ($label === null) {
            return [];
        }

        return [mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1)];
    }

    private function fileToWithdraw(string $text): ?string
    {
        if (preg_match('/jeu complet du dossier de\s+(.{5,80}?)(?:\s+au\b|\s+et\b|,)/iu', $text, $match) !== 1) {
            return null;
        }

        $label = 'Dossier de '.$this->clean($match[1]);

        if (preg_match('/moyennant paiement d[\'’]un montant non remboursable de\s+(.{10,180}?)(?:\s+au\b|\.)/iu', $text, $payment) === 1) {
            $amount = $this->clean($payment[1]);

            if ($amount !== null) {
                $label .= ' : '.$amount;
            }
        }

        return $this->clean($label);
    }

    private function clean(string $value): ?string
    {
        $label = Text::plain($value);
        $label = preg_replace('/[;:,.\s]+$/u', '', $label) ?? $label;

        if (mb_strlen($label) < 12 || str_contains($label, 'www.')) {
            return null;
        }

        return mb_substr($label, 0, 400);
    }
}
