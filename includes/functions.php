<?php
/**
 * Funções auxiliares do sistema
 */

if (!defined('APP_ROOT')) {
    die('Acesso direto negado.');
}

// ============================================================
// CURRICULO
// ============================================================

function get_curriculo(int $userId): array|false
{
    return Database::query(
        'SELECT c.*, u.nome, u.email FROM curriculos c
         JOIN usuarios u ON u.id = c.usuario_id
         WHERE c.usuario_id = ? LIMIT 1',
        [$userId]
    )->fetch();
}

function get_curriculo_by_slug(string $slug): array|false
{
    return Database::query(
        'SELECT c.*, u.nome, u.email FROM curriculos c
         JOIN usuarios u ON u.id = c.usuario_id
         WHERE c.slug = ? AND c.visibilidade = "publico" AND u.ativo = 1 LIMIT 1',
        [$slug]
    )->fetch();
}

function get_formacoes(int $curriculoId): array
{
    return Database::query(
        'SELECT * FROM formacoes WHERE curriculo_id = ? ORDER BY ordem ASC, ano_conclusao DESC',
        [$curriculoId]
    )->fetchAll();
}

function get_experiencias(int $curriculoId): array
{
    return Database::query(
        'SELECT * FROM experiencias WHERE curriculo_id = ? ORDER BY ordem ASC, data_inicio DESC',
        [$curriculoId]
    )->fetchAll();
}

function get_publicacoes(int $curriculoId): array
{
    return Database::query(
        'SELECT * FROM publicacoes WHERE curriculo_id = ? ORDER BY ordem ASC, ano DESC',
        [$curriculoId]
    )->fetchAll();
}

function get_laudos(int $curriculoId, bool $inclConfidencial = false): array
{
    $sql = 'SELECT * FROM laudos_pericias WHERE curriculo_id = ?';
    if (!$inclConfidencial) {
        $sql .= ' AND confidencial = 0';
    }
    $sql .= ' ORDER BY ordem ASC, ano DESC';
    return Database::query($sql, [$curriculoId])->fetchAll();
}

function get_idiomas(int $curriculoId): array
{
    return Database::query(
        'SELECT * FROM idiomas WHERE curriculo_id = ? ORDER BY idioma ASC',
        [$curriculoId]
    )->fetchAll();
}

function get_habilidades(int $curriculoId): array
{
    return Database::query(
        'SELECT * FROM habilidades WHERE curriculo_id = ? ORDER BY nivel DESC, nome ASC',
        [$curriculoId]
    )->fetchAll();
}

function get_areas(int $curriculoId): array
{
    return Database::query(
        'SELECT a.* FROM areas_atuacao a
         JOIN curriculo_areas ca ON ca.area_id = a.id
         WHERE ca.curriculo_id = ?
         ORDER BY a.nome ASC',
        [$curriculoId]
    )->fetchAll();
}

function get_all_areas(): array
{
    return Database::query('SELECT * FROM areas_atuacao ORDER BY nome ASC')->fetchAll();
}

// ============================================================
// UPLOAD DE FOTO
// ============================================================

function upload_foto(array $file, int $curriculoId): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erro no upload do arquivo.'];
    }

    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'Arquivo muito grande. Máximo 2MB.'];
    }

    // Valida tipo real do arquivo (não confiar no MIME do cliente)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, UPLOAD_ALLOWED_TYPES, true)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido. Use JPEG, PNG ou WebP.'];
    }

    // Valida que é imagem real
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['success' => false, 'message' => 'Arquivo inválido.'];
    }

    $ext      = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $filename = 'foto_' . $curriculoId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false, 'message' => 'Falha ao salvar arquivo.'];
    }

    // Remove foto anterior
    $old = Database::query('SELECT foto FROM curriculos WHERE id = ?', [$curriculoId])->fetchColumn();
    if ($old && file_exists(UPLOAD_DIR . basename($old))) {
        @unlink(UPLOAD_DIR . basename($old));
    }

    Database::query('UPDATE curriculos SET foto = ? WHERE id = ?', [$filename, $curriculoId]);

    return ['success' => true, 'filename' => $filename];
}

// ============================================================
// UTILITÁRIOS DE EXIBIÇÃO
// ============================================================

function nivel_idioma_label(string $nivel): string
{
    return match ($nivel) {
        'basico'         => 'Básico',
        'intermediario'  => 'Intermediário',
        'avancado'       => 'Avançado',
        'fluente'        => 'Fluente',
        'nativo'         => 'Nativo',
        default          => $nivel,
    };
}

function tipo_formacao_label(string $tipo): string
{
    return match ($tipo) {
        'graduacao'     => 'Graduação',
        'especializacao'=> 'Especialização',
        'mestrado'      => 'Mestrado',
        'doutorado'     => 'Doutorado',
        'pos_doutorado' => 'Pós-Doutorado',
        'curso'         => 'Curso',
        default         => 'Outro',
    };
}

function tipo_experiencia_label(string $tipo): string
{
    return match ($tipo) {
        'clt'           => 'CLT',
        'autonomo'      => 'Autônomo',
        'servidor'      => 'Servidor Público',
        'perito_judicial'=> 'Perito Judicial',
        'consultor'     => 'Consultor',
        default         => 'Outro',
    };
}

function nivel_bar(int $nivel): string
{
    $pct = min(100, max(0, $nivel * 20));
    $color = $nivel >= 4 ? 'success' : ($nivel >= 3 ? 'primary' : ($nivel >= 2 ? 'info' : 'secondary'));
    return '<div class="progress" style="height:8px;">'
         . "<div class=\"progress-bar bg-{$color}\" style=\"width:{$pct}%\"></div>"
         . '</div>';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function render_flash(): void
{
    $f = get_flash();
    if ($f) {
        $type = in_array($f['type'], ['success','danger','warning','info']) ? $f['type'] : 'info';
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
           . e($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
           . '</div>';
    }
}

function active_nav(string $page): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return $current === $page ? ' active' : '';
}
