<?php

namespace App\Services;

use App\Models\Procedure;
use App\Models\ProcedureSearchIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProcedureSearchIndexService
{
    /**
     * Normaliza texto a minúsculas sin tildes y espacios colapsados.
     */
    public static function normalize(string $text): string
    {
        $ascii = Str::ascii($text);
        $lower = mb_strtolower($ascii);

        return trim((string) preg_replace('/\s+/', ' ', $lower));
    }

    /**
     * Expande tokens para facilitar búsqueda exacta/parcial de patentes, RUTs y teléfonos
     * sin importar puntos, guiones o espacios (ej: AB-CD-12 -> ab-cd-12 abcd12).
     */
    public static function expandNormalizedTokens(string $rawText): string
    {
        $base = self::normalize($rawText);
        if ($base === '') {
            return '';
        }

        $extras = [];

        // RUTs con puntos/guion -> versión compacta sin puntos ni guion
        if (preg_match_all('/\b\d{1,2}\.?\d{3}\.?\d{3}-?[0-9k]\b/i', $base, $rutMatches)) {
            foreach ($rutMatches[0] as $rut) {
                $compact = preg_replace('/[^0-9k]/i', '', $rut);
                if ($compact) {
                    $extras[] = $compact;
                }
            }
        }

        // Patentes chilenas con guiones o espacios -> versión compacta (ej: ab-cd-12 -> abcd12)
        if (preg_match_all('/\b([a-z]{2,4})[\s\-]?([a-z0-9]{2})[\s\-]?(\d{2})\b/i', $base, $ppuMatches, PREG_SET_ORDER)) {
            foreach ($ppuMatches as $m) {
                $compact = strtolower($m[1].$m[2].$m[3]);
                if (strlen($compact) === 6) {
                    $extras[] = $compact;
                }
            }
        }

        // Teléfonos -> versión solo dígitos y últimos 8 dígitos
        if (preg_match_all('/\+?\d[\d\s\-]{7,14}\d/', $base, $phoneMatches)) {
            foreach ($phoneMatches[0] as $ph) {
                $digits = preg_replace('/\D+/', '', $ph);
                if ($digits && strlen($digits) >= 8) {
                    $extras[] = $digits;
                    $extras[] = substr($digits, -8);
                }
            }
        }

        if (empty($extras)) {
            return $base;
        }

        return $base.' '.implode(' ', array_unique($extras));
    }

    /**
     * Sincroniza el índice de búsqueda consolidado de un procedimiento.
     */
    public static function sync(Procedure $procedure): void
    {
        if (! Schema::hasTable('procedure_search_indexes')) {
            return;
        }

        $procedure->loadMissing([
            'origin:id,name',
            'sector:id,name',
            'procedureType:id,name',
            'initialProcedureType:id,name',
            'device:id,name',
            'user:id,name',
            'logs:id,procedure_id,action_type,description',
            'calls:id,procedure_id,caller_id,classification,notes',
            'call:id,caller_id,classification,notes',
        ]);

        // Metadatos planos (etiquetas + valores + derivación + resolución)
        $metaParts = [];
        foreach ($procedure->formatted_metadata as $m) {
            $metaParts[] = ($m['label'] ?? '').': '.($m['value'] ?? '');
        }
        if ($procedure->derived_to) {
            $metaParts[] = 'Derivado a: '.$procedure->derived_to;
        }
        if ($procedure->closure_resolution) {
            $metaParts[] = 'Resolución: '.$procedure->closure_resolution;
        }
        if (is_array($procedure->metadata)) {
            foreach ($procedure->metadata as $key => $val) {
                if (str_starts_with((string) $key, '_') || is_array($val) || is_null($val)) {
                    continue;
                }
                $metaParts[] = (string) $val;
            }
        }
        $metadataText = implode(' | ', array_unique(array_filter($metaParts)));

        // Bitácora consolidada
        $logsParts = $procedure->logs->map(fn ($log) => trim(($log->action_type ? $log->action_type.': ' : '').$log->description))->filter()->all();
        $logsText = implode("\n", $logsParts);

        // Notas de llamadas vinculadas
        $callParts = [];
        if ($procedure->call) {
            $callParts[] = trim(($procedure->call->caller_id ?? '').' '.($procedure->call->notes ?? ''));
        }
        foreach ($procedure->calls as $lc) {
            $callParts[] = trim(($lc->caller_id ?? '').' '.($lc->notes ?? ''));
        }

        $rawCorpus = implode(' ', array_filter([
            '#'.$procedure->id,
            (string) $procedure->id,
            $procedure->exact_address,
            $procedure->address_reference,
            $procedure->formatted_address,
            $procedure->caller_name,
            $procedure->caller_id_document,
            $procedure->caller_phone,
            $procedure->high_relevance_reason,
            $procedure->status,
            $procedure->origin?->name,
            $procedure->sector?->name,
            $procedure->procedureType?->name,
            $procedure->initialProcedureType?->name,
            $procedure->device?->name,
            $procedure->user?->name,
            $metadataText,
            $logsText,
            implode(' ', $callParts),
        ]));

        ProcedureSearchIndex::updateOrCreate(
            ['procedure_id' => $procedure->id],
            [
                'searchable_text' => self::expandNormalizedTokens($rawCorpus),
                'metadata_text' => $metadataText !== '' ? $metadataText : null,
                'logs_text' => $logsText !== '' ? $logsText : null,
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Reindexa todos los procedimientos existentes por lotes.
     */
    public static function reindexAll(): int
    {
        if (! Schema::hasTable('procedure_search_indexes')) {
            return 0;
        }

        $count = 0;
        Procedure::with([
            'origin:id,name',
            'sector:id,name',
            'procedureType:id,name',
            'initialProcedureType:id,name',
            'device:id,name',
            'user:id,name',
            'logs:id,procedure_id,action_type,description',
            'calls:id,procedure_id,caller_id,classification,notes',
            'call:id,caller_id,classification,notes',
        ])->chunkById(100, function ($procedures) use (&$count) {
            foreach ($procedures as $proc) {
                self::sync($proc);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Aplica búsqueda profunda multi-término sobre el índice consolidado.
     */
    public static function applySearchToQuery(Builder $query, string $rawTerm): void
    {
        $trimmed = trim($rawTerm);
        if ($trimmed === '') {
            return;
        }

        // Extraer términos normalizados (soporta búsquedas como "AB-CD-12 Balmaceda")
        $rawTokens = preg_split('/\s+/', $trimmed) ?: [];
        $tokens = [];
        foreach ($rawTokens as $tok) {
            $norm = self::normalize($tok);
            if ($norm === '') {
                continue;
            }
            $compact = preg_replace('/[^a-z0-9]/', '', $norm);
            $tokens[] = [
                'norm' => $norm,
                'compact' => ($compact !== '' && $compact !== $norm) ? $compact : null,
            ];
        }

        if (empty($tokens)) {
            return;
        }

        $query->whereHas('searchIndex', function (Builder $idxQuery) use ($tokens) {
            foreach ($tokens as $tok) {
                $idxQuery->where(function (Builder $sub) use ($tok) {
                    $sub->where('searchable_text', 'like', '%'.$tok['norm'].'%');
                    if ($tok['compact']) {
                        $sub->orWhere('searchable_text', 'like', '%'.$tok['compact'].'%');
                    }
                });
            }
        });
    }

    /**
     * Identifica dónde coincidió el término buscado y devuelve un fragmento legible.
     *
     * @return array{source: string, snippet: string}|null
     */
    public static function extractMatchSnippet(Procedure $procedure, string $rawTerm): ?array
    {
        $tokens = array_values(array_filter(array_map(
            fn ($t) => self::normalize($t),
            preg_split('/\s+/', trim($rawTerm)) ?: []
        )));

        if (empty($tokens)) {
            return null;
        }

        $candidates = [];

        // 1. Metadatos
        foreach ($procedure->formatted_metadata as $m) {
            $candidates[] = [
                'source' => 'Metadato: '.($m['label'] ?? 'Antecedente'),
                'text' => (string) ($m['value'] ?? ''),
            ];
        }

        // 2. Bitácora
        if ($procedure->relationLoaded('logs')) {
            foreach ($procedure->logs as $log) {
                $candidates[] = [
                    'source' => 'Bitácora ('.($log->action_type ?: 'Novedad').')',
                    'text' => (string) $log->description,
                ];
            }
        }

        // 3. Solicitante / Dirección
        $candidates[] = [
            'source' => 'Solicitante',
            'text' => trim(implode(' · ', array_filter([
                $procedure->caller_name,
                $procedure->caller_id_document,
                $procedure->caller_phone,
            ]))),
        ];

        $candidates[] = [
            'source' => 'Dirección',
            'text' => trim(implode(' · ', array_filter([
                $procedure->exact_address,
                $procedure->address_reference,
            ]))),
        ];

        foreach ($candidates as $cand) {
            if ($cand['text'] === '') {
                continue;
            }

            $expanded = self::expandNormalizedTokens($cand['text']);
            foreach ($tokens as $tok) {
                $compactTok = preg_replace('/[^a-z0-9]/', '', $tok);
                if (str_contains($expanded, $tok) || ($compactTok !== '' && str_contains($expanded, $compactTok))) {
                    return [
                        'source' => $cand['source'],
                        'snippet' => Str::limit($cand['text'], 130),
                    ];
                }
            }
        }

        return null;
    }
}
