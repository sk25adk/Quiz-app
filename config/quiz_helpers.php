<?php
/**
 * Shared helpers for formatting & grading rich question types:
 * mcq, multi, true_false, short_answer + code snippets + image/video media.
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

/**
 * Normalize a question DB row for API responses (NEVER exposes correct answers).
 */
function serializePublicQuestion($row) {
    $qType = !empty($row['question_type']) ? (string)$row['question_type'] : 'mcq';
    $mediaType = !empty($row['media_type']) ? (string)$row['media_type'] : 'none';
    $mediaUrl = !empty($row['media_url']) ? (string)$row['media_url'] : '';

    $payload = [
        'id'            => (int)$row['id'],
        'difficulty'    => (string)$row['difficulty'],
        'question_type' => $qType,
        'question_text' => (string)$row['question_text'],
        'code_snippet'  => !empty($row['code_snippet']) ? (string)$row['code_snippet'] : null,
        'code_language' => !empty($row['code_language']) ? (string)$row['code_language'] : null,
        'media_type'    => ($mediaUrl !== '' && in_array($mediaType, ['image', 'video'], true)) ? $mediaType : 'none',
        'media_url'     => ($mediaUrl !== '' && in_array($mediaType, ['image', 'video'], true)) ? $mediaUrl : null,
        'options'       => [
            'A' => (string)$row['option_a'],
            'B' => (string)$row['option_b'],
            'C' => (string)$row['option_c'],
            'D' => (string)$row['option_d'],
        ],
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
