<?php
/**
 * Top navigation bar component for Coloristia.
 *
 * @var array|null $user
 * @var bool $isLoggedIn
 * @var bool|null $isPremium
 * @var bool|null $isAdmin
 * @var string|null $activeMode
 * @var string|null $roleName
 */
$hasPremiumAccess = !empty($isPremium);
$hasAdminAccess = !empty($isAdmin);
$canShowStudioSwitch = !empty($showPremiumUi);
$currentMode = $activeMode ?? "standard";
?>
<header class="coloristia-nav flex-row items-center justify-between flex-wrap gap10">
  <div class="flex-row center-center gap10">
    <figure class="hpx30 brand-logo-wrap">
      <img src="<?= LOGOPAG ?>" alt="Logotipo Coloristia" class="cover" width="30" height="30">
    </figure>
    <h1 class="brand-title" style="margin: 0; font-size: 1.25rem; font-weight: 800; line-height: 1;">Coloristia</h1>
    <?php if ($canShowStudioSwitch && $hasPremiumAccess): ?>
      <button
        type="button"
        id="studioModeToggleBtn"
        class="studio-mode-switch <?= $currentMode === 'premium' ? 'is-premium' : '' ?>"
        title="Alternar entre Modo Estándar y Modo Premium"
      >
        <span class="studio-mode-dot"></span>
        <span><?= $currentMode === 'premium' ? e(__('coloristia.mode_premium')) : e(__('coloristia.mode_standard')) ?></span>
      </button>
    <?php elseif ($canShowStudioSwitch): ?>
      <button type="button" id="openProBenefitsBtn" class="studio-mode-switch" title="Descubre las funciones del Estudio Pro">
        <span><?= e(__('coloristia.standard_short')) ?></span>
        <span class="pro-badge-pill">PRO</span>
      </button>
    <?php endif; ?>
  </div>

  <div class="nav-actions flex-row items-center gap12 flex-wrap">
    <?php if ($hasAdminAccess): ?>
      <button type="button" id="openAdminRolesBtn" class="btn btn-outline btn-sm" title="Gestionar roles aditivos">
        <?= svg("sliders", "icon-xs") ?>
        <span><?= e(__('coloristia.roles_btn')) ?></span>
      </button>
    <?php endif; ?>

    <?php if ($isLoggedIn && !empty($user)): ?>
      <span class="text-sm text-muted font-medium">Hola, <strong class="text-white"><?= e($user['username'] ?? 'Usuario') ?></strong></span>
      <form action="/autenticacion/salir" method="POST" style="margin: 0; display: inline;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-sm">Salir</button>
      </form>
    <?php else: ?>
      <button type="button" id="openLoginModalBtn" class="btn btn-outline btn-sm">Ingresar</button>
      <button type="button" id="openRegisterModalBtn" class="btn btn-primary btn-sm">Registrarse</button>
    <?php endif; ?>
  </div>
</header>
