    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="text-center py-3">
                <?php if (file_exists(BASE_PATH . '/imagens/cabecalho.png')): ?>
                    <img src="<?= BASE_URL ?>/imagens/cabecalho.png" alt="Timbre" class="img-fluid" style="max-height:60px;">
                <?php endif; ?>
                <div class="mt-2 small text-white-50"><?= APP_PREFEITURA ?></div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <?php 
            $menuItems = Permissions::menuItems();
            $currentPage = isset($_GET['r']) ? explode('/', trim($_GET['r'], '/'))[0] : 'dashboard';
            ?>
            <?php foreach ($menuItems as $item): ?>
                <a href="<?= BASE_URL ?>/<?= $item['url'] ?>" 
                   class="sidebar-link <?= ($currentPage === $item['url']) ? 'active' : '' ?>">
                    <i class="<?= $item['icon'] ?> me-2"></i>
                    <?= $item['label'] ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <small class="text-white-50">v<?= APP_VERSION ?></small>
        </div>
    </div>

    <!-- Overlay para mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Conteúdo principal -->
    <div class="main-content">
        <!-- Flash messages -->
        <?php $flash = isset($flash) ? $flash : (isset($_SESSION['flash']) ? $_SESSION['flash'] : null); ?>
        <?php if ($flash): ?>
            <?php unset($_SESSION['flash']); ?>
            <div id="layoutFlashAlert" class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show m-3" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
