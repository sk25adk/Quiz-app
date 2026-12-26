<?php
/**
 * Shared helpers for formatting & grading rich question types:
 * mcq, multi, true_false, short_answer + code snippets + image/video/audio media + math (LaTeX).
 */

function normalizeMultiAnswer($raw) {
    if (is_array($raw)) {
        $parts = $raw;
    } else {
        $parts = explode(',', (string)$raw);
    }
    $valid = [];
    foreach ($parts as $p) {
        $letter = strtoupper(trim((string)$p));
        if (in_array($letter, ['A', 'B', 'C', 'D'], true)) {
            $valid[] = $letter;
        }
    }
    $valid = array_values(array_unique($valid));
    sort($valid);
    return implode(',', $valid);
}

function qvSeededShuffle(array $items, $seed) {
    $items = array_values($items);
    $n = count($items);
    for ($i = $n - 1; $i > 0; $i--) {
        $x = ($seed * 1103515245 + $i * 12345) & 0x7fffffff;
        $j = (int)(($x / 0x7fffffff) * ($i + 1));
        $tmp = $items[$i];
        $items[$i] = $items[$j];
        $items[$j] = $tmp;
    }
    return $items;
}

function qvOptionOrder($seed, $questionId) {
    $letters = ['A', 'B', 'C', 'D'];
    $perSeed = crc32($seed . ':' . $questionId) & 0x7fffffff;
    return qvSeededShuffle($letters, $perSeed);
}

function qvBuildOptionShuffle($row, $seed) {
    $qType = isset($row['question_type']) ? (string)$row['question_type'] : 'mcq';
    if (!in_array($qType, ['mcq', 'multi'], true)) return null;
    $order = qvOptionOrder($seed, (int)$row['id']);
    $orig = [
        'A' => (string)$row['option_a'],
        'B' => (string)$row['option_b'],
        'C' => (string)$row['option_c'],
        'D' => (string)$row['option_d'],
    ];
    $options = [];
    $map = [];
    $inverse = [];
    foreach ($order as $i => $origLetter) {
        $display = chr(65 + $i);
        $options[$display] = $orig[$origLetter];
        $map[$display] = $origLetter;
        $inverse[$origLetter] = $display;
    }
    return ['options' => $options, 'map' => $map, 'inverse' => $inverse];
}

function qvMapSelectedToOriginal($selected, $map) {
    if ($map === null) return $selected;
    $parts = explode(',', (string)$selected);
    $out = [];
    foreach ($parts as $p) {
        $p = strtoupper(trim($p));
        if ($p === '') continue;
        $out[] = isset($map[$p]) ? $map[$p] : $p;
    }
    sort($out);
    return implode(',', $out);
}

function qvMapOriginalToDisplay($original, $inverse) {
    if ($inverse === null) return $original;
    $parts = explode(',', (string)$original);
    $out = [];
    foreach ($parts as $p) {
        $p = strtoupper(trim($p));
        if ($p === '') continue;
        $out[] = isset($inverse[$p]) ? $inverse[$p] : $p;
    }
    sort($out);
    return implode(',', $out);
}

/**
 * Normalize a question DB row for API responses (NEVER exposes correct answers).
 */
