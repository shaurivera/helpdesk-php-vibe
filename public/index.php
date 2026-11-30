<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo = getConnection();

$allowedCategories = [
    'Suporte Remoto N1/N2',
    'Linux & Servidores',
    'Banco de Dados / Oracle',
    'Aplicação Web / PHP',
];
$allowedPriorities = ['Baixa', 'Média', 'Alta', 'Crítica'];
$allowedStatuses   = ['Aberto', 'Em andamento', 'Resolvido'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $title       = trim((string) ($_POST['title'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? 'Suporte Remoto N1/N2'));
        $priority    = trim((string) ($_POST['priority'] ?? 'Média'));
        $description = trim((string) ($_POST['description'] ?? ''));

        if (!in_array($category, $allowedCategories, true)) {
            $category = 'Suporte Remoto N1/N2';
        }
        if (!in_array($priority, $allowedPriorities, true)) {
            $priority = 'Média';
        }

        if ($title !== '' && $description !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO tickets (title, category, priority, description) VALUES (:title, :category, :priority, :description)'
            );
            $stmt->execute([
                ':title'       => $title,
                ':category'    => $category,
                ':priority'    => $priority,
                ':description' => $description,
            ]);
        }
    } elseif ($action === 'status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'Em andamento');

        if ($id > 0 && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare('UPDATE tickets SET status = :status WHERE id = :id');
            $stmt->execute([
                ':status' => $status,
                ':id'     => $id,
            ]);
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM tickets WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }
    }

    header('Location: ./');
    exit;
}

$filterStatus = (string) ($_GET['status'] ?? '');
if ($filterStatus !== '' && in_array($filterStatus, $allowedStatuses, true)) {
    $stmt = $pdo->prepare('SELECT * FROM tickets WHERE status = :status ORDER BY id DESC');
    $stmt->execute([':status' => $filterStatus]);
    $tickets = $stmt->fetchAll();
} else {
    $filterStatus = '';
    $tickets = $pdo->query('SELECT * FROM tickets ORDER BY id DESC')->fetchAll();
}

