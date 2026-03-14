  </div><!-- /container -->
</main>

<footer class="bg-dark text-light py-4 mt-5">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-6 mb-3 mb-md-0">
        <strong><i class="bi bi-person-badge me-2"></i><?= APP_NAME ?></strong>
        <small class="d-block text-muted"><?= APP_TAGLINE ?></small>
      </div>
      <div class="col-md-6 text-md-end">
        <small class="text-muted">
          &copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; v<?= APP_VERSION ?><br>
          Todos os dados são protegidos conforme a <strong>LGPD</strong>.
        </small>
      </div>
    </div>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" nonce="<?= csp_nonce() ?>"></script>
<!-- JS Próprio -->
<script src="<?= APP_URL ?>/assets/js/main.js" nonce="<?= csp_nonce() ?>"></script>
</body>
</html>
