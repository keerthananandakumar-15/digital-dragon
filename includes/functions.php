<?php
require_once __DIR__ . '/../config/database.php';

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function make_initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= strtoupper(substr($p, 0, 1));
    }
    return $initials ?: 'DD';
}

function create_notification(int $user_id, string $title, string $message, string $type = 'system', ?string $link = null): void {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $title, $message, $type, $link]);
}

function log_activity(?int $user_id, string $action, string $description): void {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $description]);
}

function unread_notifications_count(int $user_id): int {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

function status_badge(string $status): string {
    $map = [
        'Yet to Start'   => 'badge-muted',
        'Acknowledged'   => 'badge-info',
        'Going to Start' => 'badge-gold-outline',
        'In Progress'    => 'badge-gold',
        'Completed'      => 'badge-success',
        'Postponed'      => 'badge-danger',
        'Pending'        => 'badge-gold-outline',
        'Approved'       => 'badge-success',
        'Rejected'       => 'badge-danger',
        'active'         => 'badge-success',
        'inactive'       => 'badge-danger',
    ];
    return '<span class="badge ' . ($map[$status] ?? 'badge-muted') . '">' . e($status) . '</span>';
}

function priority_badge(string $priority): string {
    $map = ['Low' => 'badge-muted', 'Normal' => 'badge-info', 'High' => 'badge-gold', 'Urgent' => 'badge-danger'];
    return '<span class="badge ' . ($map[$priority] ?? 'badge-muted') . '">' . e($priority) . '</span>';
}

function risk_badge(string $risk): string {
    $map = ['Low' => 'badge-success', 'Medium' => 'badge-gold', 'High' => 'badge-danger'];
    return '<span class="badge ' . ($map[$risk] ?? 'badge-muted') . '">' . e($risk) . ' Risk</span>';
}

function generate_task_code(): string {
    return 'DD-' . date('ym') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

function format_money(float $amount): string {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function calculate_workload_risk(int $employee_id): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS task_count,
               COALESCE(SUM(estimated_hours), 0) AS total_hours,
               COALESCE(AVG(difficulty), 0) AS avg_difficulty,
               SUM(CASE WHEN deadline <= DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) AS due_soon,
               SUM(CASE WHEN deadline <= CURDATE() THEN 1 ELSE 0 END) AS due_today,
               SUM(CASE WHEN priority = 'Urgent' THEN 1 ELSE 0 END) AS urgent_count
        FROM tasks
        WHERE assigned_employee_id = ? AND status NOT IN ('Completed', 'Approved', 'Postponed')
    ");
    $stmt->execute([$employee_id]);
    $row = $stmt->fetch();

    $count     = (int)$row['task_count'];
    $hours     = (float)$row['total_hours'];
    $diff      = (float)$row['avg_difficulty'];
    $soon      = (int)$row['due_soon'];
    $due_today = (int)$row['due_today'];
    $urgent    = (int)$row['urgent_count'];

    if ($count === 0) {
        return ['score' => 0, 'level' => 'Low', 'count' => 0, 'hours' => 0, 'due_soon' => 0];
    }

    // Base score (0-100)
    $base = min(25, $count * 5)
          + min(30, ($hours / 24) * 30)
          + min(20, ($diff / 5) * 20)
          + min(25, $soon * 12.5);

    // Immediate High Risk boost for Urgent tasks or tasks due today/overdue
    if ($urgent > 0 || $due_today > 0) {
        $total = (int)round(min(100, max(75, $base + ($urgent * 10) + ($due_today * 10))));
    } else {
        $total = (int)round(min(100, $base));
    }

    $level = $total >= 70 ? 'High' : ($total >= 40 ? 'Medium' : 'Low');
    return ['score' => $total, 'level' => $level, 'count' => $count, 'hours' => round($hours, 1), 'due_soon' => $soon];
}

function detect_task_collisions(int $employee_id, string $deadline, string $time_slot, int $exclude_task_id = 0): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT id, task_code, title, deadline, time_slot, status
        FROM tasks
        WHERE assigned_employee_id = ? AND deadline = ? AND time_slot = ? AND id != ?
          AND status NOT IN ('Completed', 'Postponed')
    ");
    $stmt->execute([$employee_id, $deadline, $time_slot, $exclude_task_id]);
    return $stmt->fetchAll();
}

function simulate_workload_risk(int $employee_id, float $add_hours, int $add_difficulty, string $add_deadline, string $add_time_slot): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS task_count, COALESCE(SUM(estimated_hours), 0) AS total_hours,
               COALESCE(SUM(difficulty), 0) AS sum_difficulty,
               SUM(CASE WHEN deadline <= DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) AS due_soon
        FROM tasks WHERE assigned_employee_id = ? AND status NOT IN ('Completed', 'Postponed')
    ");
    $stmt->execute([$employee_id]);
    $row = $stmt->fetch();

    $current = calculate_workload_risk($employee_id);
    $new_count = (int)$row['task_count'] + 1;
    $new_hours = (float)$row['total_hours'] + max(0.5, $add_hours);
    $new_avg_d = ((float)$row['sum_difficulty'] + min(5, max(1, $add_difficulty))) / $new_count;
    $new_soon  = (int)$row['due_soon'] + ((strtotime($add_deadline) <= strtotime('+2 days')) ? 1 : 0);

    $new_total = (int)round(min(100, min(25, $new_count * 5) + min(30, ($new_hours / 24) * 30) + min(20, ($new_avg_d / 5) * 20) + min(25, $new_soon * 12.5)));
    $new_level = $new_total >= 70 ? 'High' : ($new_total >= 40 ? 'Medium' : 'Low');

    return [
        'before'     => $current,
        'after'      => ['score' => $new_total, 'level' => $new_level, 'count' => $new_count, 'hours' => round($new_hours, 1), 'due_soon' => $new_soon],
        'delta'      => $new_total - $current['score'],
        'collisions' => detect_task_collisions($employee_id, $add_deadline, $add_time_slot),
    ];
}
