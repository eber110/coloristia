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
<header class="coloristia-nav w100 flex-row center-between wrap gap12 pt20 pb20 border-b-4">
  <div class="flex-row center-center gap12">
    <figure class="hpx30 brand-logo-wrap">
      <img src="<?= LOGOPAG ?>" alt="Logotipo Coloristia" class="cover" width="30" height="30">
    </figure>
    <h1 class="brand-title x24 bold800 texto tracking-tight m0 line-h11">Coloristia</h1>
    <?php if ($canShowStudioSwitch && $hasPremiumAccess): ?>
      <button
        type="button"
        id="studioModeToggleBtn"
        class="studio-mode-switch no-phone-css back3 border4 texto x18 pointer transition <?= $currentMode === 'premium' ? 'is-premium' : '' ?>"
        title="Alternar entre Modo Estándar y Modo Premium"
      >
        <span class="studio-mode-dot"></span>
        <span><?= $currentMode === 'premium' ? e(__('coloristia.mode_premium')) : e(__('coloristia.mode_standard')) ?></span>
      </button>
    <?php elseif ($canShowStudioSwitch): ?>
      <button type="button" id="openProBenefitsBtn" class="studio-mode-switch no-phone-css back3 border4 texto x18 pointer transition" title="Descubre las funciones del Estudio Pro">
        <span><?= e(__('coloristia.standard_short')) ?></span>
        <span class="pro-badge-pill">PRO</span>
      </button>
    <?php endif; ?>
  </div>

  <div class="nav-actions flex-row center-end gap12 wrap">
    <?php if ($hasAdminAccess): ?>
      <button type="button" id="openAdminRolesBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer" title="Gestionar roles aditivos">
        <?= svg("sliders", "ico") ?>
        <span><?= e(__('coloristia.roles_btn')) ?></span>
      </button>
    <?php endif; ?>

    <?php if ($isLoggedIn && !empty($user)): ?>
      <span class="nav-greeting textc">Hola, <strong class="texto bold600"><?= e($user['username'] ?? 'Usuario') ?></strong></span>
      <form action="/autenticacion/salir" method="POST" class="m0 inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer">Salir</button>
      </form>
    <?php else: ?>
      <button type="button" id="openLoginModalBtn" class="btn btn-outline btn-sm border4 border4-hover texto back-none br8 pointer">Ingresar</button>
      <button type="button" id="openRegisterModalBtn" class="btn btn-primary btn-sm back6-hover textw border-none br8 bold600 pointer">Registrarse</button>
    <?php endif; ?>
  </div>
</header>