function serializePublicQuestion($row, $seed = null) {
    $shuffle = ($seed !== null) ? qvBuildOptionShuffle($row, $seed) : null;
    $options = ($shuffle && isset($shuffle['options'])) ? $shuffle['options'] : [
        'A' => (string)$row['option_a'],
        'B' => (string)$row['option_b'],
        'C' => (string)$row['option_c'],
        'D' => (string)$row['option_d'],
    ];
    $qType = !empty($row['question_type']) ? (string)$row['question_type'] : 'mcq';
    $mediaType = !empty($row['media_type']) ? (string)$row['media_type'] : 'none';
    $mediaUrl = !empty($row['media_url']) ? (string)$row['media_url'] : '';
    $mediaAlt = !empty($row['media_alt']) ? (string)$row['media_alt'] : '';
    $mathLatex = !empty($row['math_latex']) ? (string)$row['math_latex'] : null;

    $payload = [
        'id'            => (int)$row['id'],
        'difficulty'    => (string)$row['difficulty'],
        'question_type' => $qType,
        'question_text' => (string)$row['question_text'],
        'code_snippet'  => !empty($row['code_snippet']) ? (string)$row['code_snippet'] : null,
        'code_language' => !empty($row['code_language']) ? (string)$row['code_language'] : null,
        'media_type'    => ($mediaUrl !== '' && in_array($mediaType, ['image', 'video', 'audio'], true)) ? $mediaType : 'none',
        'media_url'     => ($mediaUrl !== '' && in_array($mediaType, ['image', 'video', 'audio'], true)) ? $mediaUrl : null,
        'media_alt'     => ($mediaUrl !== '' && in_array($mediaType, ['image', 'video', 'audio'], true) && $mediaAlt !== '') ? $mediaAlt : null,
        'math_latex'    => $mathLatex,
        'options'       => $options,
    ];

    if (isset($row['category_name'])) {
        $payload['category_name'] = (string)$row['category_name'];
    }
    if (isset($row['accent_color'])) {
        $payload['accent_color'] = (string)$row['accent_color'];
    }

    return $payload;
}

/**
 * Grade a submitted answer against a question row.
 * Returns ['selected' => string|null, 'correct' => string, 'is_correct' => bool]
 */
function gradeQuestionAnswer($row, $rawAnswer) {
    $qType = !empty($row['question_type']) ? (string)$row['question_type'] : 'mcq';
    $correctRaw = (isset($row['correct_answer']) && trim((string)$row['correct_answer']) !== '')
        ? trim((string)$row['correct_answer'])
        : (string)$row['correct_option'];

    if ($qType === 'multi') {
        $selected = normalizeMultiAnswer($rawAnswer);
        $correct  = normalizeMultiAnswer($correctRaw);
        return [
            'selected'   => $selected !== '' ? $selected : null,
            'correct'    => $correct,
            'is_correct' => ($selected !== '' && $selected === $correct),
        ];
    }

    if ($qType === 'true_false') {
        $sel = strtoupper(trim((string)$rawAnswer));
        if (!in_array($sel, ['TRUE', 'FALSE'], true)) {
            $sel = '';
        }
        $cor = strtoupper(trim($correctRaw));
        if (!in_array($cor, ['TRUE', 'FALSE'], true)) {
            $cor = ((string)$row['correct_option'] === 'B') ? 'FALSE' : 'TRUE';
        }
        return [
            'selected'   => $sel !== '' ? $sel : null,
            'correct'    => $cor,
            'is_correct' => ($sel !== '' && $sel === $cor),
        ];
    }

    if ($qType === 'short_answer') {
        $sel = trim((string)$rawAnswer);
        // Support multiple accepted answers separated by |
        $accepted = array_filter(array_map('trim', explode('|', $correctRaw)), function ($v) {
            return $v !== '';
        });
        $selNorm = strtolower(preg_replace('/\s+/', ' ', $sel));
        $isCorrect = false;
        foreach ($accepted as $acc) {
            $accNorm = strtolower(preg_replace('/\s+/', ' ', $acc));
            if ($selNorm !== '' && $selNorm === $accNorm) {
                $isCorrect = true;
                break;
            }
        }
        $displayCorrect = !empty($accepted) ? $accepted[0] : $correctRaw;
        return [
            'selected'   => $sel !== '' ? substr($sel, 0, 255) : null,
            'correct'    => $displayCorrect,
            'is_correct' => $isCorrect,
        ];
    }

    // Default: single-choice MCQ
    $sel = strtoupper(trim((string)$rawAnswer));
    $selected = in_array($sel, ['A', 'B', 'C', 'D'], true) ? $sel : null;
    $correct = strtoupper(trim((string)$row['correct_option']));
    return [
        'selected'   => $selected,
        'correct'    => $correct,
        'is_correct' => ($selected !== null && $selected === $correct),
    ];
}