$summaryRows = $pdo->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status')->fetchAll();
$counts = [
    'Total'        => 0,
    'Aberto'       => 0,
    'Em andamento' => 0,
    'Resolvido'    => 0,
];
foreach ($summaryRows as $row) {
    $st = (string) $row['status'];
    $qty = (int) $row['total'];
    $counts['Total'] += $qty;
    if (isset($counts[$st])) {
        $counts[$st] = $qty;
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function priorityBadgeClass(string $priority): string
{
    return match ($priority) {
        'Crítica' => 'badge-critical',
        'Alta'    => 'badge-high',
        'Média'   => 'badge-medium',
        default   => 'badge-low',
    };
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Resolvido'    => 'badge-resolved',
        'Em andamento' => 'badge-progress',
        default        => 'badge-open',
    };
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HelpDesk PHP — Gestão de Chamados</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --primary: #0a66c2;
            --primary-dark: #004182;
            --danger: #dc2626;
        }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            max-width: 1040px;
            margin: 28px auto;
            padding: 0 16px;
            background: var(--bg);
            color: var(--text);
        }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 1.55rem;
        }
        .subtitle {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 4px;
        }
        .env-pill {
            background: #e0f2fe;
            color: #0369a1;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 16px;
        }
        .stat-card .lbl {
            font-size: 0.78rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .stat-card .val {
            font-size: 1.6rem;
            font-weight: 700;
            margin-top: 4px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
            margin-bottom: 20px;
        }
        .card h2 {
            margin-top: 0;
            font-size: 1.15rem;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }
        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        input, select, textarea, button {
            width: 100%;
            padding: 10px 12px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 0.92rem;
        }
        textarea { resize: vertical; }
        .btn-primary {
            background: var(--primary);
            color: #fff;
            border: none;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            width: auto;
            padding: 10px 20px;
        }
        .btn-primary:hover { background: var(--primary-dark); }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }
        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .filter-link {
            text-decoration: none;
            color: var(--text);
            border: 1px solid var(--border);
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.82rem;
            background: #f8fafc;
        }
        .filter-link.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px 8px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 0.88rem;
            vertical-align: top;
        }
        th {
            color: var(--muted);
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef9c3; color: #854d0e; }
        .badge-low { background: #e0f2fe; color: #075985; }
        .badge-open { background: #dbeafe; color: #1e40af; }
        .badge-progress { background: #fef3c7; color: #92400e; }
        .badge-resolved { background: #dcfce7; color: #166534; }
        .inline-form {
            display: flex;
            gap: 6px;
            align-items: center;
            margin: 0;
        }
        .inline-form select, .inline-form button {
            width: auto;
            padding: 5px 8px;
            font-size: 0.8rem;
        }
        .btn-save {
            background: var(--primary);
            color: #fff;
            border: none;
            cursor: pointer;
        }
        .btn-del {
            background: var(--danger);
            color: #fff;
            border: none;
            cursor: pointer;
        }
        .empty {
            text-align: center;
            color: var(--muted);
            padding: 24px 0;
        }
        .meta {
            color: var(--muted);
            font-size: 0.75rem;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>HelpDesk PHP — Gestão de Chamados</h1>
            <div class="subtitle">Portfólio Técnico: PHP <?= e(PHP_VERSION) ?> + PDO/SQLite + Docker + Oracle Cloud</div>
        </div>
        <span class="env-pill">GitHub: shaurivera/helpdesk-php-vibe</span>
    </div>

    <div class="stats">
        <div class="stat-card">
            <div class="lbl">Total de Chamados</div>
            <div class="val"><?= $counts['Total'] ?></div>
        </div>
        <div class="stat-card">
            <div class="lbl">Abertos</div>
            <div class="val" style="color: #1d4ed8;"><?= $counts['Aberto'] ?></div>
        </div>
        <div class="stat-card">
            <div class="lbl">Em Andamento</div>
            <div class="val" style="color: #b45309;"><?= $counts['Em andamento'] ?></div>
        </div>
        <div class="stat-card">
            <div class="lbl">Resolvidos</div>
            <div class="val" style="color: #15803d;"><?= $counts['Resolvido'] ?></div>
        </div>
    </div>

    <div class="card">
        <h2>Abrir Novo Chamado</h2>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div>
                    <label for="title">Título do Chamado</label>
                    <input id="title" type="text" name="title" placeholder="Ex.: Falha de acesso VPN / Serviço Nginx parado" required>
                </div>
                <div>
                    <label for="category">Categoria</label>
                    <select id="category" name="category">
                        <?php foreach ($allowedCategories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="priority">Prioridade</label>
                    <select id="priority" name="priority">
                        <?php foreach ($allowedPriorities as $prio): ?>
                            <option value="<?= e($prio) ?>" <?= $prio === 'Média' ? 'selected' : '' ?>><?= e($prio) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-top: 12px;">
                <label for="description">Descrição Técnica</label>
                <textarea id="description" name="description" rows="3" placeholder="Descreva o cenário, logs ou passos para reproduzir..." required></textarea>
            </div>
            <button type="submit" class="btn-primary">Registrar Chamado</button>
        </form>
    </div>

    <div class="card">
        <div class="toolbar">
            <h2 style="margin: 0;">Chamados Registrados (<?= count($tickets) ?>)</h2>
            <div class="filters">
                <a class="filter-link <?= $filterStatus === '' ? 'active' : '' ?>" href="./">Todos</a>
                <?php foreach ($allowedStatuses as $st): ?>
                    <a class="filter-link <?= $filterStatus === $st ? 'active' : '' ?>" href="?status=<?= urlencode($st) ?>"><?= e($st) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Chamado</th>
                        <th>Área</th>
                        <th>Prioridade</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($tickets) === 0): ?>
                        <tr>
                            <td colspan="6" class="empty">Nenhum chamado encontrado para este filtro.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>#<?= (int) $ticket['id'] ?></td>
                                <td>
                                    <strong><?= e((string) $ticket['title']) ?></strong>
                                    <div style="margin-top: 4px;"><?= nl2br(e((string) $ticket['description'])) ?></div>
                                    <div class="meta">Criado em: <?= e((string) $ticket['created_at']) ?> UTC</div>
                                </td>
                                <td><?= e((string) $ticket['category']) ?></td>
                                <td>
                                    <span class="badge <?= priorityBadgeClass((string) $ticket['priority']) ?>">
                                        <?= e((string) $ticket['priority']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= statusBadgeClass((string) $ticket['status']) ?>">
                                        <?= e((string) $ticket['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 6px;">
                                        <form method="POST" action="" class="inline-form">
                                            <input type="hidden" name="action" value="status">
                                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                                            <select name="status" aria-label="Alterar status">
                                                <?php foreach ($allowedStatuses as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $ticket['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn-save">Salvar</button>
                                        </form>
                                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Excluir este chamado?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                                            <button type="submit" class="btn-del">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
