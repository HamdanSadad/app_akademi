<?php $menuConfig = loadMenuConfig(); ?>
<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar-custom collapse">
    <div class="position-sticky pt-3 px-2">
        <div class="mb-3 px-2">
            <div class="brand-mark">
                <span class="logo-dot"></span>
                <strong class="ms-2">SI Akademik</strong>
            </div>
        </div>
        <ul class="nav flex-column">
            <?php foreach ($menuConfig['modules'] as $module => $config): ?>
                <?php if (userCanAccess($config['allowed_roles'] ?? [])): ?>
                    <li class="nav-item">
                        <?php if ($module === 'absensi' && getUserRole() === 'admin'): ?>
                            <a class="nav-link text-dark py-2" href="/pert7/absensi/admin.php"><span class="me-2">●</span><?= htmlspecialchars($config['label']) ?> (Admin)</a>
                        <?php else: ?>
                            <a class="nav-link text-dark py-2" href="../<?= $module ?>/index.php"><span class="me-2">●</span><?= htmlspecialchars($config['label']) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
            <li class="nav-item mt-3">
                <a class="nav-link text-danger" href="../logout.php">Logout</a>
            </li>
        </ul>
    </div>
</nav>