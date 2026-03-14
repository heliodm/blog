<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$pdo    = Database::getInstance();

// Busca ou cria currículo
$curriculo = get_curriculo($userId);
if (!$curriculo) {
    $slug = generate_slug($_SESSION['user_nome']);
    $pdo->prepare('INSERT INTO curriculos (usuario_id, slug) VALUES (?, ?)')->execute([$userId, $slug]);
    $curriculo = get_curriculo($userId);
}
$currId = (int) $curriculo['id'];

$errors  = [];
$success = '';

// ============================================================
// POST: Salvar seções
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $section = sanitize_string($_POST['section'] ?? '', 30);

    switch ($section) {

        // --- DADOS PESSOAIS ---
        case 'dados_pessoais':
            $fields = [
                'telefone'             => sanitize_string($_POST['telefone'] ?? '', 20),
                'celular'              => sanitize_string($_POST['celular'] ?? '', 20),
                'data_nascimento'      => !empty($_POST['data_nascimento']) ? $_POST['data_nascimento'] : null,
                'endereco'             => sanitize_string($_POST['endereco'] ?? '', 255),
                'cidade'               => sanitize_string($_POST['cidade'] ?? '', 100),
                'estado'               => sanitize_string($_POST['estado'] ?? '', 2),
                'cep'                  => sanitize_string($_POST['cep'] ?? '', 10),
                'site'                 => filter_var($_POST['site'] ?? '', FILTER_SANITIZE_URL),
                'linkedin'             => filter_var($_POST['linkedin'] ?? '', FILTER_SANITIZE_URL),
                'resumo'               => sanitize_string($_POST['resumo'] ?? '', 2000),
                'registro_profissional'=> sanitize_string($_POST['registro_profissional'] ?? '', 50),
                'orgao_classe'         => sanitize_string($_POST['orgao_classe'] ?? '', 100),
                'visibilidade'         => in_array($_POST['visibilidade'] ?? '', ['publico','privado']) ? $_POST['visibilidade'] : 'privado',
            ];

            // CPF: valida e criptografa
            $cpfRaw = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
            if ($cpfRaw !== '') {
                if (!validate_cpf($cpfRaw)) {
                    $errors[] = 'CPF inválido.';
                } else {
                    $fields['cpf'] = encrypt_data($cpfRaw);
                }
            }

            // RG
            $fields['rg'] = sanitize_string($_POST['rg'] ?? '', 20);

            if (empty($errors)) {
                $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($fields)));
                $pdo->prepare("UPDATE curriculos SET {$set} WHERE id = ?")
                    ->execute([...array_values($fields), $currId]);
                $success = 'dados_pessoais';
                $curriculo = get_curriculo($userId);
            }
            break;

        // --- FOTO ---
        case 'foto':
            if (!empty($_FILES['foto']['name'])) {
                $result = upload_foto($_FILES['foto'], $currId);
                if (!$result['success']) {
                    $errors[] = $result['message'];
                } else {
                    $success = 'foto';
                    $curriculo = get_curriculo($userId);
                }
            }
            break;

        // --- FORMAÇÃO ---
        case 'formacao_add':
            $data = [
                'curriculo_id'  => $currId,
                'tipo'          => sanitize_string($_POST['tipo'] ?? '', 30),
                'titulo'        => sanitize_string($_POST['titulo'] ?? '', 200),
                'instituicao'   => sanitize_string($_POST['instituicao'] ?? '', 200),
                'area'          => sanitize_string($_POST['area'] ?? '', 150),
                'ano_inicio'    => !empty($_POST['ano_inicio']) ? (int)$_POST['ano_inicio'] : null,
                'ano_conclusao' => !empty($_POST['ano_conclusao']) ? (int)$_POST['ano_conclusao'] : null,
                'em_andamento'  => !empty($_POST['em_andamento']) ? 1 : 0,
                'descricao'     => sanitize_string($_POST['descricao'] ?? '', 1000),
            ];
            if (empty($data['titulo']) || empty($data['instituicao'])) {
                $errors[] = 'Título e instituição são obrigatórios.';
            } else {
                $pdo->prepare('INSERT INTO formacoes (curriculo_id,tipo,titulo,instituicao,area,ano_inicio,ano_conclusao,em_andamento,descricao)
                               VALUES (?,?,?,?,?,?,?,?,?)')->execute(array_values($data));
                $success = 'formacao';
            }
            break;

        case 'formacao_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM formacoes WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'formacao';
            break;

        // --- EXPERIÊNCIA ---
        case 'experiencia_add':
            $data = [
                'curriculo_id' => $currId,
                'cargo'        => sanitize_string($_POST['cargo'] ?? '', 200),
                'empresa'      => sanitize_string($_POST['empresa'] ?? '', 200),
                'tipo'         => sanitize_string($_POST['tipo'] ?? 'outro', 30),
                'cidade'       => sanitize_string($_POST['cidade'] ?? '', 100),
                'estado'       => sanitize_string($_POST['estado'] ?? '', 2),
                'data_inicio'  => $_POST['data_inicio'] ?? null,
                'data_fim'     => !empty($_POST['data_fim']) ? $_POST['data_fim'] : null,
                'atual'        => !empty($_POST['atual']) ? 1 : 0,
                'descricao'    => sanitize_string($_POST['descricao'] ?? '', 1000),
            ];
            if (empty($data['cargo']) || empty($data['empresa']) || empty($data['data_inicio'])) {
                $errors[] = 'Cargo, empresa e data de início são obrigatórios.';
            } else {
                $pdo->prepare('INSERT INTO experiencias (curriculo_id,cargo,empresa,tipo,cidade,estado,data_inicio,data_fim,atual,descricao)
                               VALUES (?,?,?,?,?,?,?,?,?,?)')->execute(array_values($data));
                $success = 'experiencia';
            }
            break;

        case 'experiencia_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM experiencias WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'experiencia';
            break;

        // --- PUBLICAÇÃO ---
        case 'publicacao_add':
            $data = [
                'curriculo_id' => $currId,
                'tipo'         => sanitize_string($_POST['tipo'] ?? 'artigo', 30),
                'titulo'       => sanitize_string($_POST['titulo'] ?? '', 300),
                'autores'      => sanitize_string($_POST['autores'] ?? '', 500),
                'veiculo'      => sanitize_string($_POST['veiculo'] ?? '', 200),
                'ano'          => !empty($_POST['ano']) ? (int)$_POST['ano'] : null,
                'doi'          => sanitize_string($_POST['doi'] ?? '', 100),
                'url'          => filter_var($_POST['url'] ?? '', FILTER_SANITIZE_URL),
                'descricao'    => sanitize_string($_POST['descricao'] ?? '', 1000),
            ];
            if (empty($data['titulo'])) {
                $errors[] = 'Título é obrigatório.';
            } else {
                $pdo->prepare('INSERT INTO publicacoes (curriculo_id,tipo,titulo,autores,veiculo,ano,doi,url,descricao)
                               VALUES (?,?,?,?,?,?,?,?,?)')->execute(array_values($data));
                $success = 'publicacao';
            }
            break;

        case 'publicacao_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM publicacoes WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'publicacao';
            break;

        // --- LAUDO ---
        case 'laudo_add':
            $data = [
                'curriculo_id' => $currId,
                'tipo_pericia' => sanitize_string($_POST['tipo_pericia'] ?? '', 150),
                'vara'         => sanitize_string($_POST['vara'] ?? '', 150),
                'comarca'      => sanitize_string($_POST['comarca'] ?? '', 150),
                'estado'       => sanitize_string($_POST['estado'] ?? '', 2),
                'ano'          => !empty($_POST['ano']) ? (int)$_POST['ano'] : null,
                'descricao'    => sanitize_string($_POST['descricao'] ?? '', 1000),
                'confidencial' => !empty($_POST['confidencial']) ? 1 : 0,
            ];
            if (empty($data['tipo_pericia'])) {
                $errors[] = 'Tipo de perícia é obrigatório.';
            } else {
                $pdo->prepare('INSERT INTO laudos_pericias (curriculo_id,tipo_pericia,vara,comarca,estado,ano,descricao,confidencial)
                               VALUES (?,?,?,?,?,?,?,?)')->execute(array_values($data));
                $success = 'laudo';
            }
            break;

        case 'laudo_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM laudos_pericias WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'laudo';
            break;

        // --- IDIOMA ---
        case 'idioma_add':
            $data = [
                'curriculo_id' => $currId,
                'idioma'       => sanitize_string($_POST['idioma'] ?? '', 80),
                'nivel'        => sanitize_string($_POST['nivel'] ?? 'basico', 30),
            ];
            if (empty($data['idioma'])) {
                $errors[] = 'Nome do idioma é obrigatório.';
            } else {
                $pdo->prepare('INSERT INTO idiomas (curriculo_id,idioma,nivel) VALUES (?,?,?)')->execute(array_values($data));
                $success = 'idioma';
            }
            break;

        case 'idioma_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM idiomas WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'idioma';
            break;

        // --- HABILIDADE ---
        case 'habilidade_add':
            $data = [
                'curriculo_id' => $currId,
                'nome'         => sanitize_string($_POST['nome'] ?? '', 100),
                'nivel'        => max(1, min(5, (int)($_POST['nivel'] ?? 3))),
            ];
            if (empty($data['nome'])) {
                $errors[] = 'Nome da habilidade é obrigatório.';
            } else {
                $pdo->prepare('INSERT INTO habilidades (curriculo_id,nome,nivel) VALUES (?,?,?)')->execute(array_values($data));
                $success = 'habilidade';
            }
            break;

        case 'habilidade_del':
            $id = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM habilidades WHERE id = ? AND curriculo_id = ?')->execute([$id, $currId]);
            $success = 'habilidade';
            break;

        // --- ÁREAS ---
        case 'areas_save':
            $pdo->prepare('DELETE FROM curriculo_areas WHERE curriculo_id = ?')->execute([$currId]);
            $areas = array_map('intval', $_POST['areas'] ?? []);
            $stmt  = $pdo->prepare('INSERT IGNORE INTO curriculo_areas (curriculo_id, area_id) VALUES (?, ?)');
            foreach ($areas as $aId) {
                if ($aId > 0) $stmt->execute([$currId, $aId]);
            }
            $success = 'areas';
            break;
    }

    if (!empty($success)) {
        flash('success', 'Dados atualizados com sucesso!');
    }
    if (!empty($errors)) {
        flash('danger', implode(' ', $errors));
    }
    redirect('curriculum.php');
}

// ============================================================
// Carrega dados para exibição
// ============================================================
$formacoes    = get_formacoes($currId);
$experiencias = get_experiencias($currId);
$publicacoes  = get_publicacoes($currId);
$laudos       = get_laudos($currId, true);
$idiomas      = get_idiomas($currId);
$habilidades  = get_habilidades($currId);
$areas        = get_areas($currId);
$allAreas     = get_all_areas();
$areasSelecionadas = array_column($areas, 'id');

// Decriptografia CPF para exibição
$cpfDisplay = '';
if (!empty($curriculo['cpf'])) {
    try { $cpfDisplay = decrypt_data($curriculo['cpf']); } catch (Throwable) {}
}

$estados = ['AC','AL','AM','AP','BA','CE','DF','ES','GO','MA','MG','MS','MT','PA','PB','PE','PI','PR','RJ','RN','RO','RR','RS','SC','SE','SP','TO'];

$pageTitle = 'Meu Currículo';
include __DIR__ . '/includes/header.php';
?>

<!-- Nav tabs -->
<ul class="nav nav-tabs mb-4" id="cvTabs" role="tablist">
  <?php
  $tabs = [
    ['dados',       'bi-person-vcard',        'Dados Pessoais'],
    ['formacao',    'bi-mortarboard',          'Formação'],
    ['experiencia', 'bi-briefcase',            'Experiência'],
    ['publicacao',  'bi-journal-text',         'Publicações'],
    ['laudo',       'bi-file-earmark-ruled',   'Laudos'],
    ['areas',       'bi-tags',                 'Áreas'],
    ['idioma',      'bi-translate',            'Idiomas'],
    ['habilidade',  'bi-tools',                'Habilidades'],
  ];
  foreach ($tabs as $i => [$id, $icon, $label]): ?>
  <li class="nav-item">
    <button class="nav-link <?= $i === 0 ? 'active' : '' ?>" id="tab-<?= $id ?>"
            data-bs-toggle="tab" data-bs-target="#pane-<?= $id ?>"
            type="button" role="tab">
      <i class="bi <?= $icon ?> me-1 d-none d-sm-inline"></i><?= $label ?>
    </button>
  </li>
  <?php endforeach; ?>
</ul>

<?php render_flash(); ?>

<div class="tab-content" id="cvTabsContent">

<!-- =========================================================
     TAB: DADOS PESSOAIS
     ========================================================= -->
<div class="tab-pane fade show active" id="pane-dados">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white fw-bold">
      <i class="bi bi-person-vcard me-2"></i>Dados Pessoais
    </div>
    <div class="card-body">
      <div class="row">
        <!-- Foto -->
        <div class="col-md-3 text-center mb-4">
          <?php if (!empty($curriculo['foto'])): ?>
            <img src="<?= APP_URL ?>/uploads/<?= e($curriculo['foto']) ?>"
                 class="rounded-circle mb-3 border border-3 border-primary object-fit-cover"
                 style="width:130px;height:130px;" alt="Foto">
          <?php else: ?>
            <div class="bg-secondary-subtle rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
                 style="width:130px;height:130px;">
              <i class="bi bi-person text-secondary" style="font-size:4rem;"></i>
            </div>
          <?php endif; ?>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="foto">
            <label class="btn btn-sm btn-outline-primary w-100">
              <i class="bi bi-camera me-1"></i>Alterar foto
              <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="d-none"
                     onchange="this.form.submit()">
            </label>
          </form>
          <small class="text-muted d-block mt-1">JPEG/PNG/WebP, máx 2MB</small>
        </div>

        <!-- Formulário -->
        <div class="col-md-9">
          <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="dados_pessoais">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">CPF</label>
                <input type="text" name="cpf" class="form-control cpf-mask"
                       value="<?= e($cpfDisplay ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpfDisplay) : '') ?>"
                       maxlength="14" placeholder="000.000.000-00">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">RG</label>
                <input type="text" name="rg" class="form-control"
                       value="<?= e($curriculo['rg'] ?? '') ?>" maxlength="20">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Data de Nascimento</label>
                <input type="date" name="data_nascimento" class="form-control"
                       value="<?= e($curriculo['data_nascimento'] ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Telefone</label>
                <input type="tel" name="telefone" class="form-control"
                       value="<?= e($curriculo['telefone'] ?? '') ?>" maxlength="20">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Celular</label>
                <input type="tel" name="celular" class="form-control"
                       value="<?= e($curriculo['celular'] ?? '') ?>" maxlength="20">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Endereço</label>
                <input type="text" name="endereco" class="form-control"
                       value="<?= e($curriculo['endereco'] ?? '') ?>" maxlength="255">
              </div>
              <div class="col-md-5">
                <label class="form-label fw-semibold">Cidade</label>
                <input type="text" name="cidade" class="form-control"
                       value="<?= e($curriculo['cidade'] ?? '') ?>" maxlength="100">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="estado" class="form-select">
                  <option value="">—</option>
                  <?php foreach ($estados as $uf): ?>
                    <option value="<?= $uf ?>" <?= ($curriculo['estado'] ?? '') === $uf ? 'selected' : '' ?>>
                      <?= $uf ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">CEP</label>
                <input type="text" name="cep" class="form-control cep-mask"
                       value="<?= e($curriculo['cep'] ?? '') ?>" maxlength="10">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Registro Profissional</label>
                <input type="text" name="registro_profissional" class="form-control"
                       value="<?= e($curriculo['registro_profissional'] ?? '') ?>" maxlength="50">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Órgão de Classe</label>
                <input type="text" name="orgao_classe" class="form-control"
                       value="<?= e($curriculo['orgao_classe'] ?? '') ?>" maxlength="100" placeholder="CRC, CREA, CFP...">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Site</label>
                <input type="url" name="site" class="form-control"
                       value="<?= e($curriculo['site'] ?? '') ?>" maxlength="255" placeholder="https://...">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">LinkedIn</label>
                <input type="url" name="linkedin" class="form-control"
                       value="<?= e($curriculo['linkedin'] ?? '') ?>" maxlength="255">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Resumo Profissional</label>
                <textarea name="resumo" class="form-control" rows="4" maxlength="2000"
                          placeholder="Descreva brevemente sua atuação profissional como perito judicial..."
                ><?= e($curriculo['resumo'] ?? '') ?></textarea>
                <div class="form-text">Máx. 2000 caracteres</div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Visibilidade do Currículo</label>
                <select name="visibilidade" class="form-select">
                  <option value="privado" <?= ($curriculo['visibilidade'] ?? 'privado') === 'privado' ? 'selected' : '' ?>>
                    <i class="bi bi-lock"></i> Privado (somente você)
                  </option>
                  <option value="publico" <?= ($curriculo['visibilidade'] ?? '') === 'publico' ? 'selected' : '' ?>>
                    <i class="bi bi-globe"></i> Público (link compartilhável)
                  </option>
                </select>
              </div>
            </div>

            <div class="mt-4">
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-floppy me-1"></i>Salvar Dados Pessoais
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- =========================================================
     TAB: FORMAÇÃO
     ========================================================= -->
<div class="tab-pane fade" id="pane-formacao">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-success text-white fw-bold">
      <i class="bi bi-mortarboard me-2"></i>Adicionar Formação
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="formacao_add">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
            <select name="tipo" class="form-select" required>
              <?php foreach (['graduacao'=>'Graduação','especializacao'=>'Especialização','mestrado'=>'Mestrado','doutorado'=>'Doutorado','pos_doutorado'=>'Pós-Doutorado','curso'=>'Curso','outro'=>'Outro'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label fw-semibold">Título / Nome do Curso <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" required maxlength="200">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Instituição <span class="text-danger">*</span></label>
            <input type="text" name="instituicao" class="form-control" required maxlength="200">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Área</label>
            <input type="text" name="area" class="form-control" maxlength="150">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Ano Início</label>
            <input type="number" name="ano_inicio" class="form-control" min="1950" max="<?= date('Y') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Ano Conclusão</label>
            <input type="number" name="ano_conclusao" class="form-control" min="1950" max="<?= date('Y') + 10 ?>">
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
              <input type="checkbox" name="em_andamento" id="em_andamento" class="form-check-input" value="1">
              <label for="em_andamento" class="form-check-label">Em andamento</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Descrição</label>
            <textarea name="descricao" class="form-control" rows="2" maxlength="1000"></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-success">
              <i class="bi bi-plus-circle me-1"></i>Adicionar Formação
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Lista -->
  <?php foreach ($formacoes as $f): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <span class="badge bg-success-subtle text-success me-2"><?= e(tipo_formacao_label($f['tipo'])) ?></span>
        <strong><?= e($f['titulo']) ?></strong> — <?= e($f['instituicao']) ?>
        <small class="text-muted d-block">
          <?= $f['ano_inicio'] ? $f['ano_inicio'] : '' ?>
          <?= $f['ano_conclusao'] ? ' – ' . $f['ano_conclusao'] : ($f['em_andamento'] ? ' – Em andamento' : '') ?>
          <?= $f['area'] ? ' | ' . e($f['area']) : '' ?>
        </small>
      </div>
      <form method="post" onsubmit="return confirm('Excluir esta formação?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="formacao_del">
        <input type="hidden" name="item_id" value="<?= $f['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($formacoes)): ?><p class="text-muted">Nenhuma formação cadastrada.</p><?php endif; ?>
</div>

<!-- =========================================================
     TAB: EXPERIÊNCIA
     ========================================================= -->
<div class="tab-pane fade" id="pane-experiencia">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-primary text-white fw-bold">
      <i class="bi bi-briefcase me-2"></i>Adicionar Experiência
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="experiencia_add">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Cargo <span class="text-danger">*</span></label>
            <input type="text" name="cargo" class="form-control" required maxlength="200">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Empresa / Órgão <span class="text-danger">*</span></label>
            <input type="text" name="empresa" class="form-control" required maxlength="200">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Tipo</label>
            <select name="tipo" class="form-select">
              <?php foreach (['clt'=>'CLT','autonomo'=>'Autônomo','servidor'=>'Servidor Público','perito_judicial'=>'Perito Judicial','consultor'=>'Consultor','outro'=>'Outro'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Cidade</label>
            <input type="text" name="cidade" class="form-control" maxlength="100">
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">UF</label>
            <select name="estado" class="form-select">
              <option value="">—</option>
              <?php foreach ($estados as $uf): ?><option value="<?= $uf ?>"><?= $uf ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Data Início <span class="text-danger">*</span></label>
            <input type="date" name="data_inicio" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold">Data Fim</label>
            <input type="date" name="data_fim" class="form-control">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <div class="form-check mb-2">
              <input type="checkbox" name="atual" id="exp_atual" class="form-check-input" value="1">
              <label for="exp_atual" class="form-check-label">Atual</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Descrição</label>
            <textarea name="descricao" class="form-control" rows="2" maxlength="1000"></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-plus-circle me-1"></i>Adicionar Experiência
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php foreach ($experiencias as $exp): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <span class="badge bg-primary-subtle text-primary me-2"><?= e(tipo_experiencia_label($exp['tipo'])) ?></span>
        <strong><?= e($exp['cargo']) ?></strong> — <?= e($exp['empresa']) ?>
        <small class="text-muted d-block">
          <?= format_date($exp['data_inicio'], 'm/Y') ?>
          <?= $exp['atual'] ? ' – Atual' : ($exp['data_fim'] ? ' – ' . format_date($exp['data_fim'], 'm/Y') : '') ?>
          <?= $exp['cidade'] ? ' | ' . e($exp['cidade']) . ($exp['estado'] ? '/' . e($exp['estado']) : '') : '' ?>
        </small>
      </div>
      <form method="post" onsubmit="return confirm('Excluir esta experiência?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="experiencia_del">
        <input type="hidden" name="item_id" value="<?= $exp['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($experiencias)): ?><p class="text-muted">Nenhuma experiência cadastrada.</p><?php endif; ?>
</div>

<!-- =========================================================
     TAB: PUBLICAÇÕES
     ========================================================= -->
<div class="tab-pane fade" id="pane-publicacao">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-info text-white fw-bold">
      <i class="bi bi-journal-text me-2"></i>Adicionar Publicação
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="publicacao_add">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label fw-semibold">Tipo</label>
            <select name="tipo" class="form-select">
              <?php foreach (['artigo'=>'Artigo','livro'=>'Livro','capitulo'=>'Capítulo','relatorio'=>'Relatório','laudo'=>'Laudo Técnico','outro'=>'Outro'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-9">
            <label class="form-label fw-semibold">Título <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" required maxlength="300">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Autores</label>
            <input type="text" name="autores" class="form-control" maxlength="500">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Veículo (revista/editora)</label>
            <input type="text" name="veiculo" class="form-control" maxlength="200">
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Ano</label>
            <input type="number" name="ano" class="form-control" min="1950" max="<?= date('Y') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">DOI</label>
            <input type="text" name="doi" class="form-control" maxlength="100" placeholder="10.xxxx/...">
          </div>
          <div class="col-md-8">
            <label class="form-label fw-semibold">URL</label>
            <input type="url" name="url" class="form-control" maxlength="500" placeholder="https://...">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-info text-white">
              <i class="bi bi-plus-circle me-1"></i>Adicionar Publicação
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php foreach ($publicacoes as $pub): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <span class="badge bg-info-subtle text-info me-2"><?= e(ucfirst($pub['tipo'])) ?></span>
        <strong><?= e($pub['titulo']) ?></strong>
        <?= $pub['veiculo'] ? ' — <em>' . e($pub['veiculo']) . '</em>' : '' ?>
        <small class="text-muted d-block">
          <?= $pub['autores'] ? e($pub['autores']) . ' | ' : '' ?>
          <?= $pub['ano'] ? $pub['ano'] : '' ?>
          <?= $pub['doi'] ? ' | DOI: ' . e($pub['doi']) : '' ?>
        </small>
      </div>
      <form method="post" onsubmit="return confirm('Excluir esta publicação?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="publicacao_del">
        <input type="hidden" name="item_id" value="<?= $pub['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($publicacoes)): ?><p class="text-muted">Nenhuma publicação cadastrada.</p><?php endif; ?>
</div>

<!-- =========================================================
     TAB: LAUDOS
     ========================================================= -->
<div class="tab-pane fade" id="pane-laudo">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-warning text-dark fw-bold">
      <i class="bi bi-file-earmark-ruled me-2"></i>Registrar Laudo / Perícia
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="laudo_add">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Tipo de Perícia <span class="text-danger">*</span></label>
            <input type="text" name="tipo_pericia" class="form-control" required maxlength="150"
                   placeholder="Ex: Contábil, Engenharia Civil, Médica...">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Vara</label>
            <input type="text" name="vara" class="form-control" maxlength="150" placeholder="Ex: 3ª Vara Cível">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Comarca</label>
            <input type="text" name="comarca" class="form-control" maxlength="150">
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">UF</label>
            <select name="estado" class="form-select">
              <option value="">—</option>
              <?php foreach ($estados as $uf): ?><option value="<?= $uf ?>"><?= $uf ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold">Ano</label>
            <input type="number" name="ano" class="form-control" min="1950" max="<?= date('Y') ?>">
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check mb-2">
              <input type="checkbox" name="confidencial" id="confidencial" class="form-check-input" value="1" checked>
              <label for="confidencial" class="form-check-label fw-semibold text-warning">
                <i class="bi bi-shield-lock me-1"></i>Confidencial (não exibir no perfil público)
              </label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Descrição (sem identificar as partes)</label>
            <textarea name="descricao" class="form-control" rows="2" maxlength="1000"></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-warning text-dark">
              <i class="bi bi-plus-circle me-1"></i>Adicionar Laudo
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php foreach ($laudos as $laudo): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <?php if ($laudo['confidencial']): ?>
          <span class="badge bg-warning text-dark me-2"><i class="bi bi-shield-lock me-1"></i>Confidencial</span>
        <?php endif; ?>
        <strong><?= e($laudo['tipo_pericia']) ?></strong>
        <small class="text-muted d-block">
          <?= $laudo['vara'] ? e($laudo['vara']) : '' ?>
          <?= $laudo['comarca'] ? ' | ' . e($laudo['comarca']) : '' ?>
          <?= $laudo['estado'] ? '/' . e($laudo['estado']) : '' ?>
          <?= $laudo['ano'] ? ' | ' . $laudo['ano'] : '' ?>
        </small>
      </div>
      <form method="post" onsubmit="return confirm('Excluir este laudo?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="laudo_del">
        <input type="hidden" name="item_id" value="<?= $laudo['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($laudos)): ?><p class="text-muted">Nenhum laudo cadastrado.</p><?php endif; ?>
</div>

<!-- =========================================================
     TAB: ÁREAS
     ========================================================= -->
<div class="tab-pane fade" id="pane-areas">
  <div class="card shadow-sm border-0">
    <div class="card-header bg-secondary text-white fw-bold">
      <i class="bi bi-tags me-2"></i>Áreas de Atuação
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="areas_save">
        <div class="row g-2">
          <?php foreach ($allAreas as $area): ?>
          <div class="col-md-4 col-sm-6">
            <div class="form-check">
              <input type="checkbox" name="areas[]" value="<?= $area['id'] ?>"
                     id="area_<?= $area['id'] ?>" class="form-check-input"
                     <?= in_array($area['id'], $areasSelecionadas) ? 'checked' : '' ?>>
              <label for="area_<?= $area['id'] ?>" class="form-check-label"><?= e($area['nome']) ?></label>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="mt-4">
          <button type="submit" class="btn btn-secondary">
            <i class="bi bi-floppy me-1"></i>Salvar Áreas
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- =========================================================
     TAB: IDIOMAS
     ========================================================= -->
<div class="tab-pane fade" id="pane-idioma">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-dark text-white fw-bold">
      <i class="bi bi-translate me-2"></i>Adicionar Idioma
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="idioma_add">
        <div class="row g-3 align-items-end">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Idioma <span class="text-danger">*</span></label>
            <input type="text" name="idioma" class="form-control" required maxlength="80"
                   placeholder="Inglês, Espanhol, Francês...">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Nível</label>
            <select name="nivel" class="form-select">
              <?php foreach (['basico'=>'Básico','intermediario'=>'Intermediário','avancado'=>'Avançado','fluente'=>'Fluente','nativo'=>'Nativo'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100">
              <i class="bi bi-plus-circle"></i> Adicionar
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php foreach ($idiomas as $idioma): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <strong><?= e($idioma['idioma']) ?></strong>
        <span class="badge bg-secondary ms-2"><?= e(nivel_idioma_label($idioma['nivel'])) ?></span>
      </div>
      <form method="post" onsubmit="return confirm('Excluir?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="idioma_del">
        <input type="hidden" name="item_id" value="<?= $idioma['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($idiomas)): ?><p class="text-muted">Nenhum idioma cadastrado.</p><?php endif; ?>
</div>

<!-- =========================================================
     TAB: HABILIDADES
     ========================================================= -->
<div class="tab-pane fade" id="pane-habilidade">
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-header" style="background:#6610f2;color:white;" class="fw-bold">
      <i class="bi bi-tools me-2"></i>Adicionar Habilidade
    </div>
    <div class="card-body">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="habilidade_add">
        <div class="row g-3 align-items-end">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Habilidade <span class="text-danger">*</span></label>
            <input type="text" name="nome" class="form-control" required maxlength="100"
                   placeholder="AutoCAD, Excel, Lattes, SPSS...">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Nível (1–5)</label>
            <input type="range" name="nivel" class="form-range" min="1" max="5" value="3"
                   oninput="document.getElementById('nivelVal').textContent = this.value">
            <small>Nível: <strong id="nivelVal">3</strong></small>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn w-100" style="background:#6610f2;color:white;">
              <i class="bi bi-plus-circle"></i> Adicionar
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php foreach ($habilidades as $hab): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex justify-content-between align-items-center">
      <div class="flex-grow-1 me-3">
        <div class="d-flex justify-content-between mb-1">
          <strong><?= e($hab['nome']) ?></strong>
          <small class="text-muted">Nível <?= $hab['nivel'] ?>/5</small>
        </div>
        <?= nivel_bar((int)$hab['nivel']) ?>
      </div>
      <form method="post" onsubmit="return confirm('Excluir?')">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="habilidade_del">
        <input type="hidden" name="item_id" value="<?= $hab['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($habilidades)): ?><p class="text-muted">Nenhuma habilidade cadastrada.</p><?php endif; ?>
</div>

</div><!-- /tab-content -->

<?php include __DIR__ . '/includes/footer.php'; ?>
