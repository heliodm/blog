<?php
/**
 * Exibição pública do currículo
 * URL: /publico/<slug>
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$slug = sanitize_string($_GET['slug'] ?? '', 100);

if (empty($slug)) {
    http_response_code(404);
    die('Currículo não encontrado.');
}

$curriculo = get_curriculo_by_slug($slug);

if (!$curriculo) {
    http_response_code(404);
    $pageTitle = 'Não encontrado';
    include dirname(__DIR__) . '/includes/header.php';
    echo '<div class="text-center py-5"><i class="bi bi-person-x display-1 text-muted"></i><h3 class="mt-3">Currículo não encontrado</h3><p class="text-muted">Este perfil pode ser privado ou não existir.</p></div>';
    include dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$currId = (int) $curriculo['id'];

$formacoes    = get_formacoes($currId);
$experiencias = get_experiencias($currId);
$publicacoes  = get_publicacoes($currId);
$laudos       = get_laudos($currId, false);   // Somente não-confidenciais
$idiomas      = get_idiomas($currId);
$habilidades  = get_habilidades($currId);
$areas        = get_areas($currId);

$pageTitle = e($curriculo['nome']) . ' — Currículo';
include dirname(__DIR__) . '/includes/header.php';
?>

<!-- Cabeçalho do perito -->
<div class="card border-0 shadow mb-4 overflow-hidden">
  <div class="card-body p-0">
    <div class="bg-primary p-4 text-white d-flex align-items-center gap-4 flex-wrap">
      <!-- Foto -->
      <div>
        <?php if (!empty($curriculo['foto'])): ?>
          <img src="<?= APP_URL ?>/uploads/<?= e($curriculo['foto']) ?>"
               class="rounded-circle border border-4 border-white object-fit-cover"
               style="width:110px;height:110px;" alt="Foto">
        <?php else: ?>
          <div class="rounded-circle bg-white d-flex align-items-center justify-content-center"
               style="width:110px;height:110px;">
            <i class="bi bi-person text-primary" style="font-size:3.5rem;"></i>
          </div>
        <?php endif; ?>
      </div>
      <!-- Info -->
      <div class="flex-grow-1">
        <h2 class="fw-bold mb-1"><?= e($curriculo['nome']) ?></h2>
        <?php if ($curriculo['registro_profissional'] || $curriculo['orgao_classe']): ?>
          <p class="mb-1 opacity-75">
            <i class="bi bi-award me-1"></i>
            <?= e($curriculo['registro_profissional']) ?>
            <?= $curriculo['orgao_classe'] ? ' — ' . e($curriculo['orgao_classe']) : '' ?>
          </p>
        <?php endif; ?>
        <?php if ($curriculo['cidade'] || $curriculo['estado']): ?>
          <p class="mb-0 opacity-75">
            <i class="bi bi-geo-alt me-1"></i>
            <?= e($curriculo['cidade']) ?><?= $curriculo['estado'] ? '/' . e($curriculo['estado']) : '' ?>
          </p>
        <?php endif; ?>
        <div class="mt-2 d-flex gap-2 flex-wrap">
          <?php if ($curriculo['site']): ?>
            <a href="<?= e($curriculo['site']) ?>" target="_blank" rel="noopener noreferrer"
               class="btn btn-sm btn-outline-light">
              <i class="bi bi-globe me-1"></i>Site
            </a>
          <?php endif; ?>
          <?php if ($curriculo['linkedin']): ?>
            <a href="<?= e($curriculo['linkedin']) ?>" target="_blank" rel="noopener noreferrer"
               class="btn btn-sm btn-outline-light">
              <i class="bi bi-linkedin me-1"></i>LinkedIn
            </a>
          <?php endif; ?>
        </div>
      </div>
      <!-- Áreas -->
      <?php if (!empty($areas)): ?>
      <div class="text-end">
        <?php foreach ($areas as $a): ?>
          <span class="badge bg-light text-primary mb-1 d-block"><?= e($a['nome']) ?></span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Resumo -->
    <?php if (!empty($curriculo['resumo'])): ?>
    <div class="p-4 border-top">
      <h6 class="text-muted text-uppercase fw-semibold mb-2"><i class="bi bi-person-lines-fill me-2"></i>Resumo Profissional</h6>
      <p class="mb-0"><?= nl2br(e($curriculo['resumo'])) ?></p>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4">
  <!-- Coluna principal -->
  <div class="col-lg-8">

    <!-- Formações -->
    <?php if (!empty($formacoes)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold bg-success-subtle">
        <i class="bi bi-mortarboard me-2 text-success"></i>Formação Acadêmica
      </div>
      <div class="card-body">
        <?php foreach ($formacoes as $f): ?>
        <div class="d-flex gap-3 mb-3 pb-3 border-bottom last-no-border">
          <div class="bg-success-subtle rounded p-2 h-fit">
            <i class="bi bi-mortarboard text-success"></i>
          </div>
          <div>
            <div class="fw-semibold"><?= e($f['titulo']) ?></div>
            <div class="text-muted"><?= e($f['instituicao']) ?></div>
            <small class="text-muted">
              <?= e(tipo_formacao_label($f['tipo'])) ?>
              <?= $f['area'] ? ' · ' . e($f['area']) : '' ?>
              · <?= $f['ano_inicio'] ?: '' ?><?= ($f['ano_conclusao'] || $f['em_andamento']) ? ' – ' . ($f['em_andamento'] ? 'Em andamento' : $f['ano_conclusao']) : '' ?>
            </small>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Experiências -->
    <?php if (!empty($experiencias)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold bg-primary-subtle">
        <i class="bi bi-briefcase me-2 text-primary"></i>Experiência Profissional
      </div>
      <div class="card-body">
        <?php foreach ($experiencias as $exp): ?>
        <div class="d-flex gap-3 mb-3 pb-3 border-bottom last-no-border">
          <div class="bg-primary-subtle rounded p-2 h-fit">
            <i class="bi bi-briefcase text-primary"></i>
          </div>
          <div>
            <div class="fw-semibold"><?= e($exp['cargo']) ?></div>
            <div class="text-muted"><?= e($exp['empresa']) ?></div>
            <small class="text-muted">
              <?= e(tipo_experiencia_label($exp['tipo'])) ?>
              · <?= format_date($exp['data_inicio'], 'm/Y') ?> –
              <?= $exp['atual'] ? 'Atual' : format_date($exp['data_fim'], 'm/Y') ?>
              <?= $exp['cidade'] ? ' · ' . e($exp['cidade']) . ($exp['estado'] ? '/' . e($exp['estado']) : '') : '' ?>
            </small>
            <?php if ($exp['descricao']): ?>
              <p class="small mt-1 mb-0"><?= nl2br(e($exp['descricao'])) ?></p>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Publicações -->
    <?php if (!empty($publicacoes)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold bg-info-subtle">
        <i class="bi bi-journal-text me-2 text-info"></i>Publicações
      </div>
      <div class="card-body">
        <?php foreach ($publicacoes as $pub): ?>
        <div class="mb-3 pb-3 border-bottom last-no-border">
          <span class="badge bg-info-subtle text-info me-2"><?= e(ucfirst($pub['tipo'])) ?></span>
          <strong><?= e($pub['titulo']) ?></strong>
          <?php if ($pub['url']): ?>
            <a href="<?= e($pub['url']) ?>" target="_blank" rel="noopener noreferrer" class="ms-1">
              <i class="bi bi-box-arrow-up-right"></i>
            </a>
          <?php endif; ?>
          <small class="text-muted d-block">
            <?= $pub['autores'] ? e($pub['autores']) : '' ?>
            <?= $pub['veiculo'] ? ' · ' . e($pub['veiculo']) : '' ?>
            <?= $pub['ano'] ? ' · ' . $pub['ano'] : '' ?>
            <?= $pub['doi'] ? ' · DOI: ' . e($pub['doi']) : '' ?>
          </small>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Laudos -->
    <?php if (!empty($laudos)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold bg-warning-subtle">
        <i class="bi bi-file-earmark-ruled me-2 text-warning"></i>Laudos e Perícias
      </div>
      <div class="card-body">
        <?php foreach ($laudos as $laudo): ?>
        <div class="mb-2">
          <strong><?= e($laudo['tipo_pericia']) ?></strong>
          <small class="text-muted ms-2">
            <?= $laudo['vara'] ? e($laudo['vara']) : '' ?>
            <?= $laudo['comarca'] ? ' · ' . e($laudo['comarca']) : '' ?>
            <?= $laudo['estado'] ? '/' . e($laudo['estado']) : '' ?>
            <?= $laudo['ano'] ? ' · ' . $laudo['ano'] : '' ?>
          </small>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /col-lg-8 -->

  <!-- Coluna lateral -->
  <div class="col-lg-4">

    <!-- Idiomas -->
    <?php if (!empty($idiomas)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold"><i class="bi bi-translate me-2"></i>Idiomas</div>
      <div class="card-body">
        <?php foreach ($idiomas as $idioma): ?>
        <div class="d-flex justify-content-between mb-2">
          <span><?= e($idioma['idioma']) ?></span>
          <span class="badge bg-secondary"><?= e(nivel_idioma_label($idioma['nivel'])) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Habilidades -->
    <?php if (!empty($habilidades)): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header fw-bold"><i class="bi bi-tools me-2"></i>Habilidades</div>
      <div class="card-body">
        <?php foreach ($habilidades as $hab): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="small fw-semibold"><?= e($hab['nome']) ?></span>
            <small class="text-muted"><?= $hab['nivel'] ?>/5</small>
          </div>
          <?= nivel_bar((int)$hab['nivel']) ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Nota LGPD -->
    <div class="card border-0 bg-light">
      <div class="card-body small text-muted text-center">
        <i class="bi bi-shield-check text-success d-block fs-4 mb-1"></i>
        Dados protegidos conforme a <strong>LGPD</strong><br>
        <em>Lei 13.709/2018</em>
      </div>
    </div>

  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
