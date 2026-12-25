<?php
/**
 * Gamification & Progression Engine
 * Handles XP calculation, levels, daily streaks, and badge unlocking.
 */

function computeLevelFromXp($xp) {
    $xp = max(0, (int)$xp);
    return (int)floor(sqrt($xp / 100)) + 1;
}

function xpThresholdForLevel($level) {
    $level = max(1, (int)$level);
    return ($level - 1) * ($level - 1) * 100;
}

/**
 * Award XP, update daily streak, and unlock badges after a completed category quiz.
 * Returns null gracefully if gamification migration has not been run yet.
 */
function awardQuizGamification($pdo, $userId, $categorySlug, $score, $totalQuestions, $percentage, $timeTakenSeconds) {
    try {
        $stmt = $pdo->prepare(
            'SELECT xp, level, current_streak, longest_streak, last_played_date FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int)$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $today = gmdate('Y-m-d');
        $yesterday = gmdate('Y-m-d', time() - 86400);
        $lastDate = $user['last_played_date'];
        $currentStreak = (int)$user['current_streak'];
        $longestStreak = (int)$user['longest_streak'];

        if ($lastDate === $today) {
            // Keep streak unchanged if already played today
            if ($currentStreak < 1) {
                $currentStreak = 1;
            }
        } elseif ($lastDate === $yesterday) {
            $currentStreak++;
        } else {
            $currentStreak = 1;
        }

        if ($currentStreak > $longestStreak) {
            $longestStreak = $currentStreak;
        }

        // Calculate XP earned
        $xpEarned = max(0, (int)$score) * 15; // 15 XP per correct answer
        $xpEarned += 25;                       // Completion bonus
        if ($percentage >= 100) {
            $xpEarned += 50;                   // Perfect score bonus
        } elseif ($percentage >= 80) {
            $xpEarned += 25;                   // High score bonus
        }
        if ($percentage >= 80 && $timeTakenSeconds > 0 && $timeTakenSeconds <= 60) {
            $xpEarned += 20;                   // Speed bonus
        }
        $xpEarned += min($currentStreak * 5, 50); // Daily streak bonus

        $oldLevel = (int)$user['level'];
        $newXp = (int)$user['xp'] + $xpEarned;
        $newLevel = computeLevelFromXp($newXp);

        $upd = $pdo->prepare('
            UPDATE users
            SET xp = :xp,
                level = :lvl,
                current_streak = :cs,
                longest_streak = :ls,
                last_played_date = :lpd
            WHERE id = :id
        ');
        $upd->execute([
            ':xp'  => $newXp,
            ':lvl' => $newLevel,
            ':cs'  => $currentStreak,
            ':ls'  => $longestStreak,
            ':lpd' => $today,
            ':id'  => (int)$userId,
        ]);

        // Determine eligible badge slugs
        $attemptsStmt = $pdo->prepare('SELECT COUNT(*) FROM quiz_attempts WHERE user_id = :uid');
        $attemptsStmt->execute([':uid' => (int)$userId]);
        $totalAttempts = (int)$attemptsStmt->fetchColumn();

        $toUnlock = [];
        if ($totalAttempts >= 1) $toUnlock[] = 'first_quiz';
        if ($totalAttempts >= 10) $toUnlock[] = 'quiz_veteran';
        if ($percentage >= 100) $toUnlock[] = 'perfect_score';
        if (strtolower((string)$categorySlug) === 'javascript' && $percentage >= 80) $toUnlock[] = 'js_ninja';
        if (strtolower((string)$categorySlug) === 'html' && $percentage >= 80) $toUnlock[] = 'html_master';
        if ($percentage >= 80 && $timeTakenSeconds > 0 && $timeTakenSeconds <= 60) $toUnlock[] = 'speed_demon';
        if ($currentStreak >= 3) $toUnlock[] = 'streak_3';
        if ($currentStreak >= 7) $toUnlock[] = 'streak_7';

        $newBadges = [];
        if (!empty($toUnlock)) {
            $placeholders = implode(',', array_fill(0, count($toUnlock), '?'));
            $bStmt = $pdo->prepare("SELECT id, slug, name, description, icon, accent_color FROM badges WHERE slug IN ({$placeholders})");
            $bStmt->execute($toUnlock);
            $eligible = $bStmt->fetchAll();

            $insBadge = $pdo->prepare('INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:uid, :bid)');
            foreach ($eligible as $b) {
                $insBadge->execute([':uid' => (int)$userId, ':bid' => (int)$b['id']]);
                if ($insBadge->rowCount() > 0) {
                    $newBadges[] = [
                        'slug'         => (string)$b['slug'],
                        'name'         => (string)$b['name'],
                        'description'  => (string)$b['description'],
                        'icon'         => (string)$b['icon'],
                        'accent_color' => (string)$b['accent_color'],
                    ];
                }
            }
        }

        $currThresh = xpThresholdForLevel($newLevel);
        $nextThresh = xpThresholdForLevel($newLevel + 1);
        $span = max(1, $nextThresh - $currThresh);

        return [
            'xp_earned'       => $xpEarned,
            'total_xp'        => $newXp,
            'level'           => $newLevel,
            'leveled_up'      => $newLevel > $oldLevel,
            'level_progress'  => min(100, (int)round((($newXp - $currThresh) / $span) * 100)),
            'xp_to_next'      => max(0, $nextThresh - $newXp),
            'current_streak'  => $currentStreak,
            'longest_streak'  => $longestStreak,
            'new_badges'      => $newBadges,
        ];
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Fetch user's XP, level progress, streaks, and all badges (unlocked + locked).
 */
function getUserGamificationSummary($pdo, $userId) {
    try {
        $stmt = $pdo->prepare(
            'SELECT xp, level, current_streak, longest_streak, last_played_date FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int)$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $xp = (int)$user['xp'];
        $level = computeLevelFromXp($xp);
        $currThresh = xpThresholdForLevel($level);
        $nextThresh = xpThresholdForLevel($level + 1);
        $span = max(1, $nextThresh - $currThresh);

        $bStmt = $pdo->prepare('
            SELECT
                b.slug,
                b.name,
                b.description,
                b.icon,
                b.accent_color,
                ub.unlocked_at
            FROM badges b
            LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.user_id = :uid
            ORDER BY (ub.unlocked_at IS NULL) ASC, b.id ASC
        ');
        $bStmt->execute([':uid' => (int)$userId]);

        $badges = [];
        $unlockedCount = 0;
        foreach ($bStmt->fetchAll() as $row) {
            $unlocked = !empty($row['unlocked_at']);
            if ($unlocked) $unlockedCount++;
            $badges[] = [
                'slug'         => (string)$row['slug'],
                'name'         => (string)$row['name'],
                'description'  => (string)$row['description'],
                'icon'         => (string)$row['icon'],
                'accent_color' => (string)$row['accent_color'],
                'unlocked'     => $unlocked,
                'unlocked_at'  => $unlocked ? (string)$row['unlocked_at'] : null,
            ];
        }

        return [
            'xp'             => $xp,
            'level'          => $level,
            'level_progress' => min(100, (int)round((($xp - $currThresh) / $span) * 100)),
            'xp_for_next'    => $nextThresh,
            'xp_to_next'     => max(0, $nextThresh - $xp),
            'current_streak' => (int)$user['current_streak'],
            'longest_streak' => (int)$user['longest_streak'],
            'unlocked_count' => $unlockedCount,
            'total_badges'   => count($badges),
            'badges'         => $badges,
        ];
    } catch (PDOException $e) {
        return null;
    }
}
