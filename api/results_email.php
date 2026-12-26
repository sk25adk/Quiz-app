<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Please sign in.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$user = getCurrentUser();
$input = getJsonInput();
$csrf = isset($input['csrf_token']) ? $input['csrf_token'] : null;
if (!verifyCsrfToken($csrf)) {
    jsonResponse(['success' => false, 'error' => 'Invalid token'], 403);
}

$result = isset($input['result']) && is_array($input['result']) ? $input['result'] : null;
if (!$result) {
    jsonResponse(['success' => false, 'error' => 'Missing result.'], 400);
}
$encoded = json_encode($result);
if ($encoded === false || strlen($encoded) > 300000) {
    jsonResponse(['success' => false, 'error' => 'Result payload too large.'], 413);
}

try {
    $pdo = getDB();
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Database error.'], 500);
}

$stmt = $pdo->prepare('SELECT email, display_name FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$me = $stmt->fetch() ?: [];
$to = !empty($me['email']) ? (string)$me['email'] : '';
if ($to === '') {
    jsonResponse(['success' => false, 'error' => 'No email address on this account.'], 400);
}

$score = (int)($result['score'] ?? $result['total_answered'] ?? 0);
$total = (int)($result['total_questions'] ?? $result['total_answered'] ?? 0);
$percentage = (float)($result['percentage'] ?? ($total > 0 ? round($score / $total * 100, 1) : 0));
$time = (int)($result['time_taken_seconds'] ?? $result['time_taken'] ?? 0);
$review = isset($result['review']) && is_array($result['review']) ? array_slice($result['review'], 0, 200) : [];
$source = isset($input['source']) ? (string)$input['source'] : '';

$category = $result['category'] ?? '';
if (is_array($category)) $category = isset($category['name']) ? $category['name'] : '';
if ($category === '') $category = $result['category_name'] ?? ($review[0]['category_name'] ?? '');
$category = (string)$category;
$mode = isset($result['mode']) ? (string)$result['mode'] : '';

$passMark = isset($result['pass_mark']) ? (int)$result['pass_mark'] : 60;
$passed = array_key_exists('passed', $result) ? (bool)$result['passed'] : ($percentage >= $passMark);
$showPass = $source === 'quiz' || array_key_exists('passed', $result);
$correctCount = (int)$score;
$incorrectCount = max(0, $total - $score);
$displayTotal = $total > 0 ? $total : max(1, $correctCount + $incorrectCount);
$name = !empty($me['display_name']) ? (string)$me['display_name'] : 'there';

function rvE($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rvTime($s) {
    $s = max(0, (int)$s);
    return sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
}

function rvAnswer($item, $key) {
    $val = isset($item[$key]) ? (string)$item[$key] : '';
    if ($val === '') return 'No answer';
    $type = isset($item['question_type']) ? (string)$item['question_type'] : 'mcq';
    $options = isset($item['options']) && is_array($item['options']) ? $item['options'] : [];
    if ($type === 'multi') {
        $out = [];
        foreach (explode(',', $val) as $p) {
            $p = strtoupper(trim($p));
            if ($p === '') continue;
            $out[] = $p . (isset($options[$p]) ? '. ' . $options[$p] : '');
        }
        return $out ? implode(' | ', $out) : 'No answer';
    }
    if ($type === 'true_false') return strtoupper($val) === 'TRUE' ? 'True' : 'False';
    if ($type === 'short_answer') return $val;
    return $val . (isset($options[$val]) ? '. ' . $options[$val] : '');
}

function rvReviewItem($item) {
    $correct = !empty($item['is_correct']);
    $your = rvE(rvAnswer($item, 'selected_option'));
    $right = rvE(rvAnswer($item, 'correct_option'));
    $exp = !empty($item['explanation']) ? '<p class="exp"><strong>Explanation:</strong> ' . rvE($item['explanation']) . '</p>' : '';
    $rich = (!empty($item['code_snippet']) || !empty($item['media_url']) || !empty($item['math_latex']))
        ? '<p class="rich">Includes code / media / math.</p>'
        : '';
    return '<div class="rq">'
        . '<div class="rqtop"><span class="badge ' . ($correct ? 'ok' : 'no') . '">' . ($correct ? 'Correct' : 'Incorrect') . '</span>'
        . '<span class="meta">' . rvE($item['difficulty'] ?? '') . '</span></div>'
        . '<h4>' . rvE($item['question_text'] ?? '') . '</h4>'
        . '<p>Your answer: <strong>' . $your . '</strong></p>'
        . ($correct ? '' : '<p>Correct answer: <strong>' . $right . '</strong></p>')
        . $exp . $rich
        . '</div>';
}

$reviewHtml = '';
foreach ($review as $item) {
    $reviewHtml .= rvReviewItem($item);
}
if ($reviewHtml === '') {
    $reviewHtml = '<p class="empty">No review available.</p>';
}

$subject = 'QuizVerse results: ' . (int)round($percentage) . '% (' . $score . '/' . $total . ')';
if ($category !== '') $subject .= ' — ' . $category;
elseif ($mode !== '') $subject .= ' — ' . $mode;

$passBadge = $showPass
    ? '<span class="pass ' . ($passed ? 'ok' : 'no') . '">' . ($passed ? 'Pass' : 'Fail') . ' · pass mark ' . $passMark . '%</span>'
    : '';

$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . rvE($subject) . '</title><style>.rq{border:1px solid #e5e7eb;border-radius:8px;padding:12px 14px;margin:0 0 10px;break-inside:avoid;}.rqtop{display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px;}.badge{font-weight:bold;padding:2px 8px;border-radius:999px;color:#fff;}.badge.ok{background:#15803d;}.badge.no{background:#b91c1c;}.meta{color:#6b7280;text-transform:capitalize;}.rq h4{margin:0 0 6px;font-size:15px;line-height:1.35;}.rq p{margin:4px 0;font-size:14px;}.exp{color:#374151;margin-top:6px;}.rich{color:#6b7280;font-style:italic;}.empty{color:#6b7280;}.pass{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:bold;}.pass.ok{background:#dcfce7;color:#15803d;}.pass.no{background:#fee2e2;color:#b91c1c;}</style></head>'
    . '<body style="margin:0;padding:0;background:#f4f5fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
    . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Your results: ' . (int)round($percentage) . '%</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5fb;padding:24px 12px;">'
    . '<tr><td align="center">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:12px;overflow:hidden;">'
    . '<tr><td style="padding:22px 24px;background:#4f46e5;color:#ffffff;">'
    . '<div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;opacity:.85;">QuizVerse</div>'
    . '<h1 style="margin:6px 0 0;font-size:22px;">Your results are ready</h1>'
    . '</td></tr>'
    . '<tr><td style="padding:22px 24px;">'
    . '<p style="margin:0 0 16px;">Hi ' . rvE($name) . ', here is a summary of your recent quiz.</p>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px;border-spacing:8px;">'
    . '<tr>'
    . '<td width="25%" style="padding:12px;background:#f3f4f6;text-align:center;border-radius:8px;"><div style="font-size:12px;color:#6b7280;">Score</div><div style="font-size:19px;font-weight:bold;">' . $score . ' / ' . $displayTotal . '</div></td>'
    . '<td width="25%" style="padding:12px;background:#f3f4f6;text-align:center;border-radius:8px;"><div style="font-size:12px;color:#6b7280;">Accuracy</div><div style="font-size:19px;font-weight:bold;">' . (int)round($percentage) . '%</div></td>'
    . '<td width="25%" style="padding:12px;background:#f3f4f6;text-align:center;border-radius:8px;"><div style="font-size:12px;color:#6b7280;">Time</div><div style="font-size:19px;font-weight:bold;">' . rvTime($time) . '</div></td>'
    . '<td width="25%" style="padding:12px;background:#f3f4f6;text-align:center;border-radius:8px;"><div style="font-size:12px;color:#6b7280;">Correct</div><div style="font-size:19px;font-weight:bold;">' . $correctCount . ' / ' . $incorrectCount . '</div></td>'
    . '</tr>'
    . '</table>'
    . '<p style="margin:0 0 4px;"><strong>' . rvE($category !== '' ? $category : ($mode !== '' ? $mode : 'Quiz')) . '</strong></p>'
    . '<p style="margin:0 0 8px;">Completed on ' . rvE(date('Y-m-d H:i')) . ' ' . $passBadge . '</p>'
    . '<h2 style="font-size:18px;margin:22px 0 10px;">Answer review</h2>'
    . $reviewHtml
    . '<hr style="border:none;border-top:1px solid #e5e7eb;margin:20px 0;">'
    . '<p style="font-size:12px;color:#6b7280;margin:0;">Sent from QuizVerse. You can print this email or open your result page to save it as a PDF.</p>'
    . '</td></tr>'
    . '</table>'
    . '</td></tr>'
    . '</table>'
    . '</body></html>';

$text = "QuizVerse results\n\nHi " . $name . ",\n\n";
$text .= ($category !== '' ? $category : ($mode !== '' ? $mode : 'Quiz')) . "\n";
$text .= 'Score: ' . $score . '/' . $displayTotal . "\n";
$text .= 'Accuracy: ' . (int)round($percentage) . "%\n";
$text .= 'Time: ' . rvTime($time) . "\n";
if ($showPass) $text .= ($passed ? 'Result: Pass' : 'Result: Fail') . ' (pass mark ' . $passMark . "%)\n";
$text .= "\nAnswer review\n";
foreach ($review as $item) {
    $text .= ($item['is_correct'] ? '[Correct] ' : '[Incorrect] ') . ($item['question_text'] ?? '') . "\n";
    $text .= 'Your answer: ' . rvAnswer($item, 'selected_option') . "\n";
    if (!$item['is_correct']) $text .= 'Correct answer: ' . rvAnswer($item, 'correct_option') . "\n";
    if (!empty($item['explanation'])) $text .= 'Explanation: ' . $item['explanation'] . "\n";
    $text .= "\n";
}
$text .= "\nSent from QuizVerse. You can print this email or open your result page to save it as a PDF.\n";

list($ok, $err) = sendMail($to, $subject, $html, $text);
if (!$ok) {
    jsonResponse(['success' => false, 'error' => $err], 500);
}

jsonResponse(['success' => true, 'message' => 'Results emailed to ' . $to . '.']);